<?php

namespace Tests\Feature;

use App\Models\AppointmentRequest;
use App\Models\Consultation;
use App\Models\Organization;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Models\DoctorAvailability;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\Events\NotificationSending;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use App\Notifications\PatientCheckedIn;
use Tests\TestCase;

class AppointmentRequestTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_website_booking_cta_opens_the_clinic_request_form(): void
    {
        [$organization, $clinic] = $this->setupTenant();
        $clinic->update(['status' => 'active']);

        $bookingUrl = route('appointments.create', [$organization->slug, $clinic->slug]);
        $this->get(route('home'))->assertOk()->assertSee($bookingUrl, false);
        $this->get($bookingUrl)->assertOk()->assertSee('Request');
    }

    public function test_public_website_does_not_offer_online_booking_without_an_active_clinic(): void
    {
        $organization = Organization::create(['name' => 'Unavailable Clinic', 'slug' => 'unavailable-clinic']);
        $organization->clinics()->create(['name' => 'Paused Clinic', 'slug' => 'paused-clinic', 'status' => 'inactive']);

        $this->get(route('contact'))->assertOk()
            ->assertDontSee('Request an appointment online')
            ->assertDontSee(route('contact').'#contact-form', false)
            ->assertSee('Online enquiries are not enabled for this website workspace yet.');
    }

    public function test_public_booking_rejects_a_held_clinic_time_slot(): void
    {
        [$organization, $clinic, , $doctor] = $this->setupTenant();
        $payload = [
            'patient_name' => 'First Patient', 'patient_phone' => '1234567890',
            'preferred_date' => now()->addDays(2)->toDateString(), 'preferred_time' => '11:00',
            'contact_consent' => 'yes', 'doctor_user_id' => $doctor->id,
        ];
        $this->schedule($organization, $clinic, $doctor, $payload['preferred_date']);
        $this->post(route('appointments.store', [$organization->slug, $clinic->slug]), $payload)->assertSessionHasNoErrors();
        $this->post(route('appointments.store', [$organization->slug, $clinic->slug]), array_merge($payload, ['patient_name' => 'Second Patient']))
            ->assertSessionHasErrors('preferred_time');
        $this->post(route('appointments.store', [$organization->slug, $clinic->slug]), array_merge($payload, ['preferred_date' => \Carbon\CarbonImmutable::parse($payload['preferred_date'])->format('m/d/Y')]))
            ->assertSessionHasErrors('preferred_time');
        $this->assertDatabaseCount('appointment_requests', 1);
    }

    public function test_doctor_capacity_overlaps_across_clinics_and_preserves_legacy_holds(): void
    {
        [$organization, $clinic, , $doctor] = $this->setupTenant();
        $clinic->update(['settings' => ['booking_timezone' => 'UTC']]);
        $otherClinic = $organization->clinics()->create(['name' => 'Other Clinic', 'slug' => 'other-clinic', 'settings' => ['booking_timezone' => 'Asia/Kolkata']]);
        $organization->users()->updateExistingPivot($doctor->id, ['clinic_id' => null]);
        $roleId = $organization->users()->whereKey($doctor->id)->firstOrFail()->pivot->role_id;
        $otherDoctor = User::factory()->create();
        $organization->users()->attach($otherDoctor, ['role_id' => $roleId, 'clinic_id' => $clinic->id, 'is_active' => true]);
        $date = now()->addDays(3)->toDateString();
        $this->schedule($organization, $clinic, $doctor, $date);
        $this->schedule($organization, $clinic, $otherDoctor, $date);
        DoctorAvailability::create(['organization_id' => $organization->id, 'clinic_id' => $otherClinic->id, 'doctor_user_id' => $doctor->id, 'weekday' => \Carbon\CarbonImmutable::parse($date)->dayOfWeek, 'starts_at' => '14:15', 'ends_at' => '16:15']);
        $payload = ['patient_name' => 'Synthetic', 'patient_phone' => '1234567890', 'preferred_date' => $date, 'preferred_time' => '09:00', 'contact_consent' => 'yes', 'doctor_user_id' => $doctor->id];
        $this->post(route('appointments.store', [$organization->slug, $clinic->slug]), $payload)->assertSessionHasNoErrors();
        $slots = $this->getJson(route('appointments.slots', [$organization->slug, $otherClinic->slug, 'date' => $date, 'doctor_user_id' => $doctor->id]))->assertOk()->json('slots');
        $this->assertNotContains('14:15', $slots);
        $this->assertNotContains('14:45', $slots);
        $this->assertContains('15:15', $slots);
        $payload['doctor_user_id'] = $otherDoctor->id;
        $this->post(route('appointments.store', [$organization->slug, $clinic->slug]), $payload)->assertSessionHasNoErrors();
        $legacy = AppointmentRequest::create(['organization_id' => $organization->id, 'clinic_id' => $clinic->id, 'reference' => 'AR-LEGACY-HOLD', 'patient_name' => 'Synthetic', 'patient_phone' => '1234567890', 'preferred_date' => $date, 'preferred_time' => '10:15', 'status' => 'pending', 'contact_consent_at' => now()]);
        $payload['preferred_time'] = '10:00';
        $this->post(route('appointments.store', [$organization->slug, $clinic->slug]), $payload)->assertSessionHasErrors('preferred_time');
        $legacy->update(['status' => 'cancelled']);
        $this->post(route('appointments.store', [$organization->slug, $clinic->slug]), $payload)->assertSessionHasNoErrors();
    }

    public function test_doctor_cannot_be_assigned_to_two_confirmed_visits_at_same_time(): void
    {
        [$organization, $clinic, $staff, $doctor] = $this->setupTenant();
        $base = ['patient_name' => 'Patient', 'patient_phone' => '1234567890', 'preferred_date' => now()->addDays(3)->toDateString(), 'preferred_time' => '12:00', 'contact_consent' => 'yes', 'doctor_user_id' => $doctor->id];
        $this->schedule($organization, $clinic, $doctor, $base['preferred_date']);
        $this->post(route('appointments.store', [$organization->slug, $clinic->slug]), $base)->assertSessionHasNoErrors();
        $first = AppointmentRequest::firstOrFail();
        $this->actingAs($staff)->put(route('organization.appointments.update', [$organization->slug, $first->id]), ['status' => 'confirmed', 'doctor_user_id' => $doctor->id])->assertSessionHasNoErrors();
        $second = AppointmentRequest::create(['organization_id' => $organization->id, 'clinic_id' => $clinic->id, 'reference' => 'AR-SECOND', 'patient_name' => 'Second', 'patient_phone' => '1234567890', 'preferred_date' => $base['preferred_date'], 'preferred_time' => $base['preferred_time'], 'status' => 'pending', 'contact_consent_at' => now()]);
        $this->actingAs($staff)->put(route('organization.appointments.update', [$organization->slug, $second->id]), ['status' => 'confirmed', 'doctor_user_id' => $doctor->id])->assertSessionHasErrors('doctor_user_id');
        $this->assertSame('pending', $second->fresh()->status);
    }

    public function test_doctor_schedule_blocks_confirmation_outside_availability(): void
    {
        [$organization, $clinic, $staff, $doctor] = $this->setupTenant();
        $date = now()->next('Monday')->toDateString();
        DoctorAvailability::create(['organization_id' => $organization->id, 'clinic_id' => $clinic->id, 'doctor_user_id' => $doctor->id, 'weekday' => 1, 'starts_at' => '09:00', 'ends_at' => '17:00']);
        $booking = AppointmentRequest::create(['organization_id' => $organization->id, 'clinic_id' => $clinic->id, 'reference' => 'AR-SCHEDULE', 'patient_name' => 'Scheduled Patient', 'patient_phone' => '1234567890', 'preferred_date' => $date, 'preferred_time' => '18:00', 'status' => 'pending', 'contact_consent_at' => now()]);
        $this->actingAs($staff)->put(route('organization.appointments.update', [$organization->slug, $booking->id]), ['status' => 'confirmed', 'doctor_user_id' => $doctor->id])->assertSessionHasErrors('doctor_user_id');
        $this->assertSame('pending', $booking->fresh()->status);
    }

    public function test_slot_endpoint_returns_only_open_schedule_slots(): void
    {
        [$organization, $clinic, $staff, $doctor] = $this->setupTenant();
        $date = now()->next('Monday')->toDateString();
        DoctorAvailability::create(['organization_id'=>$organization->id,'clinic_id'=>$clinic->id,'doctor_user_id'=>$doctor->id,'weekday'=>1,'starts_at'=>'09:00','ends_at'=>'10:30']);
        AppointmentRequest::create(['organization_id'=>$organization->id,'clinic_id'=>$clinic->id,'reference'=>'AR-HELD','patient_name'=>'Held','patient_phone'=>'1234567890','preferred_date'=>$date,'preferred_time'=>'09:30','status'=>'pending','contact_consent_at'=>now()]);
        $response = $this->getJson(route('appointments.slots', [$organization->slug, $clinic->slug, 'date'=>$date, 'doctor_user_id'=>$doctor->id]))->assertOk();
        $this->assertSame(['09:00','10:00'], $response->json('slots'));
        \App\Models\ClinicClosure::create(['organization_id'=>$organization->id,'clinic_id'=>$clinic->id,'closed_on'=>$date,'reason'=>'Holiday']);
        $this->getJson(route('appointments.slots', [$organization->slug, $clinic->slug, 'date'=>$date, 'doctor_user_id'=>$doctor->id]))->assertJson(['slots'=>[]]);
    }

    public function test_calendar_event_feed_contains_doctor_windows_and_booked_status_without_patient_name(): void
    {
        [$organization, $clinic, $staff, $doctor] = $this->setupTenant();
        $date = now()->next('Monday')->toDateString();
        DoctorAvailability::create(['organization_id'=>$organization->id,'clinic_id'=>$clinic->id,'doctor_user_id'=>$doctor->id,'weekday'=>1,'starts_at'=>'09:00','ends_at'=>'10:00']);
        AppointmentRequest::create(['organization_id'=>$organization->id,'clinic_id'=>$clinic->id,'doctor_user_id'=>$doctor->id,'reference'=>'AR-CAL','patient_name'=>'Private Patient','patient_phone'=>'1234567890','preferred_date'=>$date,'preferred_time'=>'09:30','status'=>'confirmed','contact_consent_at'=>now()]);
        $json = $this->getJson(route('appointments.calendar.events', [$organization->slug,$clinic->slug, 'start'=>$date, 'end'=>$date]))->assertOk()->json();
        $this->assertGreaterThanOrEqual(1, count($json));
        $this->assertStringContainsString('Available', collect($json)->firstWhere('className','calendar-available')['title'] ?? '');
        $this->assertStringNotContainsString('Private Patient', json_encode($json));
    }

    public function test_patient_request_is_saved_pending_and_staff_can_confirm_it(): void
    {
        [$organization, $clinic, $staff, $doctor] = $this->setupTenant();
        $url = route('appointments.store', [$organization->slug, $clinic->slug]);
        $this->schedule($organization, $clinic, $doctor, now()->addDays(2)->toDateString());
        $this->post($url, [
            'patient_name' => 'Synthetic Patient', 'patient_phone' => '+919999999999',
            'patient_email' => 'patient@example.test', 'service_key' => 'preventive-dentistry',
            'preferred_date' => now()->addDays(2)->toDateString(), 'preferred_time' => '11:00', 'contact_consent' => 'yes', 'doctor_user_id' => $doctor->id,
        ])->assertSessionHasNoErrors();
        $booking = AppointmentRequest::firstOrFail();
        $this->assertSame('pending', $booking->status);
        $this->assertNotNull($booking->contact_consent_at);
        $this->get(route('appointments.requested', [$organization->slug, $clinic->slug, $booking->reference]))->assertOk()->assertSee('not confirmed yet');

        $this->actingAs($staff)->put(route('organization.appointments.update', [$organization->slug, $booking->id]), ['status' => 'confirmed', 'doctor_user_id' => $doctor->id])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('appointment_requests', ['id' => $booking->id, 'status' => 'confirmed', 'handled_by' => $staff->id, 'doctor_user_id' => $doctor->id]);
        $this->assertDatabaseHas('security_audit_logs', ['action' => 'appointment_request.confirmed']);
    }

    public function test_request_rejects_invalid_date_or_missing_contact_consent(): void
    {
        [$organization, $clinic] = $this->setupTenant();
        $this->post(route('appointments.store', [$organization->slug, $clinic->slug]), [
            'patient_name' => 'Synthetic Patient', 'patient_phone' => '1234567890',
            'preferred_date' => now()->subDay()->toDateString(), 'preferred_time' => 'not-time',
        ])->assertSessionHasErrors(['preferred_date', 'preferred_time', 'contact_consent']);
        $this->assertDatabaseCount('appointment_requests', 0);
    }

    public function test_clinic_route_cannot_be_used_under_another_organization_and_updates_are_one_way(): void
    {
        [$organization, $clinic, $staff] = $this->setupTenant();
        $other = Organization::create(['name' => 'Other Tenant', 'slug' => 'other-tenant']);
        $this->get(route('appointments.create', [$other->slug, $clinic->slug]))->assertNotFound();
        $booking = AppointmentRequest::create([
            'organization_id' => $organization->id, 'clinic_id' => $clinic->id, 'reference' => 'AR-SYNTHETIC01',
            'patient_name' => 'Synthetic Patient', 'patient_phone' => '1234567890', 'preferred_date' => now()->addDay(),
            'preferred_time' => '10:00', 'status' => 'present', 'contact_consent_at' => now(),
        ]);
        $this->actingAs($staff)->put(route('organization.appointments.update', [$organization->slug, $booking->id]), ['status' => 'cancelled'])->assertStatus(409);
        $this->put(route('organization.appointments.update', [$other->slug, $booking->id]), ['status' => 'cancelled'])->assertNotFound();
    }

    public function test_front_desk_checkin_notifies_the_assigned_doctor(): void
    {
        [$organization, $clinic, $staff, $doctor] = $this->setupTenant();
        Notification::fake();
        $booking = AppointmentRequest::create([
            'organization_id' => $organization->id, 'clinic_id' => $clinic->id, 'doctor_user_id' => $doctor->id,
            'reference' => 'AR-CHECKIN0001', 'patient_name' => 'Synthetic Patient', 'patient_phone' => '1234567890',
            'preferred_date' => now()->toDateString(), 'preferred_time' => '10:00', 'status' => 'confirmed', 'contact_consent_at' => now(),
        ]);
        $this->actingAs($staff)->post(route('frontdesk.appointments.checkin', [$organization->slug, $booking->id]))->assertRedirect();
        $this->assertDatabaseHas('appointment_requests', ['id' => $booking->id, 'status' => 'present']);
        Notification::assertSentTo($doctor, PatientCheckedIn::class);
        $this->assertDatabaseHas('security_audit_logs', ['action' => 'appointment.patient_checked_in']);
    }

    public function test_super_admin_with_checkin_permission_can_check_in_from_the_shared_queue(): void
    {
        [$organization, $clinic, , $doctor] = $this->setupTenant();
        $permission = Permission::where('key', 'appointments.checkin')->firstOrFail();
        $adminRole = Role::create(['organization_id' => $organization->id, 'name' => 'Super Admin', 'key' => 'super-admin']);
        $adminRole->permissions()->attach($permission->id);
        $admin = User::factory()->create();
        $organization->users()->attach($admin, ['role_id' => $adminRole->id, 'clinic_id' => null, 'is_active' => true]);
        $booking = AppointmentRequest::create([
            'organization_id' => $organization->id, 'clinic_id' => $clinic->id, 'doctor_user_id' => $doctor->id,
            'reference' => 'AR-ADMINCHECK01', 'patient_name' => 'Synthetic Patient', 'patient_phone' => '1234567890',
            'preferred_date' => now()->toDateString(), 'preferred_time' => '10:00', 'status' => 'confirmed', 'contact_consent_at' => now(),
        ]);

        $this->actingAs($admin)->post(route('frontdesk.appointments.checkin', [$organization->slug, $booking->id]))->assertRedirect();
        $this->assertDatabaseHas('appointment_requests', ['id' => $booking->id, 'status' => 'present']);
    }

    public function test_front_desk_is_limited_to_its_assigned_clinic(): void
    {
        [$organization, , $staff] = $this->setupTenant();
        $otherClinic = $organization->clinics()->create(['name' => 'Other Clinic', 'slug' => 'other-clinic']);
        $hiddenRequest = AppointmentRequest::create([
            'organization_id' => $organization->id, 'clinic_id' => $otherClinic->id, 'reference' => 'AR-OTHERCLINIC1',
            'patient_name' => 'Hidden Synthetic Patient', 'patient_phone' => '1234567890', 'preferred_date' => now()->addDay(),
            'preferred_time' => '09:00', 'status' => 'pending', 'contact_consent_at' => now(),
        ]);
        $response = $this->actingAs($staff)->get(route('organization.appointments.index', $organization->slug));
        $response->assertOk()->assertDontSee('Hidden Synthetic Patient');
        $this->put(route('organization.appointments.update', [$organization->slug, $hiddenRequest->id]), ['status' => 'cancelled'])->assertNotFound();
    }

    public function test_staff_cannot_assign_a_doctor_from_another_clinic(): void
    {
        [$organization, $clinic, $staff, $doctor] = $this->setupTenant();
        $otherClinic = $organization->clinics()->create(['name' => 'Other Clinic', 'slug' => 'other-clinic']);
        $organization->users()->updateExistingPivot($doctor->id, ['clinic_id' => $otherClinic->id]);
        $booking = AppointmentRequest::create([
            'organization_id' => $organization->id, 'clinic_id' => $clinic->id, 'reference' => 'AR-WRONGCLINIC01',
            'patient_name' => 'Synthetic Patient', 'patient_phone' => '1234567890', 'preferred_date' => now()->addDay(),
            'preferred_time' => '10:00', 'status' => 'pending', 'contact_consent_at' => now(),
        ]);

        $this->actingAs($staff)->put(route('organization.appointments.update', [$organization->slug, $booking->id]), [
            'status' => 'confirmed', 'doctor_user_id' => $doctor->id,
        ])->assertSessionHasErrors('doctor_user_id');
        $this->assertDatabaseHas('appointment_requests', ['id' => $booking->id, 'status' => 'pending', 'doctor_user_id' => null]);
    }

    public function test_assigned_doctor_can_complete_a_check_in_consultation_and_audit_it(): void
    {
        [$organization, $clinic, $staff, $doctor] = $this->setupTenant();
        $consultPermission = Permission::firstOrCreate(['key' => 'consultations.manage'], ['description' => 'Manage consultations']);
        $doctorRole = $organization->users()->whereKey($doctor->id)->firstOrFail()->pivot->role_id;
        Role::findOrFail($doctorRole)->permissions()->syncWithoutDetaching([$consultPermission->id]);
        $booking = AppointmentRequest::create([
            'organization_id' => $organization->id, 'clinic_id' => $clinic->id, 'doctor_user_id' => $doctor->id,
            'reference' => 'AR-CONSULT000001', 'patient_name' => 'Synthetic Patient', 'patient_phone' => '1234567890', 'patient_email' => 'patient@example.test',
            'preferred_date' => now()->toDateString(), 'preferred_time' => '10:00', 'status' => 'present',
            'contact_consent_at' => now(), 'checked_in_at' => now(),
        ]);

        $this->actingAs($doctor)->get(route('doctor.consultations.edit', [$organization->slug, $booking->id]))->assertOk()->assertSee('Patient consultation');
        $followUpDate = now()->addWeeks(4)->toDateString();
        $this->schedule($organization, $clinic, $doctor, $followUpDate);
        $this->post(route('doctor.consultations.store', [$organization->slug, $booking->id]), [
            'diagnosis' => 'Synthetic diagnosis', 'follow_up_date' => $followUpDate, 'follow_up_time' => '10:30',
        ])->assertSessionHasErrors('follow_up_consent');
        $this->assertDatabaseCount('consultations', 0);
        $conflict = AppointmentRequest::create(['organization_id' => $organization->id, 'clinic_id' => $clinic->id, 'doctor_user_id' => $doctor->id, 'reference' => 'AR-FOLLOWUP-CONFLICT', 'patient_name' => 'Synthetic', 'patient_phone' => '1234567890', 'preferred_date' => $followUpDate, 'preferred_time' => '10:15', 'status' => 'pending', 'contact_consent_at' => now()]);
        $this->post(route('doctor.consultations.store', [$organization->slug, $booking->id]), [
            'diagnosis' => 'Synthetic diagnosis', 'follow_up_date' => $followUpDate, 'follow_up_time' => '10:30', 'follow_up_consent' => 'yes',
        ])->assertSessionHasErrors('follow_up_time');
        $this->assertDatabaseCount('consultations', 0);
        $this->assertSame('present', $booking->fresh()->status);
        $conflict->update(['status' => 'cancelled']);
        $this->post(route('doctor.consultations.store', [$organization->slug, $booking->id]), [
            'diagnosis' => 'Synthetic diagnosis', 'recommendations' => 'Synthetic care plan', 'medicines' => 'Synthetic medication',
            'follow_up_date' => $followUpDate, 'follow_up_time' => '10:30', 'follow_up_consent' => 'yes',
        ])->assertRedirect(route('doctor.consultations.edit', [$organization->slug, $booking->id]));
        $this->assertDatabaseHas('consultations', ['appointment_request_id' => $booking->id, 'doctor_user_id' => $doctor->id, 'diagnosis' => 'Synthetic diagnosis']);
        $this->assertDatabaseHas('consultation_message_outbox', ['consultation_id' => Consultation::first()->id, 'recipient' => 'patient@example.test', 'status' => 'queued']);
        $this->assertDatabaseHas('appointment_requests', ['id' => $booking->id, 'status' => 'completed']);
        $this->assertDatabaseHas('security_audit_logs', ['action' => 'consultation.completed']);
        $this->assertSame(1, Consultation::where('appointment_request_id', $booking->id)->count());
        $followUp = AppointmentRequest::where('parent_appointment_request_id', $booking->id)->firstOrFail();
        $this->assertSame('follow_up', $followUp->request_type);
        $this->assertSame('pending', $followUp->status);
        $this->assertSame($doctor->id, $followUp->doctor_user_id);
        $this->assertSame($followUpDate, $followUp->preferred_date->toDateString());
        $this->assertDatabaseHas('security_audit_logs', ['action' => 'consultation.follow_up_requested']);
        $this->get(route('doctor.dashboard'))->assertOk()->assertSee('Follow-up requests')->assertSee('Synthetic Patient');
        $this->actingAs($staff)->get(route('organization.appointments.index', $organization->slug))->assertOk()->assertSee('Follow-up');
        $this->actingAs($doctor);
        $this->post(route('doctor.consultations.store', [$organization->slug, $booking->id]), [
            'diagnosis' => 'Updated synthetic diagnosis', 'follow_up_date' => $followUpDate,
            'follow_up_time' => '10:30', 'follow_up_consent' => 'yes',
        ])->assertSessionHasNoErrors();
        $this->assertSame(1, AppointmentRequest::where('parent_appointment_request_id', $booking->id)->count());
        $this->actingAs($staff)->put(route('organization.appointments.update', [$organization->slug, $followUp->id]), [
            'status' => 'confirmed', 'doctor_user_id' => $doctor->id,
        ])->assertRedirect();
        $this->actingAs($doctor)->post(route('doctor.consultations.store', [$organization->slug, $booking->id]), [
            'diagnosis' => 'Final synthetic diagnosis', 'follow_up_date' => $followUpDate,
            'follow_up_time' => '10:30', 'follow_up_consent' => 'yes',
        ])->assertRedirect();
        $this->assertDatabaseHas('appointment_requests', ['id' => $followUp->id, 'status' => 'confirmed']);

        $otherDoctor = User::factory()->create();
        $organization->users()->attach($otherDoctor, ['role_id' => $doctorRole, 'clinic_id' => $clinic->id, 'is_active' => true]);
        $this->actingAs($otherDoctor)->get(route('doctor.consultations.edit', [$organization->slug, $booking->id]))->assertNotFound();
        $this->post(route('doctor.consultations.store', [$organization->slug, $booking->id]), ['diagnosis' => 'Unauthorized overwrite'])->assertNotFound();
        $this->assertDatabaseHas('consultations', ['appointment_request_id' => $booking->id, 'diagnosis' => 'Final synthetic diagnosis']);
    }

    public function test_doctor_cannot_access_an_assigned_consultation_outside_current_clinic_scope(): void
    {
        [$organization, $clinic, , $doctor] = $this->setupTenant();
        $otherClinic = $organization->clinics()->create(['name' => 'Other Clinic', 'slug' => 'other-clinic']);
        $booking = AppointmentRequest::create([
            'organization_id' => $organization->id, 'clinic_id' => $clinic->id, 'doctor_user_id' => $doctor->id,
            'reference' => 'AR-DOCTOR-SCOPE', 'patient_name' => 'Synthetic Patient', 'patient_phone' => '1234567890',
            'preferred_date' => today(), 'preferred_time' => '10:00', 'status' => 'present', 'contact_consent_at' => now(),
        ]);
        $url = route('doctor.consultations.edit', [$organization->slug, $booking->id]);
        $this->actingAs($doctor)->post($url, ['diagnosis' => 'Synthetic'])->assertSessionHasNoErrors();
        $this->get($url)->assertOk();
        $organization->users()->updateExistingPivot($doctor->id, ['clinic_id' => $otherClinic->id]);
        $this->get($url)->assertNotFound();
        $this->get(route('doctor.consultations.print', [$organization->slug, $booking->id]))->assertNotFound();
        $this->post($url, ['diagnosis' => 'Unauthorized update'])->assertNotFound();
        $this->assertDatabaseHas('consultations', ['appointment_request_id' => $booking->id, 'diagnosis' => 'Synthetic']);
    }

    public function test_consultation_form_accepts_empty_optional_rows_and_validates_partial_rows(): void
    {
        [$organization, $clinic, , $doctor] = $this->setupTenant();
        $booking = AppointmentRequest::create([
            'organization_id' => $organization->id, 'clinic_id' => $clinic->id, 'doctor_user_id' => $doctor->id,
            'reference' => 'AR-FORM-ROWS', 'patient_name' => 'Synthetic Patient', 'patient_phone' => '1234567890',
            'preferred_date' => today(), 'preferred_time' => '10:00', 'status' => 'present', 'contact_consent_at' => now(),
        ]);
        $url = route('doctor.consultations.store', [$organization->slug, $booking->id]);
        $this->actingAs($doctor)->post($url, ['diagnosis' => 'Synthetic', 'prescriptions' => [['name' => '', 'dosage' => 'one']]])
            ->assertSessionHasErrors('prescriptions.0.name');
        $this->post($url, ['diagnosis' => 'Synthetic', 'treatments' => [['name' => '', 'notes' => 'notes']]])
            ->assertSessionHasErrors('treatments.0.name');
        $this->assertDatabaseCount('consultations', 0);
        $this->post($url, ['diagnosis' => 'Synthetic', 'prescriptions' => [['name' => '', 'dosage' => '', 'frequency' => '', 'duration' => '']], 'treatments' => [['name' => 'Cleaning', 'notes' => 'Routine']]])
            ->assertSessionHasNoErrors();
        $consultation = Consultation::where('appointment_request_id', $booking->id)->firstOrFail();
        $this->assertSame([], $consultation->prescription_items);
        $this->assertSame([['name' => 'Cleaning', 'notes' => 'Routine']], $consultation->treatment_items);
        $this->get(route('doctor.consultations.edit', [$organization->slug, $booking->id]))->assertOk()->assertSee('Cleaning');
    }

    public function test_consultation_and_message_outbox_commit_together_and_retry_once(): void
    {
        [$organization, $clinic, , $doctor] = $this->setupTenant();
        $booking = AppointmentRequest::create([
            'organization_id' => $organization->id, 'clinic_id' => $clinic->id, 'doctor_user_id' => $doctor->id,
            'reference' => 'AR-OUTBOX-ROLLBACK', 'patient_name' => 'Synthetic Patient', 'patient_phone' => '1234567890',
            'patient_email' => 'patient@example.test', 'preferred_date' => today(), 'preferred_time' => '10:00',
            'status' => 'present', 'contact_consent_at' => now(),
        ]);
        $url = route('doctor.consultations.store', [$organization->slug, $booking->id]);
        \Illuminate\Support\Facades\DB::unprepared("CREATE TRIGGER fail_consultation_outbox BEFORE INSERT ON consultation_message_outbox BEGIN SELECT RAISE(FAIL, 'synthetic outbox failure'); END");
        $this->actingAs($doctor)->post($url, ['diagnosis' => 'Synthetic'])->assertSessionHasErrors('consultation');
        $this->assertDatabaseCount('consultations', 0);
        $this->assertDatabaseCount('consultation_message_outbox', 0);
        $this->assertSame('present', $booking->fresh()->status);
        \Illuminate\Support\Facades\DB::unprepared('DROP TRIGGER fail_consultation_outbox');
        $this->post($url, ['diagnosis' => 'Synthetic'])->assertSessionHasNoErrors();
        $this->post($url, ['diagnosis' => 'Synthetic'])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('consultations', 1);
        $this->assertDatabaseCount('consultation_message_outbox', 1);
        $this->assertSame('completed', $booking->fresh()->status);
    }

    public function test_consultation_follow_up_uses_clinic_local_date_bounds(): void
    {
        $this->travelTo(\Carbon\Carbon::parse('2027-01-02 01:00:00', 'UTC'));
        [$organization, $clinic, , $doctor] = $this->setupTenant();
        $clinic->update(['settings' => ['booking_timezone' => 'America/Los_Angeles']]);
        $permission = Permission::firstOrCreate(['key' => 'consultations.manage'], ['description' => 'Manage consultations']);
        $role = $organization->users()->whereKey($doctor->id)->firstOrFail()->pivot->role_id;
        Role::findOrFail($role)->permissions()->syncWithoutDetaching([$permission->id]);
        $booking = AppointmentRequest::create([
            'organization_id' => $organization->id, 'clinic_id' => $clinic->id, 'doctor_user_id' => $doctor->id,
            'reference' => 'AR-LOCAL-DATE', 'patient_name' => 'Synthetic Patient', 'patient_phone' => '1234567890',
            'preferred_date' => '2027-01-01', 'preferred_time' => '16:00', 'status' => 'present', 'contact_consent_at' => now(),
        ]);
        \App\Models\DoctorAvailability::create(['organization_id' => $organization->id, 'clinic_id' => $clinic->id, 'doctor_user_id' => $doctor->id, 'weekday' => 5, 'starts_at' => '18:00', 'ends_at' => '20:00']);
        $this->actingAs($doctor)->get(route('doctor.consultations.edit', [$organization->slug, $booking->id]))
            ->assertOk()->assertSee('min="2027-01-01"', false)->assertSee('max="2028-01-01"', false);
        $url = route('doctor.consultations.store', [$organization->slug, $booking->id]);
        $data = ['diagnosis' => 'Synthetic diagnosis', 'follow_up_time' => '18:00', 'follow_up_consent' => 'yes'];
        $this->post($url, $data + ['follow_up_date' => '2026-12-31'])->assertSessionHasErrors('follow_up_date');
        $this->assertDatabaseCount('consultations', 0);
        $this->post($url, $data + ['follow_up_date' => '2027-01-01'])->assertSessionHasNoErrors();
        $this->assertSame('2027-01-01', AppointmentRequest::where('parent_appointment_request_id', $booking->id)->firstOrFail()->preferred_date->toDateString());
    }

    public function test_booking_revalidates_schedule_closure_and_membership(): void
    {
        [$organization, $clinic, $staff, $doctor] = $this->setupTenant();
        $date = now()->addDays(2)->toDateString();
        $this->schedule($organization, $clinic, $doctor, $date);
        $url = route('appointments.store', [$organization->slug, $clinic->slug]);
        $payload = ['patient_name' => 'Synthetic Patient', 'patient_phone' => '1234567890', 'preferred_date' => $date, 'preferred_time' => '11:15', 'contact_consent' => 'yes', 'doctor_user_id' => $doctor->id];
        $this->post($url, $payload)->assertSessionHasErrors('preferred_time');
        $payload['preferred_time'] = '11:00';
        $closure = \App\Models\ClinicClosure::create(['organization_id' => $organization->id, 'clinic_id' => $clinic->id, 'closed_on' => $date]);
        $this->post($url, $payload)->assertSessionHasErrors('preferred_time');
        $closure->delete();
        $organization->users()->updateExistingPivot($doctor->id, ['is_active' => false]);
        $this->getJson(route('appointments.slots', [$organization->slug, $clinic->slug, 'date' => $date, 'doctor_user_id' => $doctor->id]))->assertJson(['slots' => []]);
        $this->post($url, $payload)->assertSessionHasErrors('preferred_time');
        $this->assertDatabaseCount('appointment_requests', 0);
    }

    public function test_clinic_booking_policy_preserves_existing_appointments_and_enforces_new_rules(): void
    {
        $this->travelTo(\Carbon\CarbonImmutable::parse('2030-01-02 18:31:00', 'UTC'));
        [$organization, $clinic, $staff, $doctor] = $this->setupTenant();
        $role = Role::create(['organization_id' => $organization->id, 'name' => 'Policy Admin', 'key' => 'policy-admin']);
        $role->permissions()->attach(Permission::firstOrCreate(['key' => 'clinics.manage'], ['description' => 'Manage clinics']));
        $admin = User::factory()->create();
        $organization->users()->attach($admin, ['role_id' => $role->id, 'clinic_id' => null, 'is_active' => true]);
        $clinic->update(['settings' => ['unrelated' => 'preserved']]);
        $historical = AppointmentRequest::create(['organization_id' => $organization->id, 'clinic_id' => $clinic->id, 'reference' => 'AR-HISTORY-POLICY', 'patient_name' => 'Synthetic', 'patient_phone' => '1234567890', 'preferred_date' => '2029-12-01', 'preferred_time' => '10:00', 'status' => 'completed', 'contact_consent_at' => now()]);
        $url = route('organization.clinics.booking-policy', [$organization->slug, $clinic->id]);
        $policy = ['booking_duration_minutes' => 45, 'booking_horizon_months' => 2, 'booking_timezone' => 'Asia/Kolkata'];
        $this->actingAs($staff)->put($url, $policy)->assertForbidden();
        $otherClinic = $organization->clinics()->create(['name' => 'Other Clinic', 'slug' => 'other-policy-clinic']);
        $organization->users()->updateExistingPivot($admin->id, ['clinic_id' => $otherClinic->id]);
        $this->actingAs($admin)->put($url, $policy)->assertNotFound();
        $organization->users()->updateExistingPivot($admin->id, ['clinic_id' => null]);
        $this->actingAs($admin)->put($url, array_merge($policy, ['booking_duration_minutes' => 0]))->assertSessionHasErrors('booking_duration_minutes');
        $this->put($url, array_merge($policy, ['booking_timezone' => 'Not/A_Timezone']))->assertSessionHasErrors('booking_timezone');
        $this->put($url, $policy)->assertSessionHasNoErrors();
        $this->assertSame(config('app.timezone'), $historical->fresh()->booking_timezone);
        $this->assertSame('preserved', $clinic->fresh()->settings['unrelated']);
        $this->assertDatabaseHas('security_audit_logs', ['action' => 'clinic.booking_policy_updated', 'subject_id' => (string) $clinic->id]);
        $this->get(route('appointments.create', [$organization->slug, $clinic->slug]))->assertSee('min="2030-01-03"', false)->assertSee('max="2030-03-03"', false);
        $date = '2030-01-05';
        $this->schedule($organization, $clinic, $doctor, $date);
        $payload = ['patient_name' => 'Synthetic', 'patient_phone' => '1234567890', 'preferred_date' => $date, 'preferred_time' => '09:00', 'contact_consent' => 'yes', 'doctor_user_id' => $doctor->id];
        $this->post(route('appointments.store', [$organization->slug, $clinic->slug]), array_merge($payload, ['preferred_date' => '2030-03-04']))->assertSessionHasErrors('preferred_date');
        $this->post(route('appointments.store', [$organization->slug, $clinic->slug]), $payload)->assertSessionHasNoErrors();
        $booking = AppointmentRequest::where('status', 'pending')->firstOrFail();
        $this->assertSame(45, (int) $booking->booking_duration_minutes);
        $this->assertSame('Asia/Kolkata', $booking->booking_timezone);
        $this->put($url, array_merge($policy, ['booking_timezone' => 'UTC']))->assertSessionHasErrors('booking_timezone');
        $this->put($url, array_merge($policy, ['booking_duration_minutes' => 30]))->assertSessionHasNoErrors();
        $times = $this->getJson(route('appointments.slots', [$organization->slug, $clinic->slug, 'date' => $date, 'doctor_user_id' => $doctor->id]))->assertOk()->json('slots');
        $this->assertNotContains('09:30', $times);
        $this->assertContains('10:00', $times);
        $this->actingAs($staff)->put(route('organization.appointments.update', [$organization->slug, $booking->id]), ['status' => 'confirmed', 'doctor_user_id' => $doctor->id])->assertSessionHasNoErrors();
        $this->assertSame('confirmed', $booking->fresh()->status);
    }

    public function test_booking_slots_exclude_ambiguous_and_nonexistent_dst_times(): void
    {
        $this->travelTo(\Carbon\CarbonImmutable::parse('2030-01-01 00:00:00', 'UTC'));
        [$organization, $clinic, , $doctor] = $this->setupTenant();
        $clinic->update(['settings' => ['booking_timezone' => 'America/New_York']]);
        DoctorAvailability::create(['organization_id' => $organization->id, 'clinic_id' => $clinic->id, 'doctor_user_id' => $doctor->id, 'weekday' => 0, 'starts_at' => '00:00', 'ends_at' => '04:00']);
        $slots = app(\App\Services\BookingSlots::class);
        $spring = $slots->available($organization, $clinic, '2030-03-10', $doctor->id);
        $this->assertNotContains('02:00', $spring);
        $this->assertNotContains('02:30', $spring);
        $this->assertContains('03:00', $spring);
        $autumn = $slots->available($organization, $clinic, '2030-11-03', $doctor->id);
        $this->assertNotContains('01:00', $autumn);
        $this->assertNotContains('01:30', $autumn);
        $this->assertContains('02:00', $autumn);
    }

    public function test_clinic_schedule_uses_the_organizations_doctor_role_and_rejects_other_staff(): void
    {
        $other = Organization::create(['name' => 'Other Group', 'slug' => 'other-group']);
        Role::create(['organization_id' => $other->id, 'name' => 'Doctor', 'key' => 'doctor']);
        [$organization, $clinic, $staff, $doctor] = $this->setupTenant();
        $role = Role::create(['organization_id' => $organization->id, 'name' => 'Super Admin', 'key' => 'super-admin']);
        $permission = Permission::firstOrCreate(['key' => 'clinics.manage'], ['description' => 'Manage clinics']);
        $role->permissions()->attach($permission->id);
        $admin = User::factory()->create();
        $organization->users()->attach($admin, ['role_id' => $role->id, 'clinic_id' => null, 'is_active' => true]);
        $this->actingAs($admin)->get(route('organization.clinics.index', $organization->slug))->assertOk()->assertSee($doctor->name);
        $url = route('organization.clinics.availability', $organization->slug);
        $data = ['clinic_id' => $clinic->id, 'doctor_user_id' => $staff->id, 'weekday' => 1, 'starts_at' => '09:00', 'ends_at' => '10:00'];
        $this->post($url, $data)->assertSessionHasErrors('doctor_user_id');
        $this->assertDatabaseCount('doctor_availability', 0);
        $data['doctor_user_id'] = $doctor->id;
        $this->post($url, $data)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('doctor_availability', ['organization_id' => $organization->id, 'clinic_id' => $clinic->id, 'doctor_user_id' => $doctor->id]);
    }

    public function test_today_slots_exclude_times_that_have_already_started(): void
    {
        $this->travelTo(\Carbon\CarbonImmutable::parse('2030-01-02 10:15:00'));
        [$organization, $clinic, , $doctor] = $this->setupTenant();
        $date = now()->toDateString();
        $this->schedule($organization, $clinic, $doctor, $date);
        $slots = $this->getJson(route('appointments.slots', [$organization->slug, $clinic->slug, 'date' => $date, 'doctor_user_id' => $doctor->id]))->assertOk()->json('slots');
        $this->assertNotContains('10:00', $slots);
        $this->assertContains('10:30', $slots);
        $this->post(route('appointments.store', [$organization->slug, $clinic->slug]), [
            'patient_name' => 'Synthetic', 'patient_phone' => '1234567890', 'preferred_date' => $date,
            'preferred_time' => '10:00', 'contact_consent' => 'yes', 'doctor_user_id' => $doctor->id,
        ])->assertSessionHasErrors('preferred_time');
    }

    public function test_confirmation_rechecks_closure_and_requires_a_full_scheduled_slot(): void
    {
        [$organization, $clinic, $staff, $doctor] = $this->setupTenant();
        $date = now()->addDays(2)->toDateString();
        $booking = AppointmentRequest::create(['organization_id' => $organization->id, 'clinic_id' => $clinic->id, 'reference' => 'AR-RECHECK', 'patient_name' => 'Synthetic', 'patient_phone' => '1234567890', 'preferred_date' => $date, 'preferred_time' => '11:00', 'status' => 'pending', 'contact_consent_at' => now()]);
        $url = route('organization.appointments.update', [$organization->slug, $booking->id]);
        $payload = ['status' => 'confirmed', 'doctor_user_id' => $doctor->id];
        $this->actingAs($staff)->put($url, $payload)->assertSessionHasErrors('doctor_user_id');
        $this->schedule($organization, $clinic, $doctor, $date);
        $schedule = DoctorAvailability::firstOrFail();
        $schedule->update(['ends_at' => '11:15']);
        $this->put($url, $payload)->assertSessionHasErrors('doctor_user_id');
        $schedule->update(['ends_at' => '17:00']);
        $closure = \App\Models\ClinicClosure::create(['organization_id' => $organization->id, 'clinic_id' => $clinic->id, 'closed_on' => $date]);
        $this->put($url, $payload)->assertSessionHasErrors('doctor_user_id');
        $this->assertSame('pending', $booking->fresh()->status);
        $closure->delete();
        $this->put($url, $payload)->assertSessionHasNoErrors();
        $this->assertSame('confirmed', $booking->fresh()->status);
    }

    public function test_checkin_notification_failure_rolls_back_and_retry_creates_one_notification(): void
    {
        [$organization, $clinic, $staff, $doctor] = $this->setupTenant();
        $booking = AppointmentRequest::create(['organization_id' => $organization->id, 'clinic_id' => $clinic->id, 'doctor_user_id' => $doctor->id, 'reference' => 'AR-RETRY', 'patient_name' => 'Synthetic', 'patient_phone' => '1234567890', 'preferred_date' => now()->toDateString(), 'preferred_time' => '10:00', 'status' => 'confirmed', 'contact_consent_at' => now()]);
        $url = route('frontdesk.appointments.checkin', [$organization->slug, $booking->id]);
        Event::listen(NotificationSending::class, function () {
            throw new QueryException('sqlite', 'synthetic notification failure', [], new \PDOException('synthetic failure'));
        });
        $this->actingAs($staff)->post($url)->assertSessionHasErrors('check_in');
        $this->assertSame('confirmed', $booking->fresh()->status);
        $this->assertDatabaseCount('notifications', 0);
        $this->assertDatabaseMissing('security_audit_logs', ['action' => 'appointment.patient_checked_in', 'subject_id' => (string) $booking->id]);
        Event::forget(NotificationSending::class);
        $this->post($url)->assertSessionHasNoErrors();
        $this->assertSame('present', $booking->fresh()->status);
        $this->assertDatabaseCount('notifications', 1);
        $this->assertDatabaseHas('security_audit_logs', ['action' => 'appointment.patient_checked_in', 'subject_id' => (string) $booking->id]);
        $this->post($url)->assertConflict();
        $this->assertDatabaseCount('notifications', 1);
    }

    public function test_checkin_rejects_future_dates_and_accepts_overdue_in_clinic_timezone(): void
    {
        $this->travelTo(\Carbon\CarbonImmutable::parse('2030-01-02 18:31:00', 'UTC'));
        [$organization, $clinic, $staff, $doctor] = $this->setupTenant();
        $clinic->update(['settings' => ['booking_timezone' => 'Asia/Kolkata']]);
        Notification::fake();
        $booking = AppointmentRequest::create(['organization_id' => $organization->id, 'clinic_id' => $clinic->id, 'doctor_user_id' => $doctor->id, 'reference' => 'AR-ARRIVAL-POLICY', 'patient_name' => 'Synthetic', 'patient_phone' => '1234567890', 'preferred_date' => '2030-01-04', 'preferred_time' => '10:00', 'status' => 'confirmed', 'contact_consent_at' => now()]);
        $url = route('frontdesk.appointments.checkin', [$organization->slug, $booking->id]);
        $this->actingAs($staff)->post($url)->assertSessionHasErrors('check_in');
        $this->assertSame('confirmed', $booking->fresh()->status);
        Notification::assertNothingSent();
        $booking->update(['preferred_date' => '2030-01-02']);
        $this->post($url)->assertSessionHasNoErrors();
        $this->assertSame('present', $booking->fresh()->status);
        Notification::assertSentTo($doctor, PatientCheckedIn::class);
    }

    public function test_staff_can_cancel_confirmed_or_mark_no_show_only_after_start(): void
    {
        $this->travelTo(\Carbon\CarbonImmutable::parse('2030-01-02 10:00:00', 'UTC'));
        [$organization, $clinic, $staff, $doctor] = $this->setupTenant();
        $booking = AppointmentRequest::create(['organization_id' => $organization->id, 'clinic_id' => $clinic->id, 'doctor_user_id' => $doctor->id, 'reference' => 'AR-NOSHOW-POLICY', 'patient_name' => 'Synthetic', 'patient_phone' => '1234567890', 'preferred_date' => '2030-01-02', 'preferred_time' => '10:00', 'status' => 'confirmed', 'confirmed_at' => now(), 'contact_consent_at' => now()]);
        $url = route('organization.appointments.update', [$organization->slug, $booking->id]);
        $this->actingAs($staff)->put($url, ['status' => 'no_show'])->assertSessionHasErrors('status');
        $this->assertSame('confirmed', $booking->fresh()->status);
        $this->travel(1)->seconds();
        $this->put($url, ['status' => 'no_show'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('appointment_requests', ['id' => $booking->id, 'status' => 'no_show', 'doctor_user_id' => $doctor->id]);
        $this->assertDatabaseHas('security_audit_logs', ['action' => 'appointment_request.no_show', 'subject_id' => (string) $booking->id]);
        $this->put($url, ['status' => 'cancelled'])->assertConflict();
        $second = AppointmentRequest::create(['organization_id' => $organization->id, 'clinic_id' => $clinic->id, 'doctor_user_id' => $doctor->id, 'reference' => 'AR-CANCEL-POLICY', 'patient_name' => 'Synthetic', 'patient_phone' => '1234567890', 'preferred_date' => '2030-01-03', 'preferred_time' => '10:00', 'status' => 'confirmed', 'confirmed_at' => now(), 'contact_consent_at' => now()]);
        $this->put(route('organization.appointments.update', [$organization->slug, $second->id]), ['status' => 'cancelled'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('appointment_requests', ['id' => $second->id, 'status' => 'cancelled', 'doctor_user_id' => $doctor->id]);
        $this->assertNotNull($second->fresh()->confirmed_at);
    }

    private function schedule(Organization $organization, $clinic, User $doctor, string $date): void
    {
        DoctorAvailability::create(['organization_id' => $organization->id, 'clinic_id' => $clinic->id, 'doctor_user_id' => $doctor->id, 'weekday' => \Carbon\CarbonImmutable::parse($date)->dayOfWeek, 'starts_at' => '09:00', 'ends_at' => '17:00']);
    }

    private function setupTenant(): array
    {
        $organization = Organization::create(['name' => 'Synthetic Group', 'slug' => 'synthetic-group']);
        $clinic = $organization->clinics()->create(['name' => 'Synthetic Clinic', 'slug' => 'synthetic-clinic']);
        $role = Role::create(['organization_id' => $organization->id, 'name' => 'Front Desk', 'key' => 'front-desk']);
        $permissionIds = collect(['appointments.view', 'appointments.checkin', 'patients.view', 'patients.manage'])->map(fn ($key) => Permission::firstOrCreate(['key' => $key], ['description' => 'Appointment desk permission'])->id);
        $role->permissions()->attach($permissionIds->all());
        $user = User::factory()->create();
        $organization->users()->attach($user, ['role_id' => $role->id, 'clinic_id' => $clinic->id, 'is_active' => true]);
        $doctorRole = Role::create(['organization_id' => $organization->id, 'name' => 'Doctor', 'key' => 'doctor']);
        $consultPermission = Permission::firstOrCreate(['key' => 'consultations.manage'], ['description' => 'Manage consultations']);
        $doctorRole->permissions()->attach($consultPermission->id);
        $doctor = User::factory()->create();
        $organization->users()->attach($doctor, ['role_id' => $doctorRole->id, 'clinic_id' => $clinic->id, 'is_active' => true]);
        return [$organization, $clinic, $user, $doctor];
    }
}
