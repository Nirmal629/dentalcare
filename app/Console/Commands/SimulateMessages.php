<?php

namespace App\Console\Commands;

use App\Models\Organization;
use App\Models\Patient;
use App\Services\IntegrationManager;
use App\Services\SandboxMessageProvider;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SimulateMessages extends Command
{
    protected $signature = 'messages:simulate';
    protected $description = 'Exercise queued campaigns locally without sending messages';

    public function handle(SandboxMessageProvider $provider, IntegrationManager $integrations): int
    {
        if (! app()->environment('local', 'testing')) {
            $this->error('Campaign simulation is available only in local and testing environments.');

            return self::FAILURE;
        }

        $due = DB::table('message_outbox')
            ->whereIn('status', ['queued', 'retry'])
            ->where('queued_at', '<=', now())
            ->where(fn ($query) => $query->whereNull('retry_at')->orWhere('retry_at', '<=', now()));

        foreach ((clone $due)->orderBy('id')->limit(100)->pluck('id') as $id) {
            DB::transaction(function () use ($due, $provider, $integrations, $id): void {
                $row = (clone $due)->where('id', $id)->lockForUpdate()->first();
                if (! $row) {
                    return;
                }

                $preference = DB::table('message_preferences')
                    ->where('organization_id', $row->organization_id)
                    ->where('id', $row->preference_id)
                    ->whereNotNull('consented_at')
                    ->whereNull('opted_out_at')
                    ->lockForUpdate()
                    ->first();
                $template = DB::table('message_templates')
                    ->where('organization_id', $row->organization_id)
                    ->where('id', $row->template_id)
                    ->where('approved', true)
                    ->lockForUpdate()
                    ->first();
                $organization = Organization::query()
                    ->whereKey($row->organization_id)
                    ->where('status', 'active')
                    ->first();

                $attempts = $row->attempts;
                $status = 'suppressed';
                $outcome = 'Recipient, template, or organization is no longer eligible.';
                $retry = null;

                if ($template && $preference && $organization) {
                    $patient = $preference->patient_id
                        ? Patient::query()
                            ->where('organization_id', $organization->id)
                            ->whereKey($preference->patient_id)
                            ->first()
                        : null;

                    if ($preference->patient_id && ! $patient) {
                        $outcome = 'Patient is no longer eligible in this organization.';
                    } else {
                        $clinic = $patient?->clinic;
                        $integrationKey = match ($preference->channel) {
                            'email' => 'email',
                            'sms' => 'sms',
                            'whatsapp' => 'whatsapp',
                            default => null,
                        };

                        if (! $integrationKey || ($clinic && $clinic->status !== 'active')) {
                            $outcome = 'Channel or clinic is no longer eligible.';
                        } elseif (! $integrations->simulationEnabledFor($organization, $integrationKey, $clinic)) {
                            $status = 'disabled';
                            $outcome = 'Integration is disabled; no message was sent.';
                        } else {
                            $attempts++;
                            $scenario = $integrations->simulationScenarioFor($organization, $integrationKey, $clinic);
                            $simulationOutcome = match ($scenario) {
                                'pending' => 'pending',
                                'failure' => 'failure',
                                'retry' => $attempts === 1 ? 'failure' : 'success',
                                default => 'success',
                            };
                            $retryableFailure = $scenario === 'retry';

                            if ($simulationOutcome === 'success') {
                                try {
                                    $outcome = $provider->simulate(
                                        (string) $id,
                                        $preference->channel,
                                        $preference->destination,
                                        $template->subject,
                                        $template->body."\n".route('messages.unsubscribe', $preference->unsubscribe_token),
                                    );
                                    $simulationOutcome = $outcome === 'invalid' ? 'failure' : 'success';
                                } catch (\RuntimeException) {
                                    $simulationOutcome = 'failure';
                                    $retryableFailure = true;
                                    $outcome = 'Sandbox provider failed; no message was sent.';
                                }
                            } else {
                                $outcome = match ($simulationOutcome) {
                                    'pending' => 'Synthetic delivery is pending; no message was sent.',
                                    default => 'Synthetic delivery failed; no message was sent.',
                                };
                            }

                            $execution = $integrations->simulateOperation(
                                $organization,
                                $integrationKey,
                                $clinic,
                                'campaign_message_delivery',
                                $simulationOutcome,
                                null,
                                null,
                                $attempts,
                            );

                            $status = match ($simulationOutcome) {
                                'pending' => 'pending',
                                'failure' => $retryableFailure && $attempts < 3 ? 'retry' : 'failed',
                                default => 'simulated',
                            };
                            $retry = $status === 'retry' ? now()->addMinutes(5 * $attempts) : null;

                            if ($simulationOutcome === 'success') {
                                $outcome = $execution->execution_reference ?? 'Synthetic delivery succeeded; no message was sent.';
                            }
                        }
                    }
                }

                DB::table('message_outbox')->where('id', $id)->update([
                    'status' => $status,
                    'outcome' => $outcome,
                    'attempts' => $attempts,
                    'retry_at' => $retry,
                    'updated_at' => now(),
                ]);
            }, 3);
        }

        return self::SUCCESS;
    }
}
