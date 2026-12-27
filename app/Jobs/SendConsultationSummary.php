<?php

namespace App\Jobs;

use App\Models\AppointmentRequest;
use App\Models\Consultation;
use App\Models\Organization;
use App\Services\IntegrationManager;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Throwable;

class SendConsultationSummary implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public function backoff(): array
    {
        return [60, 300, 900];
    }

    public function __construct(public int $outboxId) {}

    public function handle(IntegrationManager $integrations): void
    {
        DB::transaction(function () use ($integrations): void {
            $row = DB::table('consultation_message_outbox')
                ->where('id', $this->outboxId)
                ->whereIn('status', ['queued', 'failed'])
                ->lockForUpdate()
                ->first();

            if (! $row) {
                return;
            }

            DB::table('consultation_message_outbox')
                ->where('id', $row->id)
                ->update(['status' => 'sending', 'updated_at' => now()]);

            $consultation = Consultation::query()
                ->where('organization_id', $row->organization_id)
                ->findOrFail($row->consultation_id);
            $appointment = AppointmentRequest::query()
                ->with(['organization', 'clinic'])
                ->where('organization_id', $row->organization_id)
                ->findOrFail($consultation->appointment_request_id);
            $organization = Organization::query()
                ->whereKey($row->organization_id)
                ->where('status', 'active')
                ->first();

            if (! $organization
                || $consultation->organization_id !== $appointment->organization_id
                || $consultation->clinic_id !== $appointment->clinic_id
                || $row->recipient !== $appointment->patient_email
                || ! $appointment->contact_consent_at) {
                DB::table('consultation_message_outbox')->where('id', $row->id)->update([
                    'status' => 'suppressed',
                    'failure_reason' => 'recipient_not_eligible',
                    'updated_at' => now(),
                ]);

                return;
            }

            if (! $integrations->simulationEnabledFor($organization, 'email', $appointment->clinic)) {
                DB::table('consultation_message_outbox')->where('id', $row->id)->update([
                    'status' => 'disabled',
                    'failure_reason' => 'integration_disabled',
                    'updated_at' => now(),
                ]);

                return;
            }

            $integrations->simulateOperation(
                $organization,
                'email',
                $appointment->clinic,
                'consultation_summary_delivery',
                'success',
                null,
                null,
            );

            DB::table('consultation_message_outbox')->where('id', $row->id)->update([
                'status' => 'simulated',
                'sent_at' => null,
                'failure_reason' => 'simulation_only_not_sent',
                'updated_at' => now(),
            ]);
        }, 3);
    }

    public function failed(?Throwable $exception): void
    {
        DB::table('consultation_message_outbox')
            ->where('id', $this->outboxId)
            ->whereIn('status', ['queued', 'failed', 'sending'])
            ->update([
                'status' => 'failed',
                'failure_reason' => 'queue_attempts_exhausted',
                'updated_at' => now(),
            ]);
    }
}
