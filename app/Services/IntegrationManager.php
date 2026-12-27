<?php

namespace App\Services;

use App\Models\Clinic;
use App\Models\IntegrationConfiguration;
use App\Models\IntegrationExecution;
use App\Models\Organization;
use App\Models\SecurityAuditLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class IntegrationManager
{
    public function catalog(): array
    {
        return config('integrations.providers', []);
    }

    public function configurationFor(Organization $organization, string $key, ?Clinic $clinic = null): ?IntegrationConfiguration
    {
        $this->assertProviderAndScope($organization, $key, $clinic);

        if ($clinic) {
            $clinicConfiguration = IntegrationConfiguration::query()
                ->where('organization_id', $organization->id)
                ->where('scope_key', $this->clinicScopeKey($clinic))
                ->where('integration_key', $key)
                ->first();
            if ($clinicConfiguration) {
                return $clinicConfiguration;
            }
        }

        return IntegrationConfiguration::query()
            ->where('organization_id', $organization->id)
            ->where('scope_key', 'organization')
            ->where('integration_key', $key)
            ->first();
    }

    public function simulationEnabledFor(Organization $organization, string $key, ?Clinic $clinic = null): bool
    {
        $configuration = $this->configurationFor($organization, $key, $clinic);

        return app()->environment('local', 'testing')
            && ($configuration?->mode ?? 'simulation') === 'simulation'
            && ($configuration?->enabled ?? true);
    }

    public function simulationScenarioFor(Organization $organization, string $key, ?Clinic $clinic = null): string
    {
        $configuration = $this->configurationFor($organization, $key, $clinic);
        $scenario = data_get($configuration?->settings, 'simulation_scenario', 'success');

        return in_array($scenario, ['success', 'pending', 'failure', 'retry'], true) ? $scenario : 'success';
    }

    public function simulateOperation(
        Organization $organization,
        string $key,
        ?Clinic $clinic,
        string $operation,
        string $outcome,
        ?User $actor,
        ?string $ipAddress,
        int $attemptCount = 1,
    ): IntegrationExecution {
        $this->assertProviderAndScope($organization, $key, $clinic);
        if (! $this->simulationEnabledFor($organization, $key, $clinic)) {
            throw ValidationException::withMessages([
                'integration' => 'This integration is not enabled for simulation in the current environment.',
            ]);
        }
        if (! in_array($outcome, ['success', 'pending', 'failure'], true)) {
            throw ValidationException::withMessages(['outcome' => 'Select a supported simulation outcome.']);
        }

        $configuration = $this->configurationFor($organization, $key, $clinic);
        $scope = $clinic ? $this->clinicScopeKey($clinic) : 'organization';
        $reference = 'sim-'.Str::lower(Str::random(24));
        $status = match ($outcome) {
            'success' => 'simulated',
            'pending' => 'pending',
            default => 'failed',
        };
        $message = match ($outcome) {
            'success' => 'Synthetic operation succeeded. No external request was made.',
            'pending' => 'Synthetic operation is pending. No external request was made.',
            default => 'Synthetic operation failed. No external request was made.',
        };
        $now = now();

        $execution = IntegrationExecution::create([
            'integration_configuration_id' => $configuration?->id,
            'organization_id' => $organization->id,
            'clinic_id' => $clinic?->id,
            'actor_user_id' => $actor?->id,
            'integration_key' => $key,
            'operation' => $operation,
            'mode' => 'simulation',
            'status' => $status,
            'is_simulated' => true,
            'retryable' => false,
            'execution_reference' => $reference,
            'attempt_count' => max(1, $attemptCount),
            'request_metadata' => ['operation' => $operation, 'scope' => $scope],
            'response_metadata' => [
                'external_request_made' => false,
                'simulated' => true,
                'scenario' => $outcome,
                'message' => $message,
                'reference' => $reference,
            ],
            'error_summary' => $outcome === 'failure' ? 'Synthetic operation failure.' : null,
            'started_at' => $now,
            'completed_at' => $now,
        ]);

        if ($configuration) {
            $configuration->forceFill([
                'last_executed_at' => $now,
                'last_simulation_at' => $now,
                'last_failure_at' => $outcome === 'failure' ? $now : $configuration->last_failure_at,
            ])->save();
        }

        SecurityAuditLog::create([
            'organization_id' => $organization->id,
            'actor_user_id' => $actor?->id,
            'action' => 'integration.operation_simulated',
            'subject_type' => 'IntegrationExecution',
            'subject_id' => (string) $execution->id,
            'metadata' => [
                'integration' => $key,
                'operation' => $operation,
                'status' => $status,
                'simulated' => true,
                'external_request_made' => false,
            ],
            'ip_address' => $ipAddress,
        ]);

        return $execution;
    }

    public function save(
        Organization $organization,
        string $key,
        ?Clinic $clinic,
        string $mode,
        bool $enabled,
        array $credentials,
        array $clearCredentials,
        string $simulationScenario,
        ?string $liveConfirmation,
        User $actor,
        ?string $ipAddress,
    ): IntegrationConfiguration {
        $provider = $this->assertProviderAndScope($organization, $key, $clinic);
        $this->assertMode($mode);
        $existing = $this->configurationFor($organization, $key, $clinic);
        $settings = $existing?->settings ?? [];
        $storedCredentials = $settings['credentials'] ?? [];
        foreach ($clearCredentials as $field) {
            unset($storedCredentials[$field]);
        }
        foreach ($credentials as $field => $value) {
            if (array_key_exists($field, $provider['fields']) && $value !== null && $value !== '') {
                $storedCredentials[$field] = $value;
            }
        }

        if ($mode === 'disabled') {
            $enabled = false;
        }
        if ($mode === 'live' && $enabled) {
            if (! $provider['live_adapter_available']) {
                throw ValidationException::withMessages([
                    'mode' => 'Live mode cannot be activated until a reviewed live provider adapter is installed.',
                ]);
            }
            if ($liveConfirmation !== 'ACTIVATE LIVE') {
                throw ValidationException::withMessages([
                    'live_confirmation' => 'Type ACTIVATE LIVE to explicitly enable a live integration.',
                ]);
            }
            $missing = array_filter($provider['required_for_live'], fn (string $field) => blank($storedCredentials[$field] ?? null));
            if ($missing) {
                throw ValidationException::withMessages([
                    'credentials' => 'Live activation requires all provider credentials.',
                ]);
            }
        }

        $scopeKey = $clinic ? $this->clinicScopeKey($clinic) : 'organization';

        return DB::transaction(function () use (
            $organization,
            $key,
            $clinic,
            $scopeKey,
            $mode,
            $enabled,
            $storedCredentials,
            $simulationScenario,
            $actor,
            $ipAddress,
        ): IntegrationConfiguration {
            Organization::query()->whereKey($organization->id)->lockForUpdate()->firstOrFail();
            $configuration = IntegrationConfiguration::query()
                ->where('organization_id', $organization->id)
                ->where('scope_key', $scopeKey)
                ->where('integration_key', $key)
                ->lockForUpdate()
                ->first();

            if (! $configuration) {
                $configuration = new IntegrationConfiguration([
                    'organization_id' => $organization->id,
                    'clinic_id' => $clinic?->id,
                    'scope_key' => $scopeKey,
                    'integration_key' => $key,
                    'created_by' => $actor->id,
                ]);
            }

            $configuration->fill([
                'mode' => $mode,
                'enabled' => $enabled,
                'settings' => [
                    'credentials' => $storedCredentials,
                    'simulation_scenario' => $simulationScenario,
                ],
                'updated_by' => $actor->id,
            ])->save();

            SecurityAuditLog::create([
                'organization_id' => $organization->id,
                'actor_user_id' => $actor->id,
                'action' => 'integration.configuration_updated',
                'subject_type' => 'IntegrationConfiguration',
                'subject_id' => (string) $configuration->id,
                'metadata' => [
                    'integration' => $key,
                    'scope' => $scopeKey,
                    'mode' => $mode,
                    'enabled' => $enabled,
                    'configured_fields' => array_keys($storedCredentials),
                ],
                'ip_address' => $ipAddress,
            ]);

            return $configuration;
        }, 3);
    }

    public function testConnection(
        Organization $organization,
        string $key,
        ?Clinic $clinic,
        User $actor,
        ?string $ipAddress,
    ): IntegrationExecution {
        $this->assertProviderAndScope($organization, $key, $clinic);
        $configuration = $this->configurationFor($organization, $key, $clinic);
        $localSimulationDefault = app()->environment('local', 'testing');
        $mode = $configuration?->mode ?? ($localSimulationDefault ? 'simulation' : 'disabled');
        $enabled = $configuration?->enabled ?? $localSimulationDefault;
        $startedAt = now();
        $status = 'failed';
        $error = null;
        $reference = null;
        $simulated = false;
        $retryable = false;
        $response = ['external_request_made' => false];

        if (! $enabled || $mode === 'disabled') {
            $status = 'disabled';
            $response['message'] = 'Integration is disabled; no external request was made.';
        } elseif ($mode === 'simulation') {
            if (app()->environment('local', 'testing')) {
                $simulated = true;
                $reference = 'sim-'.Str::lower(Str::random(24));
                $scenario = data_get($configuration?->settings, 'simulation_scenario', 'success');
                [$status, $error, $retryable, $message] = match ($scenario) {
                    'pending' => ['pending', null, false, 'Synthetic operation is pending. No external request was made.'],
                    'failure' => ['failed', 'Synthetic provider failure.', false, 'Synthetic operation failed. No external request was made.'],
                    'retry' => ['retry', 'Synthetic transient failure; a safe retry is available.', true, 'Synthetic operation is retryable. No external request was made.'],
                    default => ['simulated', null, false, 'Synthetic connection check succeeded. No external request was made.'],
                };
                $response += ['simulated' => true, 'message' => $message, 'reference' => $reference];
            } else {
                $error = 'Simulation is available only in local and testing environments.';
                $response['message'] = $error;
            }
        } else {
            $error = 'Live provider adapter is not implemented. No external request was made.';
            $response['message'] = $error;
        }

        $execution = IntegrationExecution::create([
            'integration_configuration_id' => $configuration?->id,
            'organization_id' => $organization->id,
            'clinic_id' => $clinic?->id,
            'actor_user_id' => $actor->id,
            'integration_key' => $key,
            'operation' => 'connection_test',
            'mode' => $mode,
            'status' => $status,
            'is_simulated' => $simulated,
            'retryable' => $retryable,
            'execution_reference' => $reference,
            'attempt_count' => $enabled ? 1 : 0,
            'request_metadata' => ['operation' => 'connection_test', 'scope' => $clinic ? $this->clinicScopeKey($clinic) : 'organization'],
            'response_metadata' => $response,
            'error_summary' => $error,
            'started_at' => $startedAt,
            'completed_at' => now(),
        ]);

        if ($configuration) {
            $configuration->forceFill([
                'last_executed_at' => now(),
                'last_simulation_at' => $simulated ? now() : $configuration->last_simulation_at,
                'last_failure_at' => in_array($status, ['failed', 'retry'], true) ? now() : $configuration->last_failure_at,
            ])->save();
        }

        SecurityAuditLog::create([
            'organization_id' => $organization->id,
            'actor_user_id' => $actor->id,
            'action' => 'integration.connection_tested',
            'subject_type' => 'IntegrationExecution',
            'subject_id' => (string) $execution->id,
            'metadata' => [
                'integration' => $key,
                'mode' => $mode,
                'status' => $status,
                'simulated' => $simulated,
                'external_request_made' => false,
            ],
            'ip_address' => $ipAddress,
        ]);

        return $execution;
    }

    public function retry(
        Organization $organization,
        string $key,
        int $executionId,
        User $actor,
        ?string $ipAddress,
    ): IntegrationExecution {
        $this->assertProviderAndScope($organization, $key, null);
        if (! app()->environment('local', 'testing')) {
            throw ValidationException::withMessages(['execution' => 'Simulated retries are only available in local and testing environments.']);
        }

        return DB::transaction(function () use ($organization, $key, $executionId, $actor, $ipAddress): IntegrationExecution {
            $source = IntegrationExecution::query()
                ->where('organization_id', $organization->id)
                ->where('integration_key', $key)
                ->lockForUpdate()
                ->findOrFail($executionId);
            abort_unless($source->is_simulated && $source->mode === 'simulation' && $source->status === 'retry' && $source->retryable, 409);

            $configuration = IntegrationConfiguration::query()
                ->where('organization_id', $organization->id)
                ->whereKey($source->integration_configuration_id)
                ->lockForUpdate()
                ->firstOrFail();
            abort_unless($configuration->enabled && $configuration->mode === 'simulation', 409);

            $startedAt = now();
            $reference = 'sim-'.Str::lower(Str::random(24));
            $execution = IntegrationExecution::create([
                'integration_configuration_id' => $configuration->id,
                'organization_id' => $organization->id,
                'clinic_id' => $source->clinic_id,
                'actor_user_id' => $actor->id,
                'integration_key' => $key,
                'operation' => $source->operation,
                'mode' => 'simulation',
                'status' => 'simulated',
                'is_simulated' => true,
                'retryable' => false,
                'execution_reference' => $reference,
                'attempt_count' => $source->attempt_count + 1,
                'request_metadata' => ['operation' => $source->operation, 'retry_of' => $source->id],
                'response_metadata' => [
                    'external_request_made' => false,
                    'simulated' => true,
                    'message' => 'Synthetic retry succeeded. No external request was made.',
                    'reference' => $reference,
                    'retry_of' => $source->id,
                ],
                'started_at' => $startedAt,
                'completed_at' => now(),
            ]);

            $source->forceFill(['status' => 'retried', 'retryable' => false])->save();
            $configuration->forceFill([
                'last_executed_at' => now(),
                'last_simulation_at' => now(),
            ])->save();
            SecurityAuditLog::create([
                'organization_id' => $organization->id,
                'actor_user_id' => $actor->id,
                'action' => 'integration.execution_retried',
                'subject_type' => 'IntegrationExecution',
                'subject_id' => (string) $execution->id,
                'metadata' => ['integration' => $key, 'retry_of' => $source->id, 'simulated' => true],
                'ip_address' => $ipAddress,
            ]);

            return $execution;
        }, 3);
    }

    private function assertProviderAndScope(Organization $organization, string $key, ?Clinic $clinic): array
    {
        $provider = $this->catalog()[$key] ?? null;
        abort_unless($provider, 404);
        if ($clinic) {
            abort_unless((int) $clinic->organization_id === (int) $organization->id, 404);
        }

        return $provider;
    }

    private function assertMode(string $mode): void
    {
        if (! in_array($mode, config('integrations.modes', []), true)) {
            throw ValidationException::withMessages(['mode' => 'Select a supported integration mode.']);
        }
    }

    private function clinicScopeKey(Clinic $clinic): string
    {
        return 'clinic:'.$clinic->id;
    }
}
