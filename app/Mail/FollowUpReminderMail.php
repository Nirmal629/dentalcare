<?php

namespace App\Mail;

use App\Models\AppointmentRequest;
use App\Models\Organization;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\URL;

class FollowUpReminderMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly Organization $organization,
        public readonly AppointmentRequest $appointmentRequest,
    ) {}

    public function build()
    {
        $expiresAt = $this->appointmentRequest->preferred_date->copy()->endOfDay()->addDays(2);
        $routeParameters = [
            'organization' => $this->organization->slug,
            'appointmentRequest' => $this->appointmentRequest->id,
            'version' => $this->appointmentRequest->reminder_token_version,
        ];

        return $this->subject('Your dental follow-up appointment is coming up')
            ->view('emails.follow-up-reminder')
            ->with([
                'organization' => $this->organization,
                'appointmentRequest' => $this->appointmentRequest,
                'manageUrl' => URL::to(URL::temporarySignedRoute('appointments.followups.manage', $expiresAt, $routeParameters, false)),
                'expiresAt' => $expiresAt,
            ]);
    }
}
