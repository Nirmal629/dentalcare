<?php
namespace App\Console\Commands;
use App\Jobs\SendConsultationSummary;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
class DispatchConsultationSummaries extends Command
{
    protected $signature = 'consultations:dispatch-summaries {--limit=100}';
    protected $description = 'Dispatch queued consultation summary messages';
    public function handle(): int
    {
        $rows = DB::table('consultation_message_outbox')->whereIn('status', ['queued', 'failed'])->orderBy('id')->limit((int) $this->option('limit'))->get();
        foreach ($rows as $row) { SendConsultationSummary::dispatch((int) $row->id); }
        $this->info($rows->count().' consultation summaries dispatched.');
        return self::SUCCESS;
    }
}
