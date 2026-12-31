<?php

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\Patient;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PatientRegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_patient_can_register_with_an_active_clinic_and_sign_in_to_own_portal(): void
    {
        $organization = Organization::create([
            'name' => 'Registration Clinic',
            'slug' => 'registration-clinic',
            'settings' => ['website_domains' => ['localhost']],
        ]);
        $clinic = $organization->clinics()->create(['name' => 'Central Clinic', 'slug' => 'central']);
        $patientRole = Role::create(['organization_id' => $organization->id, 'name' => 'Patient', 'key' => 'patient', 'is_system' => true]);

        $this->get(route('patient.register'))->assertOk()
            ->assertSee('Create your account.')
            ->assertSee($clinic->name);

        $this->post(route('patient.register.store'), [
            'name' => 'Synthetic Patient',
            'email' => 'new-patient@example.test',
            'phone' => '+1 555 010 1234',
            'clinic_id' => $clinic->id,
            'password' => 'Patient-Password-123',
            'password_confirmation' => 'Patient-Password-123',
        ])->assertRedirect(route('patient.login'))
            ->assertSessionHas('status');

        $user = User::where('email', 'new-patient@example.test')->firstOrFail();
        $this->assertTrue(Hash::check('Patient-Password-123', $user->password));
        $this->assertDatabaseHas('organization_user', [
            'organization_id' => $organization->id,
            'user_id' => $user->id,
            'role_id' => $patientRole->id,
            'clinic_id' => $clinic->id,
            'is_active' => true,
        ]);
        $patient = Patient::where('portal_user_id', $user->id)->firstOrFail();
        $this->assertSame($organization->id, $patient->organization_id);
        $this->assertSame($clinic->id, $patient->clinic_id);
        $this->assertDatabaseHas('security_audit_logs', [
            'organization_id' => $organization->id,
            'actor_user_id' => $user->id,
            'action' => 'patient.portal_registered',
        ]);

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'Patient-Password-123',
        ])->assertRedirect(route('patient.dashboard'));
        $this->assertAuthenticatedAs($user);
        $this->get(route('patient.dashboard'))->assertOk();
    }

    public function test_patient_registration_rejects_a_clinic_from_another_organization(): void
    {
        $organization = Organization::create([
            'name' => 'Registration Clinic',
            'slug' => 'registration-clinic',
            'settings' => ['website_domains' => ['localhost']],
        ]);
        Role::create(['organization_id' => $organization->id, 'name' => 'Patient', 'key' => 'patient']);
        $other = Organization::create(['name' => 'Other Clinic', 'slug' => 'other-clinic']);
        $otherClinic = $other->clinics()->create(['name' => 'Other', 'slug' => 'other']);

        $this->from(route('patient.register'))->post(route('patient.register.store'), [
            'name' => 'Synthetic Patient',
            'email' => 'new-patient@example.test',
            'phone' => '+15550101234',
            'clinic_id' => $otherClinic->id,
            'password' => 'Patient-Password-123',
            'password_confirmation' => 'Patient-Password-123',
        ])->assertRedirect(route('patient.register'))->assertSessionHasErrors('clinic_id');

        $this->assertDatabaseMissing('users', ['email' => 'new-patient@example.test']);
        $this->assertDatabaseCount('patients', 0);
    }

    public function test_registration_page_explains_when_no_clinic_is_active(): void
    {
        $organization = Organization::create(['name' => 'Registration Clinic', 'slug' => 'registration-clinic']);
        $organization->clinics()->create(['name' => 'Closed Clinic', 'slug' => 'closed', 'status' => 'inactive']);
        Role::create(['organization_id' => $organization->id, 'name' => 'Patient', 'key' => 'patient']);

        $this->get(route('patient.register'))->assertOk()
            ->assertSee('no active clinics')
            ->assertDontSee('name="password"', false);
    }
}
