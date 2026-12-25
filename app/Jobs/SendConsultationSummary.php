<?php
namespace App\Jobs;
use App\Mail\ConsultationSummaryMail;
use App\Models\AppointmentRequest;
use App\Models\Consultation;
use App\Models\Organization;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Bus\Queueable;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Throwable;
class SendConsultationSummary implements ShouldQueue
{
    use Dispatchable, Queueable;
    public int $tries = 3;
    public function backoff(): array { return [60, 300, 900]; }
    public function __construct(public int $outboxId) {}
    public function handle(): void
    {
        $row = DB::table('consultation_message_outbox')->where('id', $this->outboxId)->whereIn('status', ['queued', 'failed'])->first();
        if (! $row) return;
        DB::table('consultation_message_outbox')->where('id', $row->id)->update(['status' => 'sending', 'updated_at' => now()]);
        try {
            $consultation = Consultation::findOrFail($row->consultation_id);
            $appointment = AppointmentRequest::findOrFail($consultation->appointment_request_id);
            $organization = Organization::findOrFail($row->organization_id);
            Mail::to($row->recipient)->send(new ConsultationSummaryMail($organization, $appointment, $consultation));
            DB::table('consultation_message_outbox')->where('id', $row->id)->update(['status' => 'sent', 'sent_at' => now(), 'updated_at' => now()]);
        } catch (Throwable $exception) {
            DB::table('consultation_message_outbox')->where('id', $row->id)->update(['status' => 'failed', 'failure_reason' => $exception->getMessage(), 'updated_at' => now()]);
            throw $exception;
        }
    }
}
