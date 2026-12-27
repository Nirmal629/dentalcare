<?php

namespace App\Jobs;

use App\Models\AppointmentReminderDelivery;
use App\Models\AppointmentRequest;
use App\Services\IntegrationManager;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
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

    public function handle(IntegrationManager $integrations): void
    {
        DB::transaction(function () use ($integrations): void {
            $delivery = AppointmentReminderDelivery::query()
                ->whereKey($this->deliveryId)
                ->lockForUpdate()
                ->first();

            if (! $delivery || ! in_array($delivery->status, ['queued', 'failed'], true)) {
                return;
            }

            $delivery->update([
                'status' => 'sending',
                'attempts' => $delivery->attempts + 1,
                'last_attempt_at' => now(),
                'last_error_code' => null,
            ]);

            $appointmentRequest = AppointmentRequest::query()
                ->with(['organization', 'clinic'])
                ->whereKey($delivery->appointment_request_id)
                ->firstOrFail();

            if ($delivery->organization_id !== $appointmentRequest->organization_id
                || $delivery->channel !== 'email'
                || $appointmentRequest->status !== 'confirmed'
                || $appointmentRequest->request_type !== 'follow_up'
                || $appointmentRequest->preferred_date->toDateString() !== $delivery->scheduled_for->toDateString()
                || ! $appointmentRequest->patient_email
                || ! $appointmentRequest->contact_consent_at
                || $appointmentRequest->reminder_action !== null) {
                $delivery->update(['status' => 'suppressed', 'last_error_code' => 'appointment_not_eligible']);

                return;
            }

            if (! $integrations->simulationEnabledFor($appointmentRequest->organization, 'email', $appointmentRequest->clinic)) {
                $delivery->update(['status' => 'disabled', 'last_error_code' => 'integration_disabled']);

                return;
            }

            $integrations->simulateOperation(
                $appointmentRequest->organization,
                'email',
                $appointmentRequest->clinic,
                'follow_up_reminder_delivery',
                'success',
                null,
                null,
                $delivery->attempts,
            );

            $delivery->update([
                'status' => 'simulated',
                'sent_at' => null,
                'last_error_code' => 'simulation_only_not_sent',
            ]);
        }, 3);
    }

    public function failed(?Throwable $exception): void
    {
        AppointmentReminderDelivery::query()
            ->whereKey($this->deliveryId)
            ->whereIn('status', ['queued', 'failed', 'sending'])
            ->update(['status' => 'failed', 'last_error_code' => 'queue_attempts_exhausted']);
    }
}
