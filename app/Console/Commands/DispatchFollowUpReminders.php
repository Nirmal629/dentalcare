<?php

namespace App\Console\Commands;

use App\Jobs\SendFollowUpReminder;
use App\Models\AppointmentReminderDelivery;
use App\Models\AppointmentRequest;
use Illuminate\Console\Command;

class DispatchFollowUpReminders extends Command
{
    protected $signature = 'appointments:send-follow-up-reminders';
    protected $description = 'Queue consented email reminders for confirmed follow-up appointments due in five days';

    public function handle(): int
    {
        $dueDate = today()->addDays(5);
        $queued = 0;
        AppointmentReminderDelivery::where('status', 'sending')
            ->where('updated_at', '<=', now()->subHour())
            ->update(['status' => 'unknown', 'last_error_code' => 'delivery_outcome_unknown']);

        AppointmentRequest::query()
            ->where('request_type', 'follow_up')
            ->where('status', 'confirmed')
            ->whereDate('preferred_date', $dueDate)
            ->whereNotNull('patient_email')
            ->whereNotNull('contact_consent_at')
            ->whereNull('reminder_action')
            ->chunkById(100, function ($requests) use (&$queued, $dueDate): void {
                foreach ($requests as $request) {
                    $delivery = AppointmentReminderDelivery::query()
                        ->where('appointment_request_id', $request->id)
                        ->where('reminder_type', 'follow_up_five_day')
                        ->where('channel', 'email')
                        ->whereDate('scheduled_for', $dueDate)
                        ->first();

                    if (! $delivery) {
                        $delivery = AppointmentReminderDelivery::create([
                            'organization_id' => $request->organization_id,
                            'appointment_request_id' => $request->id,
                            'reminder_type' => 'follow_up_five_day',
                            'channel' => 'email',
                            'scheduled_for' => $dueDate->toDateString(),
                            'status' => 'queued',
                            'queued_at' => now(),
                        ]);
                    }

                    if ($delivery->wasRecentlyCreated || $delivery->status === 'failed') {
                        SendFollowUpReminder::dispatch($delivery->id)->afterCommit();
                        $queued++;
                    }
                }
            });

        $this->info("Queued {$queued} follow-up reminder job(s) for {$dueDate->toDateString()}.");
        return self::SUCCESS;
    }
}
