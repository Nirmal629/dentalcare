<?php

namespace Tests\Feature;

use App\Jobs\SendFollowUpReminder;
use App\Models\AppointmentReminderDelivery;
use App\Models\AppointmentRequest;
use App\Models\IntegrationConfiguration;
use App\Models\IntegrationExecution;
use App\Models\Organization;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class AppointmentReminderTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        \Illuminate\Support\Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_daily_dispatch_queues_only_eligible_five_day_followups_and_is_idempotent(): void
    {
        $this->travelTo(now()->startOfDay());
        Queue::fake();
        [$organization, $clinic] = $this->tenant();
        $eligible = $this->followUp($organization, $clinic, ['preferred_date' => today()->addDays(5)]);
        $this->followUp($organization, $clinic, ['preferred_date' => today()->addDays(5), 'status' => 'pending', 'reference' => 'AR-PENDING00001']);
        $this->followUp($organization, $clinic, ['preferred_date' => today()->addDays(5), 'patient_email' => null, 'reference' => 'AR-NOEMAIL00001']);
        $this->followUp($organization, $clinic, ['preferred_date' => today()->addDays(6), 'reference' => 'AR-WRONGDATE001']);

        $this->artisan('appointments:send-follow-up-reminders')->assertSuccessful();
        $this->artisan('appointments:send-follow-up-reminders')->assertSuccessful();

        $delivery = AppointmentReminderDelivery::where('appointment_request_id', $eligible->id)->firstOrFail();
        $this->assertSame('queued', $delivery->status);
        $this->assertDatabaseCount('appointment_reminder_deliveries', 1);
        Queue::assertPushed(SendFollowUpReminder::class, 1);
    }

    public function test_reminder_job_records_simulation_without_sending_email(): void
    {
        Mail::fake();
        [$organization, $clinic] = $this->tenant();
        $followUp = $this->followUp($organization, $clinic, ['preferred_date' => today()->addDays(5)]);
        $delivery = AppointmentReminderDelivery::create([
            'organization_id' => $organization->id, 'appointment_request_id' => $followUp->id,
            'reminder_type' => 'follow_up_five_day', 'channel' => 'email', 'scheduled_for' => $followUp->preferred_date,
            'status' => 'queued', 'queued_at' => now(),
        ]);

        app()->call([new SendFollowUpReminder($delivery->id), 'handle']);

        Mail::assertNothingSent();
        $this->assertDatabaseHas('appointment_reminder_deliveries', [
            'id' => $delivery->id,
            'status' => 'simulated',
            'attempts' => 1,
            'sent_at' => null,
            'last_error_code' => 'simulation_only_not_sent',
        ]);
        $this->assertDatabaseHas('integration_executions', [
            'organization_id' => $organization->id,
            'integration_key' => 'email',
            'operation' => 'follow_up_reminder_delivery',
            'status' => 'simulated',
            'is_simulated' => true,
        ]);
    }

    public function test_reminder_job_respects_disabled_email_integration(): void
    {
        Mail::fake();
        [$organization, $clinic] = $this->tenant();
        IntegrationConfiguration::create([
            'organization_id' => $organization->id,
            'clinic_id' => $clinic->id,
            'scope_key' => 'clinic:'.$clinic->id,
            'integration_key' => 'email',
            'mode' => 'disabled',
            'enabled' => false,
            'settings' => ['credentials' => []],
        ]);
        $followUp = $this->followUp($organization, $clinic, ['preferred_date' => today()->addDays(5)]);
        $delivery = AppointmentReminderDelivery::create([
            'organization_id' => $organization->id, 'appointment_request_id' => $followUp->id,
            'reminder_type' => 'follow_up_five_day', 'channel' => 'email', 'scheduled_for' => $followUp->preferred_date,
            'status' => 'queued', 'queued_at' => now(),
        ]);

        app()->call([new SendFollowUpReminder($delivery->id), 'handle']);

        Mail::assertNothingSent();
        $this->assertDatabaseHas('appointment_reminder_deliveries', [
            'id' => $delivery->id,
            'status' => 'disabled',
            'last_error_code' => 'integration_disabled',
        ]);
        $this->assertSame(0, IntegrationExecution::count());
    }

    public function test_job_suppresses_followup_that_changed_after_queueing(): void
    {
        Mail::fake();
        [$organization, $clinic] = $this->tenant();
        $followUp = $this->followUp($organization, $clinic, ['preferred_date' => today()->addDays(5)]);
        $delivery = AppointmentReminderDelivery::create([
            'organization_id' => $organization->id, 'appointment_request_id' => $followUp->id,
            'reminder_type' => 'follow_up_five_day', 'channel' => 'email', 'scheduled_for' => $followUp->preferred_date,
            'status' => 'queued', 'queued_at' => now(),
        ]);
        $followUp->update(['status' => 'cancelled']);

        app()->call([new SendFollowUpReminder($delivery->id), 'handle']);

        Mail::assertNothingSent();
        $this->assertDatabaseHas('appointment_reminder_deliveries', ['id' => $delivery->id, 'status' => 'suppressed']);
    }

    public function test_signed_patient_cancel_is_audited_and_can_only_be_used_once(): void
    {
        [$organization, $clinic] = $this->tenant();
        $followUp = $this->followUp($organization, $clinic, ['preferred_date' => today()->addDays(5)]);
        $url = $this->manageUrl($organization, $followUp, 'appointments.followups.cancel');
        $manageUrl = $this->manageUrl($organization, $followUp, 'appointments.followups.manage');
        $this->get($manageUrl)->assertOk();

        $this->post($url)->assertRedirect(route('appointments.followups.result'));
        $this->assertDatabaseHas('appointment_requests', ['id' => $followUp->id, 'status' => 'cancelled', 'reminder_action' => 'cancelled']);
        $this->assertDatabaseHas('security_audit_logs', ['action' => 'patient.follow_up_cancelled', 'subject_id' => (string) $followUp->id]);
        $this->post($url)->assertStatus(409);
    }

    public function test_signed_patient_reschedule_requires_new_front_desk_confirmation_and_invalidates_old_link(): void
    {
        [$organization, $clinic] = $this->tenant();
        $followUp = $this->followUp($organization, $clinic, ['preferred_date' => today()->addDays(5)]);
        $newDate = today()->addDays(12)->toDateString();
        $role = \App\Models\Role::create(['organization_id' => $organization->id, 'name' => 'Doctor', 'key' => 'doctor']);
        $doctor = \App\Models\User::factory()->create();
        $organization->users()->attach($doctor, ['role_id' => $role->id, 'clinic_id' => $clinic->id, 'is_active' => true]);
        $followUp->update(['doctor_user_id' => $doctor->id]);
        \App\Models\DoctorAvailability::create(['organization_id' => $organization->id, 'clinic_id' => $clinic->id, 'doctor_user_id' => $doctor->id, 'weekday' => \Carbon\CarbonImmutable::parse($newDate)->dayOfWeek, 'starts_at' => '09:00', 'ends_at' => '17:00']);
        $url = $this->manageUrl($organization, $followUp, 'appointments.followups.reschedule');

        $conflict = $this->followUp($organization, $clinic, ['reference' => 'AR-RESCHEDULE-CONFLICT', 'doctor_user_id' => $doctor->id, 'preferred_date' => $newDate, 'preferred_time' => '14:15', 'status' => 'pending']);
        $this->post($url, ['preferred_date' => $newDate, 'preferred_time' => '14:30'])->assertSessionHasErrors('preferred_time');
        $this->assertSame('confirmed', $followUp->fresh()->status);
        $this->assertSame(0, $followUp->fresh()->reminder_token_version);
        $conflict->update(['status' => 'cancelled']);
        $this->post($url, ['preferred_date' => $newDate, 'preferred_time' => '14:30'])->assertRedirect(route('appointments.followups.result'));
        $followUp->refresh();
        $this->assertSame($newDate, $followUp->preferred_date->toDateString());
        $this->assertSame('14:30', $followUp->preferred_time);
        $this->assertSame('pending', $followUp->status);
        $this->assertSame('rescheduled', $followUp->reminder_action);
        $this->assertSame(1, $followUp->reminder_token_version);
        $this->assertDatabaseHas('security_audit_logs', ['action' => 'patient.follow_up_reschedule_requested', 'subject_id' => (string) $followUp->id]);
        $this->post($url, ['preferred_date' => today()->addDays(13)->toDateString(), 'preferred_time' => '15:00'])->assertForbidden();
    }

    public function test_expired_and_cross_organization_signed_links_are_rejected(): void
    {
        [$organization, $clinic] = $this->tenant();
        $otherOrganization = Organization::create(['name' => 'Other Group', 'slug' => 'other-group']);
        $followUp = $this->followUp($organization, $clinic, ['preferred_date' => today()->addDays(5)]);
        $expired = URL::temporarySignedRoute('appointments.followups.manage', now()->subMinute(), [
            'organization' => $organization->slug, 'appointmentRequest' => $followUp->id, 'version' => 0,
        ], false);
        $this->get($expired)->assertForbidden();
        $wrongTenant = URL::temporarySignedRoute('appointments.followups.manage', now()->addDay(), [
            'organization' => $otherOrganization->slug, 'appointmentRequest' => $followUp->id, 'version' => 0,
        ], false);
        $this->get($wrongTenant)->assertNotFound();
    }

    public function test_rescheduling_uses_clinic_local_date_bounds(): void
    {
        $this->travelTo(\Carbon\Carbon::parse('2027-01-02 01:00:00', 'UTC'));
        [$organization, $clinic] = $this->tenant();
        $clinic->update(['settings' => ['booking_timezone' => 'America/Los_Angeles']]);
        $followUp = $this->followUp($organization, $clinic);
        $role = \App\Models\Role::create(['organization_id' => $organization->id, 'name' => 'Doctor', 'key' => 'doctor']);
        $doctor = \App\Models\User::factory()->create();
        $organization->users()->attach($doctor, ['role_id' => $role->id, 'clinic_id' => $clinic->id, 'is_active' => true]);
        $followUp->update(['doctor_user_id' => $doctor->id]);
        \App\Models\DoctorAvailability::create(['organization_id' => $organization->id, 'clinic_id' => $clinic->id, 'doctor_user_id' => $doctor->id, 'weekday' => 5, 'starts_at' => '18:00', 'ends_at' => '20:00']);
        $this->get($this->manageUrl($organization, $followUp, 'appointments.followups.manage'))
            ->assertOk()->assertSee('min="2027-01-01"', false)->assertSee('max="2028-01-01"', false);
        $url = $this->manageUrl($organization, $followUp, 'appointments.followups.reschedule');
        $this->post($url, ['preferred_date' => '2026-12-31', 'preferred_time' => '18:00'])->assertSessionHasErrors('preferred_date');
        $this->post($url, ['preferred_date' => '2028-01-02', 'preferred_time' => '18:00'])->assertSessionHasErrors('preferred_date');
        $this->post($url, ['preferred_date' => '2027-01-01', 'preferred_time' => '18:00'])->assertSessionHasNoErrors();
        $this->assertSame('2027-01-01', $followUp->fresh()->preferred_date->toDateString());
    }

    private function tenant(): array
    {
        $organization = Organization::create(['name' => 'Synthetic Group', 'slug' => 'synthetic-group']);
        $clinic = $organization->clinics()->create(['name' => 'Synthetic Clinic', 'slug' => 'synthetic-clinic']);
        return [$organization, $clinic];
    }

    private function followUp(Organization $organization, $clinic, array $overrides = []): AppointmentRequest
    {
        static $sequence = 0;
        $sequence++;
        return AppointmentRequest::create(array_merge([
            'organization_id' => $organization->id, 'clinic_id' => $clinic->id,
            'reference' => sprintf('AR-SYNTH%08d', $sequence), 'request_type' => 'follow_up',
            'patient_name' => 'Synthetic Patient', 'patient_email' => 'patient@example.test', 'patient_phone' => '9999999999',
            'preferred_date' => today()->addDays(5), 'preferred_time' => '10:30', 'status' => 'confirmed',
            'contact_consent_at' => now(), 'confirmed_at' => now(),
        ], $overrides));
    }

    private function manageUrl(Organization $organization, AppointmentRequest $followUp, string $route): string
    {
        return URL::temporarySignedRoute($route, $followUp->preferred_date->copy()->endOfDay()->addDays(2), [
            'organization' => $organization->slug, 'appointmentRequest' => $followUp->id,
            'version' => $followUp->reminder_token_version,
        ], false);
    }
}
