<?php

namespace Tests\Feature;

use App\Models\AppointmentRequest;
use App\Models\Consultation;
use App\Models\Organization;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Models\DoctorAvailability;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
        [$organization, $clinic] = $this->setupTenant();
        $payload = [
            'patient_name' => 'First Patient', 'patient_phone' => '1234567890',
            'preferred_date' => now()->addDays(2)->toDateString(), 'preferred_time' => '11:00',
            'contact_consent' => 'yes',
        ];
        $this->post(route('appointments.store', [$organization->slug, $clinic->slug]), $payload)->assertRedirect();
        $this->post(route('appointments.store', [$organization->slug, $clinic->slug]), array_merge($payload, ['patient_name' => 'Second Patient']))
            ->assertSessionHasErrors('preferred_time');
        $this->assertDatabaseCount('appointment_requests', 1);
    }

    public function test_doctor_cannot_be_assigned_to_two_confirmed_visits_at_same_time(): void
    {
        [$organization, $clinic, $staff, $doctor] = $this->setupTenant();
        $base = ['patient_name' => 'Patient', 'patient_phone' => '1234567890', 'preferred_date' => now()->addDays(3)->toDateString(), 'preferred_time' => '12:00', 'contact_consent' => 'yes'];
        $this->post(route('appointments.store', [$organization->slug, $clinic->slug]), $base);
        $first = AppointmentRequest::firstOrFail();
        $this->actingAs($staff)->put(route('organization.appointments.update', [$organization->slug, $first->id]), ['status' => 'confirmed', 'doctor_user_id' => $doctor->id]);
        $second = AppointmentRequest::create(['organization_id' => $organization->id, 'clinic_id' => $clinic->id, 'reference' => 'AR-SECOND', 'patient_name' => 'Second', 'patient_phone' => '1234567890', 'preferred_date' => $base['preferred_date'], 'preferred_time' => $base['preferred_time'], 'status' => 'pending', 'contact_consent_at' => now()]);
        $this->actingAs($staff)->put(route('organization.appointments.update', [$organization->slug, $second->id]), ['status' => 'confirmed', 'doctor_user_id' => $doctor->id])->assertStatus(422);
        $this->assertSame('pending', $second->fresh()->status);
    }

    public function test_doctor_schedule_blocks_confirmation_outside_availability(): void
    {
        [$organization, $clinic, $staff, $doctor] = $this->setupTenant();
        $date = now()->next('Monday')->toDateString();
        DoctorAvailability::create(['organization_id' => $organization->id, 'clinic_id' => $clinic->id, 'doctor_user_id' => $doctor->id, 'weekday' => 1, 'starts_at' => '09:00', 'ends_at' => '17:00']);
        $booking = AppointmentRequest::create(['organization_id' => $organization->id, 'clinic_id' => $clinic->id, 'reference' => 'AR-SCHEDULE', 'patient_name' => 'Scheduled Patient', 'patient_phone' => '1234567890', 'preferred_date' => $date, 'preferred_time' => '18:00', 'status' => 'pending', 'contact_consent_at' => now()]);
        $this->actingAs($staff)->put(route('organization.appointments.update', [$organization->slug, $booking->id]), ['status' => 'confirmed', 'doctor_user_id' => $doctor->id])->assertStatus(422);
        $this->assertSame('pending', $booking->fresh()->status);
    }

    public function test_slot_endpoint_returns_only_open_schedule_slots(): void
    {
        [$organization, $clinic, $staff, $doctor] = $this->setupTenant();
        $date = now()->next('Monday')->toDateString();
        DoctorAvailability::create(['organization_id'=>$organization->id,'clinic_id'=>$clinic->id,'doctor_user_id'=>$doctor->id,'weekday'=>1,'starts_at'=>'09:00','ends_at'=>'10:30']);
        AppointmentRequest::create(['organization_id'=>$organization->id,'clinic_id'=>$clinic->id,'reference'=>'AR-HELD','patient_name'=>'Held','patient_phone'=>'1234567890','preferred_date'=>$date,'preferred_time'=>'09:30','status'=>'pending','contact_consent_at'=>now()]);
        $response = $this->getJson(route('appointments.slots', [$organization->slug, $clinic->slug, 'date'=>$date]))->assertOk();
        $this->assertSame(['09:00','10:00'], $response->json('slots'));
        \App\Models\ClinicClosure::create(['organization_id'=>$organization->id,'clinic_id'=>$clinic->id,'closed_on'=>$date,'reason'=>'Holiday']);
        $this->getJson(route('appointments.slots', [$organization->slug, $clinic->slug, 'date'=>$date]))->assertJson(['slots'=>[]]);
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
        $this->post($url, [
            'patient_name' => 'Synthetic Patient', 'patient_phone' => '+919999999999',
            'patient_email' => 'patient@example.test', 'service_key' => 'preventive-dentistry',
            'preferred_date' => now()->addDays(2)->toDateString(), 'preferred_time' => '11:00', 'contact_consent' => 'yes',
        ])->assertRedirect();
        $booking = AppointmentRequest::firstOrFail();
        $this->assertSame('pending', $booking->status);
        $this->assertNotNull($booking->contact_consent_at);
        $this->get(route('appointments.requested', [$organization->slug, $clinic->slug, $booking->reference]))->assertOk()->assertSee('not confirmed yet');

        $this->actingAs($staff)->put(route('organization.appointments.update', [$organization->slug, $booking->id]), ['status' => 'confirmed', 'doctor_user_id' => $doctor->id])->assertRedirect();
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
            'preferred_time' => '10:00', 'status' => 'confirmed', 'contact_consent_at' => now(),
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
        ])->assertUnprocessable();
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
        $this->post(route('doctor.consultations.store', [$organization->slug, $booking->id]), [
            'diagnosis' => 'Synthetic diagnosis', 'follow_up_date' => $followUpDate, 'follow_up_time' => '10:30',
        ])->assertSessionHasErrors('follow_up_consent');
        $this->assertDatabaseCount('consultations', 0);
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
        ])->assertRedirect();
        $this->assertDatabaseCount('appointment_requests', 2);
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
