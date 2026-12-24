<?php

namespace App\Jobs;

use App\Mail\FollowUpReminderMail;
use App\Models\AppointmentReminderDelivery;
use App\Models\AppointmentRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Throwable;

class SendFollowUpReminder implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public function __construct(public readonly int $deliveryId) {}

    public function backoff(): array
    {
        return [60, 300, 900];
    }

    public function handle(): void
    {
        $delivery = DB::transaction(function (): ?AppointmentReminderDelivery {
            $delivery = AppointmentReminderDelivery::whereKey($this->deliveryId)->lockForUpdate()->firstOrFail();
            if (! in_array($delivery->status, ['queued', 'failed'], true)) return null;
            $delivery->update(['status' => 'sending', 'attempts' => $delivery->attempts + 1, 'last_attempt_at' => now(), 'last_error_code' => null]);
            return $delivery;
        });
        if (! $delivery) return;

        $appointmentRequest = AppointmentRequest::whereKey($delivery->appointment_request_id)->firstOrFail();
        if ($appointmentRequest->status !== 'confirmed'
            || $appointmentRequest->request_type !== 'follow_up'
            || $appointmentRequest->preferred_date->toDateString() !== $delivery->scheduled_for->toDateString()
            || ! $appointmentRequest->patient_email
            || ! $appointmentRequest->contact_consent_at
            || $appointmentRequest->reminder_action !== null) {
            $delivery->update(['status' => 'suppressed', 'last_error_code' => 'appointment_not_eligible']);
            return;
        }

        try {
            Mail::to($appointmentRequest->patient_email)->send(new FollowUpReminderMail($appointmentRequest->organization, $appointmentRequest->load('clinic')));
            $delivery->update(['status' => 'sent', 'sent_at' => now(), 'last_error_code' => null]);
        } catch (Throwable $exception) {
            $delivery->update(['status' => 'failed', 'last_error_code' => 'mail_transport_error']);
            throw $exception;
        }
    }

    public function failed(?Throwable $exception): void
    {
        AppointmentReminderDelivery::whereKey($this->deliveryId)
            ->where('status', '!=', 'sent')
            ->update(['status' => 'failed', 'last_error_code' => 'queue_attempts_exhausted']);
    }
}
