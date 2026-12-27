@extends('dashboard.layout')

@section('title', 'Integrations')
@section('heading', 'Integrations')
@section('intro', 'Manage provider configuration and safe test activity for '.$organization->name)

@section('content')
    @if (session('status'))
        <p role="status" class="form-success">{{ session('status') }}</p>
    @endif
    @if (session('integration_error'))
        <p role="alert" class="form-error">{{ session('integration_error') }}</p>
    @endif
    @if ($errors->any())
        <div class="cms-form-errors" role="alert">
            <strong>Some integration settings need your attention.</strong>
            <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <section class="dashboard-card admin-section">
        <h2>Configuration scope</h2>
        <p>Secrets are encrypted at rest and never returned to the page. A clinic can override organization-wide settings.</p>
        <form method="get" action="{{ route('organization.integrations.index', $organization->slug) }}" class="cms-form-grid">
            <div class="cms-field">
                <label for="integration-clinic">Apply settings to</label>
                <select id="integration-clinic" name="clinic_id">
                    <option value="">Organization-wide defaults</option>
                    @foreach ($organization->clinics()->orderBy('name')->get() as $availableClinic)
                        <option value="{{ $availableClinic->id }}" @selected($clinic?->id === $availableClinic->id)>{{ $availableClinic->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="cms-field cms-field-actions"><button class="desk-primary" type="submit">Load scope</button></div>
        </form>
        <p><strong>Simulation safety:</strong> simulation checks run only in local/testing environments, are explicitly labeled, and never call a provider or create a payment, message, publication, or settlement.</p>
        <p><strong>Live safety:</strong> live activation is unavailable until a reviewed provider adapter is installed. Existing adapters remain fail-closed.</p>
    </section>

    @foreach ($providers as $key => $provider)
        @php
            $entry = $configurations[$key];
            $configuration = $entry['record'];
            $configuredFields = $entry['configured_fields'];
            $localSimulationDefault = app()->environment('local', 'testing');
            $currentMode = $configuration?->mode ?? ($localSimulationDefault ? 'simulation' : 'disabled');
            $currentEnabled = $configuration?->enabled ?? $localSimulationDefault;
        @endphp
        <section class="dashboard-card admin-section" aria-labelledby="integration-{{ $key }}">
            <div class="dashboard-card-heading">
                <div>
                    <p class="admin-card-intro">{{ $provider['category'] }}</p>
                    <h2 id="integration-{{ $key }}">{{ $provider['name'] }}</h2>
                    <p>{{ $provider['description'] }}</p>
                    @if ($configuration?->last_executed_at)
                        <p>Last activity: {{ $configuration->last_executed_at->format('Y-m-d H:i') }}
                            @if ($configuration->last_simulation_at)
                                · last simulation {{ $configuration->last_simulation_at->format('Y-m-d H:i') }}
                            @endif
                            @if ($configuration->last_success_at)
                                · last live success {{ $configuration->last_success_at->format('Y-m-d H:i') }}
                            @endif
                        </p>
                    @endif
                    @if ($entry['is_inherited'])
                        <p>Using organization-wide settings for this clinic. Saving here creates a clinic-specific override.</p>
                    @endif
                </div>
                <span class="status-pill">{{ $currentEnabled ? ucfirst($currentMode).' enabled' : 'Disabled' }}</span>
            </div>

            <form method="post" action="{{ route('organization.integrations.update', [$organization->slug, $key]) }}" class="cms-form-grid">
                @csrf
                @method('put')
                @if ($clinic)
                    <input type="hidden" name="clinic_id" value="{{ $clinic->id }}">
                @endif
                <div class="cms-field">
                    <label for="{{ $key }}-mode">Mode</label>
                    <select id="{{ $key }}-mode" name="mode">
                        @foreach (config('integrations.modes') as $mode)
                            <option value="{{ $mode }}" @selected($currentMode === $mode)>{{ ucfirst($mode) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="cms-field">
                    <label for="{{ $key }}-enabled">Activation</label>
                    <label class="cms-checkbox-label">
                        <input id="{{ $key }}-enabled" type="checkbox" name="enabled" value="1" @checked($currentEnabled)>
                        Enable this integration
                    </label>
                </div>
                <div class="cms-field">
                    <label for="{{ $key }}-simulation-scenario">Simulation response</label>
                    <select id="{{ $key }}-simulation-scenario" name="simulation_scenario">
                        @foreach (['success' => 'Simulated success', 'pending' => 'Pending', 'failure' => 'Failure', 'retry' => 'Transient failure then retry'] as $scenario => $label)
                            <option value="{{ $scenario }}" @selected(data_get($configuration?->settings, 'simulation_scenario', 'success') === $scenario)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <small>Used only for local/testing simulation checks. It never represents a real collection or delivery.</small>
                </div>

                @foreach ($provider['fields'] as $field => $definition)
                    <div class="cms-field">
                        <label for="{{ $key }}-{{ $field }}">{{ $definition['label'] }}</label>
                        <input
                            id="{{ $key }}-{{ $field }}"
                            name="credentials[{{ $field }}]"
                            type="{{ $definition['type'] ?? 'password' }}"
                            value=""
                            autocomplete="new-password"
                            maxlength="4096"
                            placeholder="{{ isset($configuredFields[$field]) ? 'Saved securely; leave blank to keep' : 'Not configured' }}"
                        >
                        @if (isset($configuredFields[$field]))
                            <small>A value is saved and encrypted. It is never displayed.</small>
                            <label class="cms-checkbox-label">
                                <input type="checkbox" name="clear_credentials[]" value="{{ $field }}">
                                Remove saved value
                            </label>
                        @endif
                    </div>
                @endforeach

                @if ($currentMode === 'live' || $provider['live_adapter_available'])
                    <div class="cms-field cms-field-wide">
                        <label for="{{ $key }}-live-confirmation">Live activation confirmation</label>
                        <input id="{{ $key }}-live-confirmation" name="live_confirmation" type="text" value="" autocomplete="off" placeholder="Type ACTIVATE LIVE">
                    </div>
                @endif
                <div class="cms-field cms-field-wide">
                    <button class="desk-primary" type="submit">Save {{ $provider['name'] }} settings</button>
                </div>
            </form>

            <form method="post" action="{{ route('organization.integrations.test', [$organization->slug, $key]) }}">
                @csrf
                @if ($clinic)
                    <input type="hidden" name="clinic_id" value="{{ $clinic->id }}">
                @endif
                <button class="cms-secondary-button" type="submit">
                    {{ $currentMode === 'simulation' ? 'Run simulation check' : 'Test configuration' }}
                </button>
            </form>
        </section>
    @endforeach

    <section class="dashboard-card admin-section">
        <h2>Recent integration activity</h2>
        <div class="audit-table-wrap">
            <table class="audit-table admin-table">
                <thead>
                    <tr><th>Time</th><th>Integration</th><th>Operation</th><th>Mode</th><th>Result</th><th>Reference</th><th>Actor</th><th>Action</th></tr>
                </thead>
                <tbody>
                    @forelse ($executions as $execution)
                        <tr>
                            <td>{{ $execution->created_at?->format('Y-m-d H:i:s') }}</td>
                            <td>{{ $providers[$execution->integration_key]['name'] ?? $execution->integration_key }}</td>
                            <td>{{ str_replace('_', ' ', ucfirst($execution->operation)) }}</td>
                            <td>{{ ucfirst($execution->mode) }}{{ $execution->is_simulated ? ' · simulated' : '' }}</td>
                            <td>{{ ucfirst($execution->status) }}{{ $execution->error_summary ? ': '.$execution->error_summary : '' }}</td>
                            <td>{{ $execution->execution_reference ?? '—' }}</td>
                            <td>{{ $execution->actor?->name ?? 'System' }}</td>
                            @if ($execution->retryable)
                                <td>
                                    <form method="post" action="{{ route('organization.integrations.retry', [$organization->slug, $execution->integration_key, $execution->id]) }}">
                                        @csrf
                                        @if ($clinic)
                                            <input type="hidden" name="clinic_id" value="{{ $clinic->id }}">
                                        @endif
                                        <button class="cms-secondary-button" type="submit">Retry</button>
                                    </form>
                                </td>
                            @else
                                <td>—</td>
                            @endif
                        </tr>
                    @empty
                        <tr><td colspan="8">No integration activity in this scope.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
