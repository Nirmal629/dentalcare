<?php

namespace Tests\Feature;

use App\Models\Clinic;
use App\Models\Organization;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Notification;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class AuthenticationAndTenantRoutesTest extends TestCase
{
    use RefreshDatabase;

    public function test_patient_cannot_use_staff_permissions_even_if_granted_by_mistake(): void
    {
        Artisan::call('db:seed');
        $patient = User::where('email', 'patient@demo.test')->firstOrFail();
        $organization = $patient->activeOrganizations()->firstOrFail();
        $role = Role::findOrFail($organization->pivot->role_id);
        $role->permissions()->sync(Permission::pluck('id'));
        $this->actingAs($patient)->get(route('patient.dashboard'))->assertOk()
            ->assertDontSee(route('payments.index', $organization->slug), false)
            ->assertDontSee(route('organization.access.index', $organization->slug), false);
        foreach (['product-invoices.index', 'payments.index', 'organization.access.index', 'organization.content.index', 'organization.products.index'] as $route) {
            $this->get(route($route, $organization->slug))->assertForbidden();
        }
    }

    public function test_seeded_workspace_grants_and_navigation_remain_limited_across_pages(): void
    {
        Artisan::call('db:seed');
        $desk = User::where('email', 'frontdesk@demo.test')->firstOrFail();
        $organization = $desk->activeOrganizations()->firstOrFail();
        $this->actingAs($desk)->get(route('product-invoices.index', $organization->slug))->assertOk()
            ->assertSee(route('frontdesk.dashboard'), false)
            ->assertDontSee(route('organization.access.index', $organization->slug), false)
            ->assertDontSee(route('organization.clinics.index', $organization->slug), false);
        $this->get(route('organization.access.index', $organization->slug))->assertForbidden();
        $this->assertSame(0, Role::where('key', 'patient')->firstOrFail()->permissions()->count());
    }

    public function test_password_rotation_invalidates_existing_login_before_dashboard_access(): void
    {
        [, $user] = $this->makeMember();
        $this->post('/login', ['email' => $user->email, 'password' => 'correct-password'])->assertRedirect();
        $user->update(['password' => 'Replacement-Password-123']);
        auth()->setUser($user->fresh());
        $this->get('/superadmin')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_clinic_allows_two_active_doctors_and_blocks_third_by_default(): void
    {
        [$organization, $admin] = $this->makeMember();
        $clinic = $organization->clinics()->create(['name' => 'Central', 'slug' => 'central']);
        $doctorRole = Role::create(['organization_id' => $organization->id, 'name' => 'Doctor', 'key' => 'doctor']);
        $url = route('organization.access.users.store', $organization->slug);
        $payload = ['name' => 'Doctor One', 'email' => 'one@example.test', 'password' => 'Strong-Password-123', 'password_confirmation' => 'Strong-Password-123', 'role_id' => $doctorRole->id, 'clinic_id' => $clinic->id];
        $this->actingAs($admin)->post($url, $payload)->assertRedirect();
        $payload['name'] = 'Doctor Two';
        $payload['email'] = 'two@example.test';
        $this->post($url, $payload)->assertRedirect();
        $payload['name'] = 'Doctor Three';
        $payload['email'] = 'three@example.test';
        $this->post($url, $payload)->assertStatus(422);
        $this->assertSame(2, $organization->users()->wherePivot('clinic_id', $clinic->id)->where('roles.key', 'doctor')->join('roles', 'roles.id', '=', 'organization_user.role_id')->count());
    }

    public function test_reset_requests_are_generic_and_expired_tokens_cannot_change_passwords(): void
    {
        [, $user] = $this->makeMember();
        Notification::fake();
        foreach ([$user->email, 'missing@example.test', $user->email] as $email) {
            $this->post('/forgot-password', compact('email'))->assertSessionHasNoErrors()
                ->assertSessionHas('status', 'If the account exists, a reset link has been sent.');
        }
        $token = Notification::sent($user, ResetPassword::class)->first()->token;
        $this->travel(config('auth.passwords.users.expire') + 1)->minutes();
        $this->post('/reset-password', [
            'email' => $user->email, 'token' => $token,
            'password' => 'Replacement-Password-123', 'password_confirmation' => 'Replacement-Password-123',
        ])->assertSessionHasErrors('email');
        $this->assertSame($user->password, $user->fresh()->password);
    }

    public function test_valid_login_opens_only_an_active_organization_workspace(): void
    {
        [$organization, $user] = $this->makeMember();

        $this->post('/login', ['email' => $user->email, 'password' => 'correct-password'])
            ->assertRedirect(route('superadmin.dashboard'));
        $this->assertAuthenticatedAs($user);
        $this->get(route('organization.dashboard', $organization->slug))->assertOk()->assertSee($organization->name);
        $this->get(route('home'))->assertOk()->assertDontSee('Patient dashboard')->assertDontSee('Patient portal');
    }

    public function test_seeded_front_desk_can_open_the_appointment_request_queue(): void
    {
        Artisan::call('db:seed');
        $user = User::where('email', 'frontdesk@demo.test')->firstOrFail();

        $this->actingAs($user)
            ->get(route('organization.appointments.index', 'demo-endocare'))
            ->assertOk()
            ->assertSee('Appointment requests');
    }

    public function test_seeded_super_admin_can_open_administration_and_cms_modules(): void
    {
        Artisan::call('db:seed');
        $user = User::where('email', 'superadmin@demo.test')->firstOrFail();
        $organization = Organization::where('slug', 'demo-endocare')->firstOrFail();
        $membership = $organization->users()->whereKey($user->id)->firstOrFail()->pivot;

        $this->assertNull($membership->clinic_id);
        $organization->users()->updateExistingPivot($user->id, [
            'clinic_id' => $organization->clinics()->value('id'),
        ]);
        Artisan::call('db:seed');
        $this->assertNull($organization->users()->whereKey($user->id)->firstOrFail()->pivot->clinic_id);

        foreach ([
            route('organization.clinics.index', 'demo-endocare'),
            route('organization.access.index', 'demo-endocare'),
            route('organization.access.audit', 'demo-endocare'),
            route('organization.content.index', 'demo-endocare'),
        ] as $url) {
            $this->actingAs($user)->get($url)->assertOk();
        }

        $this->actingAs($user)->post(route('organization.content.save', 'demo-endocare'), [
            'content_key' => 'home.hero_title',
            'title' => 'Synthetic CMS regression test',
            'body' => '',
            'status' => 'published',
            'cms_section' => 'home',
        ])->assertRedirect(route('organization.content.index', 'demo-endocare').'?section=home');
    }

    public function test_patient_portal_login_opens_the_patient_dashboard(): void
    {
        $organization = Organization::create(['name' => 'Patient Clinic', 'slug' => 'patient-clinic']);
        $role = Role::create(['organization_id' => $organization->id, 'name' => 'Patient', 'key' => 'patient']);
        $user = User::factory()->create(['password' => 'correct-password']);
        $organization->users()->attach($user, ['role_id' => $role->id, 'is_active' => true]);

        $this->get(route('patient.login'))
            ->assertOk()
            ->assertSee('Patient portal')
            ->assertSee('Your clinic must set up your patient account first.');
        $this->get(route('home'))->assertOk()->assertSee(route('patient.login'), false)->assertDontSee('Patient dashboard');

        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'correct-password'])
            ->assertRedirect(route('patient.dashboard'));
        $this->get(route('home'))->assertOk()
            ->assertSee(route('patient.dashboard'), false)
            ->assertSee('aria-label="Patient dashboard"', false)
            ->assertSee(route('logout'), false)
            ->assertSee('aria-label="Log out"', false);
        $this->get(route('patient.dashboard'))->assertOk()
            ->assertSee('Your care')
            ->assertSee(route('home'), false)
            ->assertSee('Public website');
    }

    public function test_invalid_credentials_are_rejected_and_guest_cannot_open_workspace(): void
    {
        [$organization] = $this->makeMember();

        $this->post('/login', ['email' => 'nobody@example.test', 'password' => 'wrong-password'])
            ->assertSessionHasErrors('email');
        $this->get(route('organization.dashboard', $organization->slug))->assertRedirect(route('login'));
    }

    public function test_membership_deactivation_and_cross_organization_url_are_denied(): void
    {
        [$organization, $user] = $this->makeMember();
        $other = Organization::create(['name' => 'Synthetic Other', 'slug' => 'synthetic-other']);

        $this->actingAs($user)->get(route('organization.dashboard', $other->slug))->assertNotFound();

        $organization->users()->updateExistingPivot($user->id, ['is_active' => false]);
        auth()->logout();
        $this->post('/login', ['email' => $user->email, 'password' => 'correct-password'])
            ->assertSessionHasErrors('email');
    }

    public function test_logout_invalidates_authenticated_session(): void
    {
        [, $user] = $this->makeMember();
        $this->actingAs($user)->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_clinic_admin_screen_requires_permission_and_stays_in_tenant(): void
    {
        [$organization, $user, $role] = $this->makeMember();
        $permission = Permission::firstOrCreate(['key' => 'clinics.manage'], ['description' => 'Manage clinics']);
        $other = Organization::create(['name' => 'Synthetic Other', 'slug' => 'synthetic-other']);

        $this->actingAs($user)->get(route('organization.clinics.index', $organization->slug))->assertOk();
        $this->post(route('organization.clinics.store', $organization->slug), [
            'name' => 'Ajalganj', 'slug' => 'ajalganj', 'status' => 'active',
        ])->assertRedirect();
        $this->assertDatabaseHas('clinics', ['organization_id' => $organization->id, 'slug' => 'ajalganj']);
        $this->get(route('organization.clinics.index', $other->slug))->assertNotFound();

        $role->permissions()->detach($permission);
        $this->get(route('organization.clinics.index', $organization->slug))->assertForbidden();
    }

    public function test_organization_admin_pages_use_the_shared_dashboard_shell(): void
    {
        [$organization, $user] = $this->makeMember();
        $paths = [
            route('organization.dashboard', $organization->slug),
            route('organization.clinics.index', $organization->slug),
            route('organization.access.index', $organization->slug),
            route('organization.appointments.index', $organization->slug),
            route('organization.access.audit', $organization->slug),
        ];

        foreach ($paths as $path) {
            $this->actingAs($user)->get($path)->assertOk()->assertSee('dashboard-sidebar')->assertSee('dashboard-main')->assertSee(route('superadmin.dashboard'))->assertDontSee('workspace-bar');
        }
    }

    public function test_super_admin_can_create_roles_and_users_with_audit_records(): void
    {
        [$organization, $admin] = $this->makeMember();
        $permission = Permission::firstOrCreate(['key' => 'appointments.view'], ['description' => 'View appointments']);
        $this->actingAs($admin)->post(route('organization.access.roles.store', $organization->slug), [
            'name' => 'Front Desk', 'key' => 'front-desk', 'permissions' => [$permission->id],
        ])->assertRedirect();
        $role = Role::where('organization_id', $organization->id)->where('key', 'front-desk')->firstOrFail();

        $this->post(route('organization.access.users.store', $organization->slug), [
            'name' => 'Synthetic Staff', 'email' => 'staff@example.test', 'password' => 'long-test-password',
            'password_confirmation' => 'long-test-password', 'role_id' => $role->id,
        ])->assertRedirect();
        $this->assertDatabaseHas('organization_user', ['organization_id' => $organization->id, 'role_id' => $role->id]);
        $this->assertDatabaseHas('security_audit_logs', ['organization_id' => $organization->id, 'action' => 'role.created']);
        $this->assertDatabaseHas('security_audit_logs', ['organization_id' => $organization->id, 'action' => 'user.created']);
    }

    public function test_user_management_rejects_a_role_from_another_organization(): void
    {
        [$organization, $admin] = $this->makeMember();
        $other = Organization::create(['name' => 'Other Group', 'slug' => 'other-group']);
        $otherRole = Role::create(['organization_id' => $other->id, 'name' => 'Other Admin', 'key' => 'other-admin']);

        $this->actingAs($admin)->post(route('organization.access.users.store', $organization->slug), [
            'name' => 'Synthetic Staff', 'email' => 'staff@example.test', 'password' => 'long-test-password',
            'password_confirmation' => 'long-test-password', 'role_id' => $otherRole->id,
        ])->assertNotFound();
    }

    public function test_super_admin_membership_cannot_be_limited_to_one_clinic(): void
    {
        [$organization, $admin, $role] = $this->makeMember();
        $clinic = Clinic::create([
            'organization_id' => $organization->id,
            'name' => 'Synthetic Clinic',
            'slug' => 'synthetic-clinic',
            'status' => 'active',
        ]);

        $this->actingAs($admin)->post(route('organization.access.users.store', $organization->slug), [
            'name' => 'Synthetic Organization Admin',
            'email' => 'org-admin@example.test',
            'password' => 'long-test-password',
            'password_confirmation' => 'long-test-password',
            'role_id' => $role->id,
            'clinic_id' => $clinic->id,
        ])->assertSessionHasErrors('clinic_id');

        $this->assertDatabaseMissing('users', ['email' => 'org-admin@example.test']);
    }

    public function test_initial_password_requires_change_before_workspace_access(): void
    {
        [$organization, $user] = $this->makeMember();
        $user->forceFill(['must_change_password' => true])->save();
        $this->post('/login', ['email' => $user->email, 'password' => 'correct-password'])
            ->assertRedirect(route('password.change.edit'));
        $this->get(route('organization.dashboard', $organization->slug))->assertRedirect(route('password.change.edit'));
        $this->put(route('password.change.update'), [
            'current_password' => 'correct-password', 'password' => 'replacement-password-123',
            'password_confirmation' => 'replacement-password-123',
        ])->assertRedirect(route('superadmin.dashboard'));
        $this->assertFalse($user->fresh()->must_change_password);
    }

    public function test_audit_screen_requires_permission_and_is_organization_scoped(): void
    {
        [$organization, $user] = $this->makeMember();
        $permission = Permission::where('key', 'audit.view')->firstOrFail();
        $userRole = Role::whereKey($organization->users()->whereKey($user->id)->firstOrFail()->pivot->role_id)->firstOrFail();
        $userRole->permissions()->detach($permission);
        $this->actingAs($user)->get(route('organization.access.audit', $organization->slug))->assertForbidden();
        $userRole->permissions()->attach($permission);
        $this->get(route('organization.access.audit', $organization->slug))->assertOk();
        $other = Organization::create(['name' => 'Unrelated', 'slug' => 'unrelated']);
        $this->get(route('organization.access.audit', $other->slug))->assertNotFound();
    }

    public function test_role_dashboard_urls_are_separate_and_reject_wrong_roles(): void
    {
        [, $superAdmin] = $this->makeMember();
        $this->actingAs($superAdmin)->get('/superadmin')->assertOk()->assertSee('Good to see you.');
        $this->get('/doctor')->assertForbidden();
    }

    public function test_each_staff_and_patient_dashboard_renders_the_shared_shell(): void
    {
        [$organization] = $this->makeMember();
        $dashboards = [
            'doctor' => '/doctor',
            'front-desk' => '/frontdesk',
            'lead-executive' => '/lead-executive',
            'seo-executive' => '/seo-executive',
            'chartered-accountant' => '/chartered-accountant',
            'patient' => '/patient',
        ];

        foreach ($dashboards as $key => $path) {
            $role = Role::create(['organization_id' => $organization->id, 'name' => str($key)->replace('-', ' ')->title(), 'key' => $key]);
            if ($key === 'lead-executive') {
                $leadViewPermission = Permission::firstOrCreate(['key' => 'leads.view'], ['description' => 'View leads']);
                $role->permissions()->attach($leadViewPermission->id);
            }
            $user = User::factory()->create();
            $organization->users()->attach($user, ['role_id' => $role->id, 'is_active' => true]);
            $this->actingAs($user)->get($path)->assertOk()->assertSee('dashboard-sidebar')->assertSee('dashboard-main')->assertDontSee('workspace-bar');
        }
    }

    public function test_staff_mfa_protects_workspace_and_consumes_each_code_once(): void
    {
        [$org, $user] = $this->makeMember();
        config(['auth.staff_mfa' => true]);
        $this->actingAs($user)->get('/superadmin')->assertRedirect(route('mfa.show'));
        $this->getJson(route('organization.dashboard', $org->slug))->assertForbidden();
        $setup = $this->get('/account/mfa')->assertOk();
        $secret = $setup->viewData('secret');
        $code = (new Google2FA)->getCurrentOtp($secret);
        $response = $this->post('/account/mfa', compact('code'))->assertOk();
        $codes = $response->viewData('codes');
        $this->assertCount(8, $codes);
        $this->assertNotSame($secret, $user->fresh()->getRawOriginal('mfa_secret'));
        $this->get('/account/continue')->assertRedirect(route('superadmin.dashboard'));
        $this->get('/superadmin')->assertOk();
        $this->post('/logout');
        $this->post('/login', ['email' => $user->email, 'password' => 'correct-password']);
        $this->get('/superadmin')->assertRedirect(route('mfa.show'));
        $this->post('/account/mfa', compact('code'))->assertSessionHasErrors('code');
        $this->post('/account/mfa', ['code' => $codes[0]])->assertRedirect(route('superadmin.dashboard'));
        $this->assertCount(7, $user->fresh()->mfa_recovery);
        $this->post('/account/mfa', ['code' => $codes[0]])->assertSessionHasErrors('code');
        $this->assertDatabaseHas('security_audit_logs', ['action' => 'mfa.recovered']);
    }

    private function makeMember(): array
    {
        $organization = Organization::create(['name' => 'Synthetic Clinic Group', 'slug' => 'synthetic-group']);
        $role = Role::create(['organization_id' => $organization->id, 'name' => 'Super Admin', 'key' => 'super-admin']);
        $adminPermissions = collect(['clinics.manage', 'roles.manage', 'users.manage', 'audit.view', 'appointments.view'])->map(fn ($key) => Permission::firstOrCreate(['key' => $key], ['description' => 'Synthetic test permission']));
        $role->permissions()->attach($adminPermissions->pluck('id')->all());
        $user = User::factory()->create(['password' => 'correct-password']);
        $organization->users()->attach($user, ['role_id' => $role->id, 'is_active' => true]);

        return [$organization, $user, $role];
    }
}
