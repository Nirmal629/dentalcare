<?php
namespace AppMail;
use AppModelsAppointmentRequest;
use AppModelsConsultation;
use AppModelsOrganization;
use IlluminateBusQueueable;
use IlluminateMailMailable;
use IlluminateQueueSerializesModels;
class ConsultationSummaryMail extends Mailable
{
    use Queueable, SerializesModels;
    public function __construct(public readonly Organization $organization, public readonly AppointmentRequest $appointmentRequest, public readonly Consultation $consultation) {}
    public function build() { return $this->subject('Your dental consultation summary')->view('emails.consultation-summary'); }
}
