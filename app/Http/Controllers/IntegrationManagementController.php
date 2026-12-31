<?php

namespace App\Http\Controllers;

use App\Models\IntegrationExecution;
use App\Models\Organization;
use App\Services\IntegrationManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class IntegrationManagementController extends Controller
{
    public function index(Request $request, Organization $organization, IntegrationManager $manager): View
    {
        $clinic = $this->selectedClinic($request, $organization);
        $providers = $manager->catalog();
        $configurations = [];

        foreach ($providers as $key => $provider) {
            $configuration = $manager->configurationFor($organization, $key, $clinic);
            $stored = $configuration?->settings['credentials'] ?? [];
            $configurations[$key] = [
                'record' => $configuration,
                'configured_fields' => array_fill_keys(array_keys($stored), true),
                'is_inherited' => $clinic && $configuration && $configuration->clinic_id === null,
            ];
        }

        $executions = IntegrationExecution::query()
            ->where('organization_id', $organization->id)
            ->when($clinic, fn ($query) => $query->where('clinic_id', $clinic->id), fn ($query) => $query->whereNull('clinic_id'))
            ->with(['actor:id,name', 'clinic:id,name'])
            ->latest('id')
            ->limit(30)
            ->get();

        return view('organization.integrations', compact(
            'organization',
            'clinic',
            'providers',
            'configurations',
            'executions',
        ));
    }

    public function update(
        Request $request,
        Organization $organization,
        string $integrationKey,
        IntegrationManager $manager,
    ): RedirectResponse {
        $request->session()->flash('integration_tab', $integrationKey);
        $provider = $manager->catalog()[$integrationKey] ?? null;
        abort_unless($provider, 404);

        $fieldKeys = array_keys($provider['fields']);
        $rules = [
            'clinic_id' => ['nullable', 'integer'],
            'mode' => ['required', Rule::in(config('integrations.modes'))],
            'enabled' => ['sometimes', 'boolean'],
            'credentials' => ['sometimes', 'array:'.implode(',', $fieldKeys)],
            'clear_credentials' => ['sometimes', 'array'],
            'clear_credentials.*' => ['string', Rule::in($fieldKeys)],
            'simulation_scenario' => ['nullable', Rule::in(['success', 'pending', 'failure', 'retry'])],
            'live_confirmation' => ['nullable', 'string', 'max:40'],
        ];
        foreach ($provider['fields'] as $field => $definition) {
            $rules['credentials.'.$field] = ['nullable', 'string', 'max:4096'];
            if (($definition['type'] ?? null) === 'url') {
                $rules['credentials.'.$field][] = 'url';
                $rules['credentials.'.$field][] = 'starts_with:https://';
            } elseif (($definition['type'] ?? null) === 'email') {
                $rules['credentials.'.$field][] = 'email';
            } elseif (($definition['type'] ?? null) === 'number') {
                $rules['credentials.'.$field][] = 'integer';
                $rules['credentials.'.$field][] = 'between:1,65535';
            }
        }

        $data = $request->validate($rules);
        $clinic = $this->selectedClinic($request, $organization, $data['clinic_id'] ?? null);
        $manager->save(
            $organization,
            $integrationKey,
            $clinic,
            $data['mode'],
            (bool) ($data['enabled'] ?? false),
            $data['credentials'] ?? [],
            $data['clear_credentials'] ?? [],
            $data['simulation_scenario'] ?? 'success',
            $data['live_confirmation'] ?? null,
            $request->user(),
            $request->ip(),
        );

        return to_route('organization.integrations.index', array_filter([
            'organization' => $organization->slug,
            'clinic_id' => $clinic?->id,
        ]))->with('status', 'Integration settings saved. Secret values are encrypted and are never shown again.');
    }

    public function testConnection(
        Request $request,
        Organization $organization,
        string $integrationKey,
        IntegrationManager $manager,
    ): RedirectResponse {
        $request->session()->flash('integration_tab', $integrationKey);
        abort_unless(array_key_exists($integrationKey, $manager->catalog()), 404);
        $data = $request->validate(['clinic_id' => ['nullable', 'integer']]);
        $clinic = $this->selectedClinic($request, $organization, $data['clinic_id'] ?? null);
        $execution = $manager->testConnection(
            $organization,
            $integrationKey,
            $clinic,
            $request->user(),
            $request->ip(),
        );

        $message = match ($execution->status) {
            'simulated' => 'Simulation check succeeded. No external request or business transaction was made.',
            'disabled' => 'Integration is disabled. No external request was made.',
            'pending' => 'Synthetic operation is pending. No external request or business transaction was made.',
            'retry' => 'Synthetic transient failure recorded. A safe retry is available.',
            default => $execution->error_summary ?? 'Integration check failed. No external request was made.',
        };

        return to_route('organization.integrations.index', array_filter([
            'organization' => $organization->slug,
            'clinic_id' => $clinic?->id,
        ]))->with(in_array($execution->status, ['failed', 'retry'], true) ? 'integration_error' : 'status', $message);
    }

    public function retry(
        Request $request,
        Organization $organization,
        string $integrationKey,
        int $execution,
        IntegrationManager $manager,
    ): RedirectResponse {
        $request->session()->flash('integration_tab', 'activity');
        $result = $manager->retry(
            $organization,
            $integrationKey,
            $execution,
            $request->user(),
            $request->ip(),
        );

        return to_route('organization.integrations.index', array_filter([
            'organization' => $organization->slug,
            'clinic_id' => $result->clinic_id,
        ]))->with('status', 'Synthetic retry completed without an external request.');
    }

    private function selectedClinic(Request $request, Organization $organization, mixed $clinicId = null)
    {
        $clinicId ??= $request->query('clinic_id');
        if ($clinicId === null || $clinicId === '') {
            return null;
        }

        if (! filter_var($clinicId, FILTER_VALIDATE_INT)) {
            throw ValidationException::withMessages(['clinic_id' => 'Select a clinic in this organization.']);
        }

        return $organization->clinics()->whereKey((int) $clinicId)->firstOrFail();
    }
}
