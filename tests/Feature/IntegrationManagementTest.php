<?php

namespace Tests\Feature;

use App\Models\Clinic;
use App\Models\IntegrationConfiguration;
use App\Models\IntegrationExecution;
use App\Models\Organization;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\IntegrationManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class IntegrationManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_each_provider_tab_opens_its_matching_configuration_panel(): void
    {
        [$organization, , $admin] = $this->makeAdmin();
        $this->actingAs($admin);
        foreach (array_keys(config('integrations.providers')) as $provider) {
            $response = $this->get(route('organization.integrations.index', [$organization->slug, 'provider' => $provider]))->assertOk();
            foreach (array_keys(config('integrations.providers')) as $tab) {
                $response->assertSee('id="tab-'.$tab.'"', false);
            }
            $response->assertSee('id="panel-'.$provider.'" aria-labelledby="tab-'.$provider.'" >', false);
            $response->assertSee('id="save-'.$provider.'"', false);
        }
        $this->get(route('organization.integrations.index', $organization->slug))
            ->assertSee('id="panel-razorpay" aria-labelledby="tab-razorpay" >', false);
    }

    public function test_only_organization_super_admin_can_view_and_change_integration_configuration(): void
    {
        [$organization, , $admin] = $this->makeAdmin();
        $this->actingAs($admin)
            ->get(route('organization.integrations.index', $organization->slug))
            ->assertOk()
            ->assertSee('Integrations')
            ->assertSee('Razorpay')
            ->assertSee('Simulation');

        $frontDeskRole = Role::create([
            'organization_id' => $organization->id,
            'name' => 'Front Desk',
            'key' => 'front-desk',
        ]);
        $frontDeskRole->permissions()->attach(Permission::where('key', 'integrations.manage')->firstOrFail());
        $frontDesk = User::factory()->create();
        $organization->users()->attach($frontDesk, [
            'role_id' => $frontDeskRole->id,
            'is_active' => true,
        ]);

        $this->actingAs($frontDesk)
            ->get(route('organization.integrations.index', $organization->slug))
            ->assertForbidden();
    }

    public function test_configuration_secrets_are_encrypted_and_never_rendered(): void
    {
        [$organization, , $admin] = $this->makeAdmin();
        $secret = 'synthetic-integration-secret';

        $this->actingAs($admin)->put(
            route('organization.integrations.update', [$organization->slug, 'razorpay']),
            [
                'mode' => 'simulation',
                'enabled' => '1',
                'credentials' => [
                    'key_id' => 'synthetic-key-id',
                    'key_secret' => $secret,
                    'webhook_secret' => 'synthetic-webhook-secret',
                ],
            ],
        )->assertRedirect(route('organization.integrations.index', $organization->slug));

        $configuration = IntegrationConfiguration::where('organization_id', $organization->id)
            ->where('integration_key', 'razorpay')->firstOrFail();
        $this->assertSame($secret, $configuration->settings['credentials']['key_secret']);
        $this->assertStringNotContainsString($secret, DB::table('integration_configurations')->where('id', $configuration->id)->value('settings'));
        $auditMetadata = DB::table('security_audit_logs')
            ->where('organization_id', $organization->id)
            ->where('action', 'integration.configuration_updated')
            ->value('metadata');
        $this->assertStringNotContainsString($secret, $auditMetadata);

        $this->get(route('organization.integrations.index', $organization->slug))
            ->assertOk()
            ->assertSee('Saved securely; leave blank to keep')
            ->assertDontSee($secret)
            ->assertDontSee('synthetic-key-id');
    }

    public function test_simulation_check_is_labeled_logged_and_never_creates_a_payment(): void
    {
        [$organization, , $admin] = $this->makeAdmin();
        IntegrationConfiguration::create([
            'organization_id' => $organization->id,
            'scope_key' => 'organization',
            'integration_key' => 'razorpay',
            'mode' => 'simulation',
            'enabled' => true,
            'settings' => ['credentials' => []],
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);

        $this->actingAs($admin)->post(
            route('organization.integrations.test', [$organization->slug, 'razorpay']),
        )->assertRedirect(route('organization.integrations.index', $organization->slug))
            ->assertSessionHas('status', 'Simulation check succeeded. No external request or business transaction was made.');

        $execution = IntegrationExecution::where('organization_id', $organization->id)->firstOrFail();
        $this->assertSame('simulated', $execution->status);
        $this->assertSame('simulation', $execution->mode);
        $this->assertTrue($execution->is_simulated);
        $this->assertStringStartsWith('sim-', $execution->execution_reference);
        $this->assertFalse($execution->response_metadata['external_request_made']);
        $this->assertDatabaseCount('visit_payments', 0);
        $configuration = IntegrationConfiguration::where('organization_id', $organization->id)->firstOrFail();
        $this->assertNotNull($configuration->last_simulation_at);
        $this->assertNull($configuration->last_success_at);
        $this->assertDatabaseHas('security_audit_logs', [
            'organization_id' => $organization->id,
            'action' => 'integration.connection_tested',
        ]);
    }

    public function test_local_integrations_default_to_safe_simulation_without_persisting_configuration(): void
    {
        [$organization, , $admin] = $this->makeAdmin();

        $this->actingAs($admin)->post(
            route('organization.integrations.test', [$organization->slug, 'razorpay']),
        )->assertRedirect(route('organization.integrations.index', $organization->slug))
            ->assertSessionHas('status', 'Simulation check succeeded. No external request or business transaction was made.');

        $this->assertDatabaseHas('integration_executions', [
            'organization_id' => $organization->id,
            'integration_key' => 'razorpay',
            'mode' => 'simulation',
            'status' => 'simulated',
            'is_simulated' => true,
        ]);
        $this->assertDatabaseMissing('integration_configurations', [
            'organization_id' => $organization->id,
            'integration_key' => 'razorpay',
        ]);
    }

    public function test_production_never_defaults_to_simulation(): void
    {
        [$organization, , $admin] = $this->makeAdmin();
        $this->app->detectEnvironment(fn () => 'production');

        $execution = app(IntegrationManager::class)->testConnection(
            $organization,
            'razorpay',
            null,
            $admin,
            null,
        );

        $this->assertSame('disabled', $execution->mode);
        $this->assertSame('disabled', $execution->status);
        $this->assertFalse($execution->is_simulated);
    }

    public function test_live_mode_cannot_be_activated_before_a_live_adapter_is_available(): void
    {
        [$organization, , $admin] = $this->makeAdmin();
        $this->actingAs($admin)->from(route('organization.integrations.index', $organization->slug))
            ->put(route('organization.integrations.update', [$organization->slug, 'razorpay']), [
                'mode' => 'live',
                'enabled' => '1',
                'live_confirmation' => 'ACTIVATE LIVE',
                'credentials' => [
                    'key_id' => 'synthetic-key-id',
                    'key_secret' => 'synthetic-key-secret',
                    'webhook_secret' => 'synthetic-webhook-secret',
                ],
            ])
            ->assertSessionHasErrors('mode');

        $this->assertDatabaseMissing('integration_configurations', [
            'organization_id' => $organization->id,
            'integration_key' => 'razorpay',
        ]);
    }

    public function test_simulation_supports_pending_and_failure_outcomes_without_external_calls(): void
    {
        [$organization, , $admin] = $this->makeAdmin();
        foreach (['pending', 'failure'] as $scenario) {
            $key = $scenario === 'pending' ? 'email' : 'sms';
            IntegrationConfiguration::create([
                'organization_id' => $organization->id,
                'scope_key' => 'organization',
                'integration_key' => $key,
                'mode' => 'simulation',
                'enabled' => true,
                'settings' => ['credentials' => [], 'simulation_scenario' => $scenario],
            ]);

            $this->actingAs($admin)->post(route('organization.integrations.test', [$organization->slug, $key]))
                ->assertRedirect(route('organization.integrations.index', $organization->slug));

            $execution = IntegrationExecution::where('organization_id', $organization->id)
                ->where('integration_key', $key)->firstOrFail();
            $this->assertSame($scenario === 'failure' ? 'failed' : $scenario, $execution->status);
            $this->assertTrue($execution->is_simulated);
            $this->assertFalse($execution->response_metadata['external_request_made']);
        }
    }

    public function test_transient_simulation_failure_can_be_retried_once_and_is_audited(): void
    {
        [$organization, , $admin] = $this->makeAdmin();
        IntegrationConfiguration::create([
            'organization_id' => $organization->id,
            'scope_key' => 'organization',
            'integration_key' => 'email',
            'mode' => 'simulation',
            'enabled' => true,
            'settings' => ['credentials' => [], 'simulation_scenario' => 'retry'],
        ]);

        $this->actingAs($admin)->post(route('organization.integrations.test', [$organization->slug, 'email']))
            ->assertRedirect(route('organization.integrations.index', $organization->slug));
        $firstAttempt = IntegrationExecution::where('organization_id', $organization->id)->firstOrFail();
        $this->assertSame('retry', $firstAttempt->status);
        $this->assertTrue($firstAttempt->retryable);

        $retryUrl = route('organization.integrations.retry', [$organization->slug, 'email', $firstAttempt->id]);
        $this->post($retryUrl)->assertRedirect(route('organization.integrations.index', $organization->slug))
            ->assertSessionHas('status', 'Synthetic retry completed without an external request.');
        $retry = IntegrationExecution::where('organization_id', $organization->id)->where('id', '!=', $firstAttempt->id)->firstOrFail();
        $this->assertSame('simulated', $retry->status);
        $this->assertSame(2, $retry->attempt_count);
        $this->assertSame('retried', $firstAttempt->fresh()->status);
        $this->post($retryUrl)->assertStatus(409);
        $this->assertDatabaseHas('security_audit_logs', [
            'organization_id' => $organization->id,
            'action' => 'integration.execution_retried',
        ]);
    }

    public function test_clinic_scope_cannot_cross_organization_boundary(): void
    {
        [$organization, , $admin] = $this->makeAdmin();
        [$otherOrganization] = $this->makeAdmin('other-clinic');
        $foreignClinicId = $otherOrganization->clinics()->value('id');

        $this->actingAs($admin)->put(
            route('organization.integrations.update', [$organization->slug, 'email']),
            [
                'clinic_id' => $foreignClinicId,
                'mode' => 'simulation',
                'enabled' => '1',
            ],
        )->assertNotFound();

        $this->assertDatabaseMissing('integration_configurations', [
            'organization_id' => $organization->id,
            'clinic_id' => $foreignClinicId,
        ]);
    }

    public function test_clinic_configuration_overrides_organization_default_without_crossing_tenant(): void
    {
        [$organization] = $this->makeAdmin();
        $clinic = $organization->clinics()->firstOrFail();
        $organizationConfiguration = IntegrationConfiguration::create([
            'organization_id' => $organization->id,
            'scope_key' => 'organization',
            'integration_key' => 'email',
            'mode' => 'simulation',
            'enabled' => true,
            'settings' => ['credentials' => ['smtp_host' => 'org.example.test']],
        ]);
        $clinicConfiguration = IntegrationConfiguration::create([
            'organization_id' => $organization->id,
            'clinic_id' => $clinic->id,
            'scope_key' => 'clinic:'.$clinic->id,
            'integration_key' => 'email',
            'mode' => 'disabled',
            'enabled' => false,
            'settings' => ['credentials' => ['smtp_host' => 'clinic.example.test']],
        ]);

        $manager = app(IntegrationManager::class);
        $this->assertSame(
            $organizationConfiguration->id,
            $manager->configurationFor($organization, 'email')?->id,
        );
        $this->assertSame(
            $clinicConfiguration->id,
            $manager->configurationFor($organization, 'email', $clinic)?->id,
        );
    }

    private function makeAdmin(string $slug = 'integration-clinic'): array
    {
        $organization = Organization::create(['name' => 'Integration Clinic', 'slug' => $slug]);
        $organization->clinics()->create(['name' => 'Central Clinic', 'slug' => 'central']);
        $permission = Permission::firstOrCreate(
            ['key' => 'integrations.manage'],
            ['description' => 'Manage integrations'],
        );
        $role = Role::create([
            'organization_id' => $organization->id,
            'name' => 'Super Admin',
            'key' => 'super-admin',
        ]);
        $role->permissions()->attach($permission);
        $user = User::factory()->create();
        $organization->users()->attach($user, [
            'role_id' => $role->id,
            'is_active' => true,
        ]);

        return [$organization, $role, $user];
    }
}
