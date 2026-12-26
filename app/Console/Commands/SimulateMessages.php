<?php

namespace App\Console\Commands;

use App\Services\SandboxMessageProvider;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SimulateMessages extends Command
{
    protected $signature = 'messages:simulate';
    protected $description = 'Exercise queued campaigns locally without sending messages';

    public function handle(SandboxMessageProvider $provider): int
    {
        if (!app()->environment('local', 'testing')) {
            return self::FAILURE;
        }

        $due = DB::table('message_outbox')->whereIn('status', ['queued', 'retry'])
            ->where('queued_at', '<=', now())
            ->where(fn ($q) => $q->whereNull('retry_at')->orWhere('retry_at', '<=', now()));

        foreach ((clone $due)->orderBy('id')->limit(100)->pluck('id') as $id) {
            DB::transaction(function () use ($due, $provider, $id) {
                $row = (clone $due)->where('id', $id)->lockForUpdate()->first();
                if (!$row) {
                    return;
                }
                $preference = DB::table('message_preferences')->where('organization_id', $row->organization_id)
                    ->where('id', $row->preference_id)->whereNotNull('consented_at')->whereNull('opted_out_at')
                    ->lockForUpdate()->first();
                $template = DB::table('message_templates')->where('organization_id', $row->organization_id)
                    ->where('id', $row->template_id)->where('approved', true)->lockForUpdate()->first();
                $attempts = $row->attempts;
                $status = 'suppressed';
                $outcome = 'Recipient or template no longer eligible';
                $retry = null;
                if ($template && $preference && DB::table('organizations')->where('id', $row->organization_id)->where('status', 'active')->exists()) {
                    $attempts++;
                    try {
                        $outcome = $provider->simulate((string) $id, $preference->channel, $preference->destination,
                            $template->subject, $template->body."\n".route('messages.unsubscribe', $preference->unsubscribe_token));
                        $status = $outcome === 'invalid' ? 'failed' : 'simulated';
                    } catch (\RuntimeException) {
                        $outcome = 'Sandbox unavailable';
                        $status = $attempts >= 3 ? 'failed' : 'retry';
                        $retry = $status === 'retry' ? now()->addMinutes(5 * $attempts) : null;
                    }
                }
                DB::table('message_outbox')->where('id', $id)->update([
                    'status' => $status, 'outcome' => $outcome, 'attempts' => $attempts,
                    'retry_at' => $retry, 'updated_at' => now(),
                ]);
            }, 3);
        }

        return self::SUCCESS;
    }
}
