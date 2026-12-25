<?php

namespace Tests\Feature;

use App\Models\AppointmentRequest;
use App\Models\Consultation;
use App\Models\Organization;
use App\Models\Patient;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PatientDirectoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_confirming_appointment_creates_a_patient_profile_and_links_the_visit(): void
    {
        [$organization, $clinic, $staff, $doctor] = $this->tenant();
        $appointment = $this->appointment($organization, $clinic);

        $this->actingAs($staff)->put(route('organization.appointments.update', [$organization->slug, $appointment->id]), [
            'status' => 'confirmed', 'doctor_user_id' => $doctor->id,
        ])->assertRedirect();

        $appointment->refresh();
        $this->assertNotNull($appointment->patient_id);
        $this->assertDatabaseHas('patients', [
            'id' => $appointment->patient_id, 'organization_id' => $organization->id,
            'clinic_id' => $clinic->id, 'full_name' => 'Synthetic Patient', 'phone' => '+919999999999',
        ]);
        $this->assertDatabaseHas('security_audit_logs', ['action' => 'patient.created_from_appointment', 'subject_id' => (string) $appointment->patient_id]);
    }

    public function test_front_desk_can_link_an_existing_same_clinic_profile_without_creating_a_duplicate(): void
    {
        [$organization, $clinic, $staff, $doctor] = $this->tenant();
        $profile = $this->profile($organization, $clinic, ['full_name' => 'Returning Patient']);
        $appointment = $this->appointment($organization, $clinic);

        $this->actingAs($staff)->put(route('organization.appointments.update', [$organization->slug, $appointment->id]), [
            'status' => 'confirmed', 'doctor_user_id' => $doctor->id, 'patient_number' => $profile->patient_number,
        ])->assertRedirect();

        $this->assertSame($profile->id, $appointment->fresh()->patient_id);
        $this->assertDatabaseCount('patients', 1);
    }

    public function test_cross_organization_patient_cannot_be_linked_to_an_appointment(): void
    {
        [$organization, $clinic, $staff, $doctor] = $this->tenant();
        $otherOrganization = Organization::create(['name' => 'Other Group', 'slug' => 'other-group']);
        $otherClinic = $otherOrganization->clinics()->create(['name' => 'Other Clinic', 'slug' => 'other-clinic']);
        $foreignPatient = $this->profile($otherOrganization, $otherClinic);
        $appointment = $this->appointment($organization, $clinic);

        $this->actingAs($staff)->put(route('organization.appointments.update', [$organization->slug, $appointment->id]), [
            'status' => 'confirmed', 'doctor_user_id' => $doctor->id, 'patient_number' => $foreignPatient->patient_number,
        ])->assertNotFound();

        $this->assertSame('pending', $appointment->fresh()->status);
        $this->assertNull($appointment->fresh()->patient_id);

        $otherClinic = $organization->clinics()->create(['name' => 'Second Clinic', 'slug' => 'second-clinic']);
        $wrongClinicPatient = $this->profile($organization, $otherClinic, ['patient_number' => 'PT-WRONGCLINIC']);
        $this->put(route('organization.appointments.update', [$organization->slug, $appointment->id]), [
            'status' => 'confirmed', 'doctor_user_id' => $doctor->id, 'patient_number' => $wrongClinicPatient->patient_number,
        ])->assertNotFound();
        $this->assertSame('pending', $appointment->fresh()->status);
    }

    public function test_patient_directory_is_permission_and_clinic_scoped(): void
    {
        [$organization, $clinic, $staff] = $this->tenant();
        $otherClinic = $organization->clinics()->create(['name' => 'Second Clinic', 'slug' => 'second-clinic']);
        $visible = $this->profile($organization, $clinic, ['full_name' => 'Visible Patient']);
        $hidden = $this->profile($organization, $otherClinic, ['full_name' => 'Hidden Patient']);

        $this->actingAs($staff)->get(route('organization.patients.index', $organization->slug))->assertOk()->assertSee('Visible Patient')->assertDontSee('Hidden Patient');
        $this->get(route('organization.patients.show', [$organization->slug, $hidden->id]))->assertNotFound();
        $this->get(route('organization.patients.show', [$organization->slug, $visible->id]))->assertOk()->assertSee($visible->patient_number);

        $role = Role::create(['organization_id' => $organization->id, 'name' => 'Limited Desk', 'key' => 'limited-desk']);
        $appointmentsView = Permission::where('key', 'appointments.view')->firstOrFail();
        $role->permissions()->attach($appointmentsView->id);
        $limitedUser = User::factory()->create();
        $organization->users()->attach($limitedUser, ['role_id' => $role->id, 'clinic_id' => $clinic->id, 'is_active' => true]);
        $this->actingAs($limitedUser)->get(route('organization.patients.index', $organization->slug))->assertForbidden();
    }

    public function test_staff_can_create_and_update_a_patient_profile_with_audit_records(): void
    {
        [$organization, $clinic, $staff] = $this->tenant();
        $response = $this->actingAs($staff)->post(route('organization.patients.store', $organization->slug), [
            'clinic_id' => $clinic->id, 'full_name' => 'Directory Patient',
            'phone' => '9998887777', 'email' => 'directory@example.test',
        ])->assertRedirect();
        $patient = Patient::firstOrFail();
        $this->assertSame(route('organization.patients.show', [$organization->slug, $patient->id]), $response->headers->get('Location'));
        $this->assertDatabaseHas('security_audit_logs', ['action' => 'patient.created', 'subject_id' => (string) $patient->id]);

        $this->put(route('organization.patients.update', [$organization->slug, $patient->id]), [
            'full_name' => 'Updated Directory Patient', 'phone' => '9998887776', 'email' => 'updated@example.test',
        ])->assertRedirect();
        $this->assertDatabaseHas('patients', ['id' => $patient->id, 'full_name' => 'Updated Directory Patient', 'phone' => '9998887776']);
        $this->assertDatabaseHas('security_audit_logs', ['action' => 'patient.profile_updated', 'subject_id' => (string) $patient->id]);
    }

    public function test_doctor_history_contains_only_prior_visits_assigned_to_that_doctor(): void
    {
        [$organization, $clinic, , $doctor] = $this->tenant();
        $patient = $this->profile($organization, $clinic);
        $prior = $this->appointment($organization, $clinic, [
            'patient_id' => $patient->id, 'doctor_user_id' => $doctor->id,
            'reference' => 'AR-PRIOR0000001', 'status' => 'completed',
        ]);
        Consultation::create([
            'organization_id' => $organization->id, 'clinic_id' => $clinic->id,
            'appointment_request_id' => $prior->id, 'doctor_user_id' => $doctor->id,
            'diagnosis' => 'Prior synthetic diagnosis', 'recommendations' => 'Prior synthetic care',
            'status' => 'completed', 'completed_at' => now()->subMonth(),
        ]);
        $otherDoctor = User::factory()->create();
        $doctorRole = Role::where('organization_id', $organization->id)->where('key', 'doctor')->firstOrFail();
        $organization->users()->attach($otherDoctor, ['role_id' => $doctorRole->id, 'clinic_id' => $clinic->id, 'is_active' => true]);
        $otherVisit = $this->appointment($organization, $clinic, [
            'patient_id' => $patient->id, 'doctor_user_id' => $otherDoctor->id,
            'reference' => 'AR-OTHERDOC0001', 'status' => 'completed',
        ]);
        Consultation::create([
            'organization_id' => $organization->id, 'clinic_id' => $clinic->id,
            'appointment_request_id' => $otherVisit->id, 'doctor_user_id' => $otherDoctor->id,
            'diagnosis' => 'Other doctor private diagnosis', 'status' => 'completed', 'completed_at' => now()->subWeeks(2),
        ]);
        $current = $this->appointment($organization, $clinic, [
            'patient_id' => $patient->id, 'doctor_user_id' => $doctor->id,
            'reference' => 'AR-CURRENT00001', 'status' => 'present',
        ]);

        $this->actingAs($doctor)->get(route('doctor.consultations.edit', [$organization->slug, $current->id]))
            ->assertOk()->assertSee('Prior synthetic diagnosis')->assertDontSee('Other doctor private diagnosis');
    }

    public function test_counter_receipts_are_exact_scoped_and_idempotent(): void
    {
        [$org, $clinic, $staff, $doctor] = $this->tenant();
        $patient = $this->profile($org, $clinic);
        $visit = $this->appointment($org, $clinic, ['patient_id' => $patient->id, 'status' => 'completed']);
        $url = route('payments.store', [$org->slug, $visit->id]);
        $payload = ['amount' => '125.05', 'received' => '1'];
        $this->actingAs($staff)->post($url, $payload)->assertForbidden();
        $role = Role::where('key', 'front-desk')->firstOrFail();
        $role->permissions()->attach(Permission::whereIn('key', ['payments.view','payments.collect'])->pluck('id'));
        $this->get(route('payments.index',$org->slug))->assertOk()->assertSee($visit->reference);
        $this->post($url, ['amount' => '1.001','received' => '1'])->assertSessionHasErrors('amount');
        $this->post($url, ['amount' => '1'])->assertSessionHasErrors('received');
        $this->post($url, $payload)->assertRedirect();
        $payment = \Illuminate\Support\Facades\DB::table('visit_payments')->first();
        $this->assertSame(12505, $payment->amount_paise);
        $receipt = route('payments.receipt', [$org->slug, $payment->receipt]);
        $this->post($url, $payload)->assertRedirect($receipt);
        $this->post($url, ['amount' => '10','received' => '1'])->assertConflict();
        $this->assertDatabaseCount('visit_payments', 1);
        $this->assertDatabaseHas('security_audit_logs', ['action' => 'payment.cash_received']);
        $this->get($receipt)->assertOk()->assertSee('125.05');
        $this->get(route('payments.index',$org->slug))->assertOk()->assertSee('125.05')->assertDontSee($visit->reference);
        $this->assertDatabaseHas('loyalty_accounts',['organization_id'=>$org->id,'patient_id'=>$patient->id,'points'=>125]);
        $other = $org->clinics()->create(['name' => 'Other', 'slug' => 'other']);
        $org->users()->updateExistingPivot($staff->id, ['clinic_id' => $other->id]);
        $this->get($receipt)->assertNotFound();
        $this->post($url, $payload)->assertNotFound();
        $this->get(route('payments.index',$org->slug))->assertDontSee('125.05');
    }

    public function test_portal_billing_requires_explicit_link_and_enforces_issued_amount(): void
    {
        [$org, $clinic, $staff] = $this->tenant();
        $profile = $this->profile($org, $clinic);
        $visit = $this->appointment($org, $clinic, ['patient_id' => $profile->id, 'status' => 'completed']);
        $role = Role::create(['organization_id' => $org->id,'key' => 'patient','name' => 'Patient']);
        $owner = User::factory()->create();
        $other = User::factory()->create();
        foreach ([$owner, $other] as $user) {
            $org->users()->attach($user, ['role_id' => $role->id,'clinic_id' => $clinic->id,'is_active' => true]);
        }
        Role::where('key','front-desk')->firstOrFail()->permissions()->attach(Permission::whereIn('key',['payments.view','payments.collect'])->pluck('id'));
        $portal = route('organization.patients.portal', [$org->slug,$profile->id]);
        $charge = route('payments.charge', [$org->slug,$visit->id]);
        $cash = route('payments.store', [$org->slug,$visit->id]);
        $this->actingAs($staff)->post($charge, ['amount' => '403.07'])->assertSessionHasNoErrors();
        $this->assertSame(40307, $visit->fresh()->charge_paise);
        $this->post($cash, ['amount' => '400','received' => 1])->assertSessionHasErrors('amount');
        $this->assertDatabaseCount('visit_payments',0);
        $this->actingAs($owner)->get('/patient')->assertOk()->assertDontSee('403.07');
        $this->get(route('organization.dashboard', $org->slug))->assertOk()->assertDontSee($visit->patient_name);
        $this->put($portal, [])->assertForbidden();
        $this->actingAs($staff)->put($portal, ['operation' => 'link','verified' => 1,'account_email' => $staff->email])->assertSessionHasErrors('account_email');
        $this->put($portal, ['operation' => 'link','verified' => 1,'account_email' => $owner->email])->assertSessionHasNoErrors();
        $this->actingAs($other)->get('/patient')->assertOk()->assertDontSee('403.07');
        $this->actingAs($owner)->get('/patient')->assertOk()->assertSee('403.07')->assertSee('Due at the clinic');
        $this->actingAs($staff)->post($cash, ['amount' => '403.07','received' => 1])->assertRedirect();
        $this->actingAs($owner)->get('/patient')->assertOk()->assertSee('Paid in cash');
        $this->actingAs($staff)->put($portal, ['operation' => 'revoke','verified' => 1])->assertSessionHasNoErrors();
        $this->actingAs($owner)->get('/patient')->assertOk()->assertDontSee('403.07');
        $this->assertDatabaseHas('security_audit_logs',['action' => 'patient.portal_revoked']);
    }

    public function test_sandbox_checkout_is_scoped_signed_and_never_clears_real_balances(): void
    {
        [$org, $clinic, $staff] = $this->tenant();
        $profile = $this->profile($org, $clinic);
        $visit = $this->appointment($org,$clinic,['patient_id'=>$profile->id,'status'=>'completed']);
        $visit->forceFill(['charge_paise'=>80001])->save();
        $role = Role::create(['organization_id'=>$org->id,'key'=>'patient','name'=>'Patient']);
        $owner = User::factory()->create();
        $org->users()->attach($owner,['role_id'=>$role->id,'clinic_id'=>$clinic->id,'is_active'=>true]);
        config(["razorpay.clinics.$clinic->id"=>['key'=>'rzp_test_example','secret'=>'example','account'=>'acc_example','webhook'=>'synthetic']]);
        \Illuminate\Support\Facades\Http::preventStrayRequests();
        \Illuminate\Support\Facades\Http::fake(['https://api.razorpay.com/v1/payment_links'=>fn ($request) =>
            \Illuminate\Support\Facades\Http::response([
                'id'=>'plink_example','status'=>'created','currency'=>'INR','amount'=>80001,
                'reference_id'=>$request['reference_id'],'short_url'=>'https://rzp.io/i/example',
            ])]);
        $url = route('patient.checkout',$visit->id);
        $this->actingAs($owner)->post($url)->assertNotFound();
        $profile->forceFill(['portal_user_id'=>$owner->id])->save();
        $this->post($url,['amount'=>1])->assertRedirect('https://rzp.io/i/example');
        $this->post($url)->assertRedirect('https://rzp.io/i/example');
        \Illuminate\Support\Facades\Http::assertSentCount(1);
        $link = \Illuminate\Support\Facades\DB::table('gateway_links')->first();
        $this->assertSame(80001,$link->amount_paise);
        $cashierRole = Role::where('key', 'front-desk')->firstOrFail();
        $cashierRole->permissions()->attach(Permission::whereIn('key', ['payments.view', 'payments.collect'])->pluck('id'));
        $this->actingAs($staff)->post(route('payments.store', [$org->slug, $visit->id]), [
            'amount' => '800.01', 'received' => 1,
        ])->assertConflict();
        $this->assertDatabaseCount('visit_payments', 0);
        $hook = route('gateway.webhook',$clinic->id);
        $payload = ['account_id'=>'acc_example','event'=>'payment_link.paid','payload'=>[
            'payment_link'=>['entity'=>['id'=>'plink_example','reference_id'=>$link->reference,'currency'=>'INR','amount'=>80001,'status'=>'paid']],
            'payment'=>['entity'=>['id'=>'pay_example','currency'=>'INR','amount'=>80001,'status'=>'captured']],
        ]];
        $this->postJson($hook,$payload)->assertForbidden();
        $headers = ['X-Razorpay-Signature'=>hash_hmac('sha256',json_encode($payload),'synthetic')];
        $this->postJson($hook,$payload,$headers)->assertNoContent();
        $this->postJson($hook,$payload,$headers)->assertNoContent();
        $this->assertDatabaseHas('gateway_links',['payment_id'=>'pay_example','status'=>'paid']);
        $this->assertDatabaseCount('visit_payments',1);
        $this->actingAs($staff)->post(route('payments.store', [$org->slug, $visit->id]), [
            'amount' => '800.01', 'received' => 1,
        ])->assertConflict();
        $this->assertDatabaseCount('visit_payments', 1);
        $this->actingAs($owner)->get('/patient')->assertDontSee('Due at the clinic');
    }

    public function test_gateway_confirmed_expiry_releases_cash_collection(): void
    {
        [$org, $clinic, $staff] = $this->tenant();
        $profile = $this->profile($org, $clinic);
        $visit = $this->appointment($org, $clinic, ['patient_id' => $profile->id, 'status' => 'completed']);
        $visit->forceFill(['charge_paise' => 5000])->save();
        Role::where('key', 'front-desk')->firstOrFail()->permissions()->attach(
            Permission::whereIn('key', ['payments.view', 'payments.collect'])->pluck('id')
        );
        config(["razorpay.clinics.$clinic->id" => [
            'key' => 'rzp_test_example', 'secret' => 'example', 'account' => 'acc_example', 'webhook' => 'synthetic',
        ]]);
        \Illuminate\Support\Facades\DB::table('gateway_links')->insert([
            'organization_id' => $org->id, 'clinic_id' => $clinic->id, 'patient_id' => $profile->id,
            'appointment_request_id' => $visit->id, 'initiator_id' => $staff->id,
            'amount_paise' => 5000, 'account' => 'acc_example', 'reference' => (string) \Illuminate\Support\Str::uuid(),
            'link_id' => 'plink_expired', 'url' => encrypt('https://rzp.io/i/example'), 'status' => 'open',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $link = \Illuminate\Support\Facades\DB::table('gateway_links')->first();
        \Illuminate\Support\Facades\Http::preventStrayRequests();
        \Illuminate\Support\Facades\Http::fake(['https://api.razorpay.com/v1/payment_links/plink_expired' =>
            \Illuminate\Support\Facades\Http::response([
                'id' => $link->link_id, 'reference_id' => $link->reference, 'amount' => 5000,
                'amount_paid' => 0, 'currency' => 'INR', 'status' => 'expired',
            ])]);
        $route = route('payments.reconcile', [$org->slug, $visit->id]);
        $this->post($route)->assertRedirect(route('login'));
        $this->actingAs($staff)->get(route('payments.index', $org->slug))->assertSee('Open online checkouts');
        $this->post($route)->assertRedirect();
        $this->assertDatabaseHas('gateway_links', ['id' => $link->id, 'status' => 'expired']);
        $this->assertDatabaseHas('security_audit_logs', ['action' => 'gateway.reconciled_expired']);
        $this->post(route('payments.store', [$org->slug, $visit->id]), [
            'amount' => '50.00', 'received' => 1,
        ])->assertRedirect();
        $this->assertDatabaseCount('visit_payments', 1);
    }

    public function test_accountant_export_requires_permission_and_scopes_clinic_receipts(): void
    {
        [$org, $clinic, $staff] = $this->tenant();
        $patient = $this->profile($org, $clinic);
        $visit = $this->appointment($org, $clinic, ['patient_id' => $patient->id, 'status' => 'completed']);
        Role::where('key', 'front-desk')->firstOrFail()->permissions()->attach(
            Permission::whereIn('key', ['payments.view', 'payments.collect'])->pluck('id')
        );
        $this->actingAs($staff)->post(route('payments.store', [$org->slug, $visit->id]), [
            'amount' => '125.05', 'received' => 1,
        ])->assertRedirect();
        $role = Role::create(['organization_id' => $org->id, 'key' => 'chartered-accountant', 'name' => 'Accountant']);
        $accountant = User::factory()->create();
        $org->users()->attach($accountant, ['role_id' => $role->id, 'clinic_id' => $clinic->id, 'is_active' => true]);
        $url = route('payments.export', [$org->slug, 'from' => today()->toDateString(), 'to' => today()->toDateString()]);
        $this->actingAs($accountant)->get($url)->assertForbidden();
        $role->permissions()->attach(Permission::where('key', 'payments.export')->firstOrFail()->id);
        $response = $this->get($url)->assertOk()->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString('125.05', $response->streamedContent());
        $this->assertDatabaseHas('security_audit_logs', ['action' => 'payment.exported']);
        $otherClinic = $org->clinics()->create(['name' => 'Other clinic', 'slug' => 'other-clinic']);
        $other = $this->profile($org, $otherClinic, ['patient_number' => 'PT-OTHER001']);
        $otherVisit = $this->appointment($org, $otherClinic, ['patient_id' => $other->id, 'status' => 'completed']);
        $org->users()->updateExistingPivot($staff->id, ['clinic_id' => null]);
        $this->actingAs($staff)->post(route('payments.store', [$org->slug, $otherVisit->id]), [
            'amount' => '75.00', 'received' => 1,
        ])->assertRedirect();
        $this->actingAs($accountant);
        $scoped = $this->get($url)->assertOk()->streamedContent();
        $this->assertStringContainsString('125.05', $scoped);
        $this->assertStringNotContainsString('75.00', $scoped);
    }

    private function tenant(): array
    {
        $organization = Organization::create(['name' => 'Synthetic Group', 'slug' => 'synthetic-group']);
        $clinic = $organization->clinics()->create(['name' => 'Synthetic Clinic', 'slug' => 'synthetic-clinic']);
        $permissions = collect(['appointments.view', 'appointments.checkin', 'patients.view', 'patients.manage'])->map(fn ($key) => Permission::firstOrCreate(['key' => $key], ['description' => 'Synthetic permission']));
        $frontDeskRole = Role::create(['organization_id' => $organization->id, 'name' => 'Front Desk', 'key' => 'front-desk']);
        $frontDeskRole->permissions()->attach($permissions->pluck('id')->all());
        $staff = User::factory()->create();
        $organization->users()->attach($staff, ['role_id' => $frontDeskRole->id, 'clinic_id' => $clinic->id, 'is_active' => true]);
        $doctorRole = Role::create(['organization_id' => $organization->id, 'name' => 'Doctor', 'key' => 'doctor']);
        $consultPermission = Permission::where('key', 'consultations.manage')->firstOrFail();
        $doctorRole->permissions()->attach($consultPermission->id);
        $doctor = User::factory()->create();
        $organization->users()->attach($doctor, ['role_id' => $doctorRole->id, 'clinic_id' => $clinic->id, 'is_active' => true]);
        return [$organization, $clinic, $staff, $doctor];
    }

    private function profile(Organization $organization, $clinic, array $overrides = []): Patient
    {
        static $number = 0;
        $number++;
        return Patient::create(array_merge([
            'organization_id' => $organization->id, 'clinic_id' => $clinic->id,
            'patient_number' => sprintf('PT-SYNTH%04d', $number), 'full_name' => 'Synthetic Patient',
            'phone' => '9999999999', 'email' => 'patient@example.test', 'status' => 'active',
        ], $overrides));
    }

    private function appointment(Organization $organization, $clinic, array $overrides = []): AppointmentRequest
    {
        static $number = 0;
        $number++;
        return AppointmentRequest::create(array_merge([
            'organization_id' => $organization->id, 'clinic_id' => $clinic->id,
            'reference' => sprintf('AR-SYNTH%08d', $number), 'patient_name' => 'Synthetic Patient',
            'patient_phone' => '+919999999999', 'patient_email' => 'patient@example.test',
            'preferred_date' => today(), 'preferred_time' => '10:30', 'status' => 'pending', 'contact_consent_at' => now(),
        ], $overrides));
    }
}
