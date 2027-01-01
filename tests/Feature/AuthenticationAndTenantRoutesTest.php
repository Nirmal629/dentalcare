<?php

namespace Tests\Feature;

use App\Models\Clinic;
use App\Models\Organization;
use App\Models\Patient;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class AuthenticationAndTenantRoutesTest extends TestCase
{
    use RefreshDatabase;

    public function test_clinic_calendar_uses_slug_and_details_preserve_booking_settings(): void
    {
        Artisan::call('db:seed');
        $admin = User::where('email', 'superadmin@demo.test')->firstOrFail();
        $org = $admin->activeOrganizations()->firstOrFail();
        $clinic = $org->clinics()->firstOrFail();
        $clinic->update(['settings' => ['booking_duration_minutes' => 45]]);
        $this->actingAs($admin)->get(route('organization.calendar', [$org->slug, $clinic->slug]))->assertOk();
        $this->put(route('organization.clinics.update', [$org->slug, $clinic->id]), ['name' => $clinic->name, 'slug' => $clinic->slug, 'status' => 'active', 'phone' => '+919876543210', 'email' => 'clinic@example.test', 'address' => 'Synthetic street', 'city' => 'Test city'])->assertSessionHasNoErrors();
        $this->assertEquals(45, $clinic->fresh()->settings['booking_duration_minutes']);
        $this->assertSame('+919876543210', $clinic->fresh()->settings['phone']);
        foreach (['users', 'add-user', 'roles', 'add-role', 'closures', 'calendar'] as $tab) {
            $this->get(route('organization.clinics.index', [$org->slug, 'tab' => $tab]))->assertOk()->assertSee('id="clinic-tab-'.$tab.'"', false);
        }
        $this->get(route('organization.clinics.index', [$org->slug, 'tab' => 'calendar']))
            ->assertOk()
            ->assertSee('data-calendar data-endpoint=', false)
            ->assertSee('data-clinic-calendar-select', false)
            ->assertDontSee('clinic-calendar-frame');
    }

    public function test_super_admin_updates_builtin_staff_permissions_and_preserves_boundaries(): void
    {
        Artisan::call('db:seed');
        $admin = User::where('email', 'superadmin@demo.test')->firstOrFail();
        $org = $admin->activeOrganizations()->firstOrFail();
        $role = Role::where('organization_id', $org->id)->where('key', 'front-desk')->firstOrFail();
        $permission = Permission::where('key', 'appointments.view')->firstOrFail();
        $url = route('organization.access.roles.update', [$org->slug, $role->id]);
        $this->actingAs($admin)->put($url, ['name' => $role->name, 'permissions' => [$permission->id]])->assertSessionHasNoErrors();
        $this->assertSame([$permission->id], $role->permissions()->pluck('permissions.id')->all());
        $desk = User::where('email', 'frontdesk@demo.test')->firstOrFail();
        $this->assertFalse($desk->hasPermissionInOrganization('payments.view', $org->id));
        $this->assertTrue($desk->hasPermissionInOrganization('appointments.view', $org->id));
        foreach (['super-admin', 'patient'] as $key) {
            $protected = Role::where('organization_id', $org->id)->where('key', $key)->firstOrFail();
            $this->put(route('organization.access.roles.update', [$org->slug, $protected->id]), ['name' => $protected->name, 'permissions' => []])->assertForbidden();
        }
        $this->assertDatabaseHas('security_audit_logs', ['action' => 'role.permissions_updated', 'subject_id' => (string) $role->id]);
    }

    public function test_user_phone_requires_country_code_and_is_normalized(): void
    {
        [$organization, $admin, $role] = $this->makeMember();
        $data = ['name' => 'Phone Example', 'email' => 'phone@example.test', 'password' => 'Strong-Password-123', 'password_confirmation' => 'Strong-Password-123', 'role_id' => $role->id];
        $url = route('organization.access.users.store', $organization->slug);
        $this->actingAs($admin)->post($url, $data)->assertSessionHasErrors('phone');
        $this->post($url, $data + ['phone' => '9876543210'])->assertSessionHasErrors('phone');
        $this->post($url, $data + ['phone' => '+91 98765 43210'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('users', ['email' => 'phone@example.test', 'phone' => '+919876543210']);
    }

    public function test_access_tabs_select_user_list_and_keep_role_profiles_collapsed(): void
    {
        Artisan::call('db:seed');
        $admin = User::where('email', 'superadmin@demo.test')->firstOrFail();
        $organization = $admin->activeOrganizations()->firstOrFail();
        foreach (['users', 'roles', 'add-user', 'add-role'] as $tab) {
            $this->actingAs($admin)->get(route('organization.access.index', [$organization->slug, 'tab' => $tab]))
                ->assertOk()
                ->assertSee('id="access-tab-'.$tab.'"', false)
                ->assertSee('id="access-panel-'.$tab.'" aria-labelledby="access-tab-'.$tab.'" >', false)
                ->assertDontSee('class="admin-role-card" open', false);
        }
        $this->get(route('organization.access.index', $organization->slug))
            ->assertSee('id="access-panel-users" aria-labelledby="access-tab-users" >', false)
            ->assertSee('Assigned users')
            ->assertSee('Patient Demo');
    }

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

    public function test_forbidden_workspace_page_explains_denial_without_granting_access(): void
    {
        Artisan::call('db:seed');
        $desk = User::where('email', 'frontdesk@demo.test')->firstOrFail();
        $url = route('organization.access.index', 'demo-endocare');

        $this->actingAs($desk)->get($url)->assertForbidden()
            ->assertSeeText('You do not have access to this page.')
            ->assertSeeText('Contact your organization administrator')
            ->assertSee(route('mfa.continue'), false)
            ->assertDontSee('Team members');
        $this->getJson($url)->assertForbidden()->assertJsonStructure(['message']);
    }

    public function test_access_navigation_and_controls_match_actual_permissions(): void
    {
        Artisan::call('db:seed');
        $organization = Organization::where('slug', 'demo-endocare')->firstOrFail();
        $role = Role::create(['organization_id' => $organization->id, 'name' => 'Access reader', 'key' => 'access-reader']);
        $role->permissions()->attach(Permission::whereIn('key', ['users.manage', 'integrations.manage'])->pluck('id'));
        $reader = User::factory()->create();
        $organization->users()->attach($reader, ['role_id' => $role->id, 'is_active' => true]);
        $other = User::where('email', 'frontdesk@demo.test')->firstOrFail();

        $response = $this->actingAs($reader)->get(route('organization.access.index', $organization->slug))->assertOk()
            ->assertSeeText('Only an organization Super Admin can change users and roles.')
            ->assertDontSee(route('organization.access.audit', $organization->slug), false)
            ->assertDontSee(route('organization.integrations.index', $organization->slug), false)
            ->assertDontSee('action="'.route('organization.access.roles.store', $organization->slug).'"', false)
            ->assertDontSee('action="'.route('organization.access.users.store', $organization->slug).'"', false)
            ->assertDontSee(route('organization.access.users.update', [$organization->slug, $other->id]), false)
            ->assertDontSee('Save role permissions');
        $this->assertStringContainsString('disabled', $response->getContent());
        $this->get(route('organization.access.audit', $organization->slug))->assertForbidden();
        $this->get(route('organization.integrations.index', $organization->slug))->assertForbidden();
        $this->put(route('organization.access.users.status', [$organization->slug, $other->id]), [
            'phone' => '+15550101234', 'is_active' => 0])->assertForbidden();
        $this->assertTrue($other->activeOrganizations()->whereKey($organization->id)->exists());

        $admin = User::where('email', 'superadmin@demo.test')->firstOrFail();
        $adminRole = Role::where('organization_id', $organization->id)->where('key', 'super-admin')->firstOrFail();
        $adminRole->permissions()->detach(Permission::whereIn('key', ['roles.manage', 'users.manage', 'audit.view', 'clinics.manage', 'appointments.view'])->pluck('id'));
        $this->flushSession();
        $this->actingAs($admin)->get(route('superadmin.dashboard'))->assertOk()
            ->assertDontSee(route('organization.access.index', $organization->slug), false)
            ->assertDontSee(route('organization.access.audit', $organization->slug), false)
            ->assertDontSee(route('organization.clinics.index', $organization->slug), false)
            ->assertDontSee(route('organization.appointments.index', $organization->slug), false);
        $this->get(route('organization.access.index', $organization->slug))->assertForbidden();
        $adminRole->permissions()->attach(Permission::where('key', 'users.manage')->value('id'));
        $this->get(route('organization.access.index', $organization->slug))->assertOk()
            ->assertSee('action="'.route('organization.access.users.store', $organization->slug).'"', false)
            ->assertDontSee('action="'.route('organization.access.roles.store', $organization->slug).'"', false)
            ->assertDontSee('Save role permissions');
    }

    public function test_dashboard_navigation_marks_overview_current_for_each_role_and_alias(): void
    {
        Artisan::call('db:seed');
        $roles = [
            ['superadmin@demo.test', 'superadmin.dashboard', 'superadmin.home', 'superadmin.dashboard'],
            ['doctor@demo.test', 'doctor.dashboard', 'doctor.home', 'doctor.home'],
            ['frontdesk@demo.test', 'frontdesk.dashboard', 'frontdesk.home', 'frontdesk.dashboard'],
            ['leads@demo.test', 'lead.dashboard', 'lead.home', 'lead.dashboard'],
            ['seo@demo.test', 'seo.dashboard', 'seo.home', 'seo.dashboard'],
            ['accountant@demo.test', 'accountant.dashboard', 'accountant.home', 'accountant.dashboard'],
            ['patient@demo.test', 'patient.dashboard', 'patient.home', 'patient.home'],
        ];

        foreach ($roles as [$email, $dashboard, $alias, $overview]) {
            $this->flushSession();
            $user = User::where('email', $email)->firstOrFail();
            $currentOverview = '/<a href="'.preg_quote(route($overview), '/').'"\s+aria-current="page"\s*>Overview<\/a>/';
            foreach ([$dashboard, $alias] as $routeName) {
                $response = $this->actingAs($user)->get(route($routeName))->assertOk();
                $this->assertMatchesRegularExpression($currentOverview, $response->getContent());
            }
        }

        $this->flushSession();
        $doctor = User::where('email', 'doctor@demo.test')->firstOrFail();
        $response = $this->actingAs($doctor)->get(route('doctor.waiting'))->assertOk();
        $this->assertDoesNotMatchRegularExpression(
            '/<a href="'.preg_quote(route('doctor.home'), '/').'"\s+aria-current="page"\s*>Overview<\/a>/',
            $response->getContent(),
        );
    }

    public function test_payment_day_close_form_requires_collection_permission(): void
    {
        Artisan::call('db:seed');
        $organization = Organization::where('slug', 'demo-endocare')->firstOrFail();
        $accountant = User::where('email', 'accountant@demo.test')->firstOrFail();
        $desk = User::where('email', 'frontdesk@demo.test')->firstOrFail();
        $clinicId = $organization->clinics()->value('id');
        $url = route('payments.day-close', $organization->slug);
        DB::table('payment_day_closings')->insert([
            'organization_id' => $organization->id, 'clinic_id' => $clinicId,
            'closing_date' => now()->toDateString(), 'cash_paise' => 4200,
            'combined_paise' => 4200, 'closed_by' => $desk->id, 'closed_at' => now(),
        ]);

        $this->actingAs($accountant)->get(route('payments.index', $organization->slug))
            ->assertOk()->assertSee('Payment day closings')->assertSee('42.00')->assertDontSee($url, false);
        $this->post($url, [
            'clinic_id' => $clinicId,
            'closing_date' => now()->toDateString(),
        ])->assertForbidden();

        $this->flushSession();
        $this->actingAs($desk)->get(route('payments.index', $organization->slug))
            ->assertOk()->assertSee($url, false);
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
        $payload = ['phone' => '+15550101234', 'name' => 'Doctor One', 'email' => 'one@example.test', 'password' => 'Strong-Password-123', 'password_confirmation' => 'Strong-Password-123', 'role_id' => $doctorRole->id, 'clinic_id' => $clinic->id];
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
            'phone' => '+15550101234',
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
            'phone' => '+15550101234',
            'name' => 'Synthetic Staff', 'email' => 'staff@example.test', 'password' => 'long-test-password',
            'password_confirmation' => 'long-test-password', 'role_id' => $role->id,
        ])->assertRedirect();
        $this->assertDatabaseHas('organization_user', ['organization_id' => $organization->id, 'role_id' => $role->id]);
        $this->assertDatabaseHas('security_audit_logs', ['organization_id' => $organization->id, 'action' => 'role.created']);
        $this->assertDatabaseHas('security_audit_logs', ['organization_id' => $organization->id, 'action' => 'user.created']);
    }

    public function test_role_creation_rechecks_admin_access_after_the_organization_lock(): void
    {
        [$organization, $admin] = $this->makeMember();
        $staffRole = Role::create(['organization_id' => $organization->id, 'name' => 'Synthetic Staff', 'key' => 'synthetic-staff']);
        $changed = false;
        DB::listen(function ($query) use ($organization, $admin, $staffRole, &$changed): void {
            if (! $changed && DB::transactionLevel() > 1 && str_contains($query->sql, 'from "organizations"')) {
                $changed = true;
                $organization->users()->updateExistingPivot($admin->id, ['role_id' => $staffRole->id]);
            }
        });

        $this->actingAs($admin)->post(route('organization.access.roles.store', $organization->slug), [
            'name' => 'Must Not Exist', 'key' => 'must-not-exist', 'permissions' => [],
        ])->assertForbidden();

        $this->assertTrue($changed);
        $this->assertDatabaseMissing('roles', ['organization_id' => $organization->id, 'key' => 'must-not-exist']);
    }

    public function test_user_management_rejects_a_role_from_another_organization(): void
    {
        [$organization, $admin] = $this->makeMember();
        $other = Organization::create(['name' => 'Other Group', 'slug' => 'other-group']);
        $otherRole = Role::create(['organization_id' => $other->id, 'name' => 'Other Admin', 'key' => 'other-admin']);

        $this->actingAs($admin)->post(route('organization.access.users.store', $organization->slug), [
            'phone' => '+15550101234',
            'name' => 'Synthetic Staff', 'email' => 'staff@example.test', 'password' => 'long-test-password',
            'password_confirmation' => 'long-test-password', 'role_id' => $otherRole->id,
        ])->assertNotFound();
    }

    public function test_zero_clinic_id_is_rejected_instead_of_widening_membership_scope(): void
    {
        [$organization, $admin] = $this->makeMember();
        $staffRole = Role::create(['organization_id' => $organization->id, 'name' => 'Front Desk', 'key' => 'front-desk']);
        $target = User::factory()->create();
        $organization->users()->attach($target, [
            'role_id' => $staffRole->id,
            'clinic_id' => null,
            'is_active' => true,
        ]);
        $payload = [
            'name' => 'Synthetic Staff',
            'email' => 'zero-clinic@example.test',
            'phone' => '+15550101234',
            'password' => 'Long-Password-123',
            'password_confirmation' => 'Long-Password-123',
            'role_id' => $staffRole->id,
            'clinic_id' => 0,
        ];

        $this->actingAs($admin)->post(route('organization.access.users.store', $organization->slug), $payload)
            ->assertNotFound();
        $this->assertDatabaseMissing('users', ['email' => 'zero-clinic@example.test']);

        $this->put(route('organization.access.users.update', [$organization->slug, $target->id]), [
            'phone' => '+15550101234',
            'name' => $target->name,
            'email' => $target->email,
            'role_id' => $staffRole->id,
            'clinic_id' => 0,
        ])->assertNotFound();
        $this->assertDatabaseHas('organization_user', [
            'organization_id' => $organization->id,
            'user_id' => $target->id,
            'clinic_id' => null,
        ]);
    }

    public function test_super_admin_can_edit_membership_scope_and_cannot_remove_the_last_admin(): void
    {
        [$organization, $admin] = $this->makeMember();
        $clinic = $organization->clinics()->create(['name' => 'Central', 'slug' => 'central']);
        $staffRole = Role::create(['organization_id' => $organization->id, 'name' => 'Front Desk', 'key' => 'front-desk']);
        $staff = User::factory()->create();
        $organization->users()->attach($staff, ['role_id' => $staffRole->id, 'clinic_id' => null, 'is_active' => true]);

        $this->actingAs($admin)->put(route('organization.access.users.update', [$organization->slug, $staff->id]), [
            'phone' => '+15550101234',
            'name' => 'Updated Synthetic Staff',
            'email' => 'updated-staff@example.test',
            'role_id' => $staffRole->id,
            'clinic_id' => $clinic->id,
        ])->assertRedirect()->assertSessionHas('status', 'User access updated. Existing clinical and financial history was retained.');

        $this->assertDatabaseHas('users', [
            'id' => $staff->id,
            'name' => 'Updated Synthetic Staff',
            'email' => 'updated-staff@example.test',
        ]);
        $this->assertDatabaseHas('organization_user', [
            'organization_id' => $organization->id,
            'user_id' => $staff->id,
            'role_id' => $staffRole->id,
            'clinic_id' => $clinic->id,
        ]);
        $this->assertDatabaseHas('security_audit_logs', [
            'organization_id' => $organization->id,
            'action' => 'user.membership_updated',
            'subject_id' => (string) $staff->id,
        ]);

        $this->put(route('organization.access.users.status', [$organization->slug, $admin->id]), [
            'is_active' => false,
        ])->assertStatus(422);
        $this->assertDatabaseHas('organization_user', [
            'organization_id' => $organization->id,
            'user_id' => $admin->id,
            'is_active' => true,
        ]);
    }

    public function test_patient_role_cannot_be_assigned_without_a_linked_patient_profile(): void
    {
        [$organization, $admin] = $this->makeMember();
        $patientRole = Role::create(['organization_id' => $organization->id, 'name' => 'Patient', 'key' => 'patient']);
        $this->actingAs($admin)->post(route('organization.access.users.store', $organization->slug), [
            'phone' => '+15550101234',
            'name' => 'Unlinked Patient',
            'email' => 'unlinked-patient@example.test',
            'password' => 'Long-Password-123',
            'password_confirmation' => 'Long-Password-123',
            'role_id' => $patientRole->id,
        ])->assertSessionHasErrors('role_id');

        $this->assertDatabaseMissing('users', ['email' => 'unlinked-patient@example.test']);
    }

    public function test_super_admin_can_edit_linked_patient_identity_without_changing_membership(): void
    {
        [$organization, $admin] = $this->makeMember();
        $clinic = $organization->clinics()->create(['name' => 'Central', 'slug' => 'central']);
        $patientRole = Role::create(['organization_id' => $organization->id, 'name' => 'Patient', 'key' => 'patient']);
        $patientUser = User::factory()->create(['name' => 'Original Patient', 'email' => 'original@example.test']);
        $organization->users()->attach($patientUser, [
            'role_id' => $patientRole->id,
            'clinic_id' => $clinic->id,
            'is_active' => true,
        ]);
        Patient::create([
            'organization_id' => $organization->id,
            'clinic_id' => $clinic->id,
            'patient_number' => 'PT-IDENTITY-001',
            'portal_user_id' => $patientUser->id,
            'full_name' => 'Original Patient',
            'phone' => '5550101234',
            'email' => 'original@example.test',
        ]);

        $this->actingAs($admin)->get(route('organization.access.index', $organization->slug))
            ->assertOk()
            ->assertSee('name="role_id" value="'.$patientRole->id.'"', false);

        $this->put(route('organization.access.users.update', [$organization->slug, $patientUser->id]), [
            'phone' => '+15550101234',
            'name' => 'Updated Patient',
            'email' => 'updated@example.test',
            'role_id' => $patientRole->id,
            'clinic_id' => $clinic->id,
        ])->assertRedirect()->assertSessionHas('status');

        $this->assertDatabaseHas('patients', [
            'portal_user_id' => $patientUser->id,
            'full_name' => 'Updated Patient',
            'email' => 'updated@example.test',
        ]);
        $this->assertDatabaseHas('organization_user', [
            'organization_id' => $organization->id,
            'user_id' => $patientUser->id,
            'role_id' => $patientRole->id,
            'clinic_id' => $clinic->id,
        ]);
    }

    public function test_non_super_admin_cannot_manage_user_accounts_even_with_users_manage_permission(): void
    {
        $organization = Organization::create(['name' => 'Synthetic Clinic Group', 'slug' => 'synthetic-group']);
        $permission = Permission::firstOrCreate(['key' => 'users.manage'], ['description' => 'Manage users']);
        $role = Role::create(['organization_id' => $organization->id, 'name' => 'User Coordinator', 'key' => 'user-coordinator']);
        $role->permissions()->attach($permission);
        $user = User::factory()->create();
        $organization->users()->attach($user, ['role_id' => $role->id, 'is_active' => true]);
        $target = User::factory()->create();
        $organization->users()->attach($target, ['role_id' => $role->id, 'is_active' => true]);

        $this->actingAs($user)->put(route('organization.access.users.status', [$organization->slug, $target->id]), [
            'is_active' => false,
        ])->assertForbidden();
        $this->assertDatabaseHas('organization_user', [
            'organization_id' => $organization->id,
            'user_id' => $target->id,
            'is_active' => true,
        ]);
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
            'phone' => '+15550101234',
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
