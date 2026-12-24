<?php

namespace App\Notifications;

use App\Models\AppointmentRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class PatientCheckedIn extends Notification
{
    use Queueable;

    public function __construct(private readonly AppointmentRequest $appointmentRequest) {}

    public function via(object $notifiable): array { return ['database']; }

    public function toArray(object $notifiable): array
    {
        return [
            'event' => 'patient_checked_in',
            'appointment_request_id' => $this->appointmentRequest->id,
            'organization_id' => $this->appointmentRequest->organization_id,
            'clinic_id' => $this->appointmentRequest->clinic_id,
            'reference' => $this->appointmentRequest->reference,
            'patient_name' => $this->appointmentRequest->patient_name,
            'checked_in_at' => $this->appointmentRequest->checked_in_at?->toIso8601String(),
        ];
    }
}
