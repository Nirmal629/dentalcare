<?php

namespace Tests\Feature;

use App\Jobs\SendConsultationSummary;
use App\Models\AppointmentRequest;
use App\Models\Clinic;
use App\Models\Consultation;
use App\Models\IntegrationConfiguration;
use App\Models\IntegrationExecution;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ConsultationSummaryDeliveryTest extends TestCase
{
    use RefreshDatabase;

    public function test_consultation_summary_is_logged_as_simulated_without_sending_email(): void
    {
        Mail::fake();
        [$organization, $clinic, $outboxId] = $this->consultationOutbox();

        app()->call([new SendConsultationSummary($outboxId), 'handle']);

        Mail::assertNothingSent();
        $this->assertDatabaseHas('consultation_message_outbox', [
            'id' => $outboxId,
            'status' => 'simulated',
            'sent_at' => null,
            'failure_reason' => 'simulation_only_not_sent',
        ]);
        $this->assertDatabaseHas('integration_executions', [
            'organization_id' => $organization->id,
            'clinic_id' => $clinic->id,
            'integration_key' => 'email',
            'operation' => 'consultation_summary_delivery',
            'status' => 'simulated',
            'is_simulated' => true,
        ]);
    }

    public function test_consultation_summary_is_not_sent_when_email_integration_is_disabled(): void
    {
        Mail::fake();
        [$organization, $clinic, $outboxId] = $this->consultationOutbox();
        IntegrationConfiguration::create([
            'organization_id' => $organization->id,
            'clinic_id' => $clinic->id,
            'scope_key' => 'clinic:'.$clinic->id,
            'integration_key' => 'email',
            'mode' => 'disabled',
            'enabled' => false,
            'settings' => ['credentials' => []],
        ]);

        app()->call([new SendConsultationSummary($outboxId), 'handle']);

        Mail::assertNothingSent();
        $this->assertDatabaseHas('consultation_message_outbox', [
            'id' => $outboxId,
            'status' => 'disabled',
            'failure_reason' => 'integration_disabled',
        ]);
        $this->assertSame(0, IntegrationExecution::count());
    }

    private function consultationOutbox(): array
    {
        $organization = Organization::create(['name' => 'Synthetic Group', 'slug' => 'synthetic-group']);
        $clinic = $organization->clinics()->create(['name' => 'Synthetic Clinic', 'slug' => 'synthetic-clinic']);
        $doctor = User::factory()->create();
        $appointment = AppointmentRequest::create([
            'organization_id' => $organization->id,
            'clinic_id' => $clinic->id,
            'reference' => 'AR-SUMMARY000001',
            'patient_name' => 'Synthetic Patient',
            'patient_email' => 'patient@example.test',
            'patient_phone' => '9999999999',
            'preferred_date' => today(),
            'preferred_time' => '10:30',
            'status' => 'completed',
            'contact_consent_at' => now(),
        ]);
        $consultation = Consultation::create([
            'organization_id' => $organization->id,
            'clinic_id' => $clinic->id,
            'appointment_request_id' => $appointment->id,
            'doctor_user_id' => $doctor->id,
            'diagnosis' => 'Synthetic diagnosis',
            'status' => 'completed',
            'completed_at' => now(),
        ]);
        $outboxId = DB::table('consultation_message_outbox')->insertGetId([
            'organization_id' => $organization->id,
            'consultation_id' => $consultation->id,
            'recipient' => $appointment->patient_email,
            'status' => 'queued',
            'queued_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return [$organization, $clinic, $outboxId];
    }
}
