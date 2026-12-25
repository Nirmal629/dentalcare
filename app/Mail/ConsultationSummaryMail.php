<?php
namespace App\Mail;
use App\Models\AppointmentRequest;
use App\Models\Consultation;
use App\Models\Organization;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
class ConsultationSummaryMail extends Mailable
{
    use Queueable, SerializesModels;
    public function __construct(public readonly Organization $organization, public readonly AppointmentRequest $appointmentRequest, public readonly Consultation $consultation) {}
    public function build() { return $this->subject('Your dental consultation summary')->view('emails.consultation-summary'); }
}
