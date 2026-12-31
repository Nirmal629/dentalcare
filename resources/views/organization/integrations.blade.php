@extends('dashboard.layout')

@section('title', 'Integrations')
@section('heading', 'Integrations')
@section('intro', 'Provider settings for '.$organization->name)

@section('content')
@php
    $tabs = collect($providers)->mapWithKeys(fn ($provider, $providerKey) => [$providerKey => $provider['name']])->put('activity', 'Recent activity');
    $selected = session('integration_tab', request()->query('provider'));
    $selected = is_string($selected) && $tabs->has($selected) ? $selected : $tabs->keys()->first();
@endphp
<div class="provider-settings">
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

    <form class="provider-scope" method="get" action="{{ route('organization.integrations.index', $organization->slug) }}">
        <input type="hidden" name="provider" value="{{ $selected }}">
        <label for="integration-clinic">Settings for</label>
        <select id="integration-clinic" name="clinic_id">
                    <option value="">Organization-wide defaults</option>
                    @foreach ($organization->clinics()->orderBy('name')->get() as $availableClinic)
                        <option value="{{ $availableClinic->id }}" @selected($clinic?->id === $availableClinic->id)>{{ $availableClinic->name }}</option>
                    @endforeach
                </select>
        <button>Apply</button>
        <small>Simulation checks use saved settings and never contact providers.</small>
    </form>
    <div class="provider-layout">
    <nav class="provider-tabs" aria-label="Integration settings">
        @foreach($tabs as $tab => $name)
            <a id="tab-{{ $tab }}" href="{{ request()->fullUrlWithQuery(['provider'=>$tab]) }}" aria-controls="panel-{{ $tab }}" @if($selected === $tab) aria-current="page" @endif>{{ $name }}</a>
        @endforeach
    </nav>

    @foreach ($providers as $key => $provider)
        @php
            $entry = $configurations[$key];
            $configuration = $entry['record'];
            $configuredFields = $entry['configured_fields'];
            $localSimulationDefault = app()->environment('local', 'testing');
            $currentMode = $configuration?->mode ?? ($localSimulationDefault ? 'simulation' : 'disabled');
            $currentEnabled = $configuration?->enabled ?? $localSimulationDefault;
        @endphp
        <section class="provider-panel" id="panel-{{ $key }}" aria-labelledby="tab-{{ $key }}" @if($selected !== $key) hidden @endif>
            <div class="provider-heading">
                <div>
                    <p class="provider-category">{{ $provider['category'] }}</p>
                    <h2 id="integration-{{ $key }}">{{ $provider['name'] }}</h2>
                    <p>{{ $provider['description'] }}</p>
                    @if ($entry['is_inherited'])
                        <p>Using organization-wide settings for this clinic. Saving here creates a clinic-specific override.</p>
                    @endif
                </div>
                <span class="provider-status">{{ $currentEnabled ? ucfirst($currentMode).' enabled' : 'Disabled' }}</span>
            </div>

            <form method="post" action="{{ route('organization.integrations.update', [$organization->slug, $key]) }}" id="save-{{ $key }}" class="provider-form">
                @csrf
                @method('put')
                @if ($clinic)
                    <input type="hidden" name="clinic_id" value="{{ $clinic->id }}">
                @endif
                <div class="provider-options">
                <div class="provider-field">
                    <label for="{{ $key }}-mode">Mode</label>
                    <select id="{{ $key }}-mode" name="mode">
                        @foreach (config('integrations.modes') as $mode)
                            <option @disabled($mode === 'live' && !$provider['live_adapter_available']) value="{{ $mode }}" @selected($currentMode === $mode)>{{ ucfirst($mode) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="provider-field">
                    <label for="{{ $key }}-enabled">Activation</label>
                    <label class="provider-check">
                        <input id="{{ $key }}-enabled" type="checkbox" name="enabled" value="1" @checked($currentEnabled)>
                        Enabled
                    </label>
                </div>
                <div class="provider-field">
                    <label for="{{ $key }}-simulation-scenario">Simulation response</label>
                    <select id="{{ $key }}-simulation-scenario" name="simulation_scenario">
                        @foreach (['success' => 'Simulated success', 'pending' => 'Pending', 'failure' => 'Failure', 'retry' => 'Transient failure then retry'] as $scenario => $label)
                            <option value="{{ $scenario }}" @selected(data_get($configuration?->settings, 'simulation_scenario', 'success') === $scenario)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                </div>
                <h3>Credentials</h3>
                <p>Saved values are encrypted. Leave a field blank to keep its current value.</p>
                <div class="provider-fields">

                @foreach ($provider['fields'] as $field => $definition)
                    <div class="provider-field">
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

                            <label class="provider-check">
                                <input type="checkbox" name="clear_credentials[]" value="{{ $field }}">
                                Remove saved value
                            </label>
                        @endif
                    </div>
                @endforeach

                </div>
                @if ($currentMode === 'live' || $provider['live_adapter_available'])
                    <div class="cms-field cms-field-wide">
                        <label for="{{ $key }}-live-confirmation">Live activation confirmation</label>
                        <input id="{{ $key }}-live-confirmation" name="live_confirmation" type="text" value="" autocomplete="off" placeholder="Type ACTIVATE LIVE">
                    </div>
                @endif
            </form>
            <div class="provider-actions">
                <button class="provider-save" type="submit" form="save-{{ $key }}">Save settings</button>

            <form method="post" action="{{ route('organization.integrations.test', [$organization->slug, $key]) }}">
                @csrf
                @if ($clinic)
                    <input type="hidden" name="clinic_id" value="{{ $clinic->id }}">
                @endif
                <button class="provider-test" type="submit">
                    {{ $currentMode === 'simulation' ? 'Run simulation check' : 'Test configuration' }}
                </button>
            </form>
            @if(!$provider['live_adapter_available'])<small>Live mode unavailable</small>@endif
            </div>
        </section>
    @endforeach

    <section class="provider-panel" id="panel-activity" aria-labelledby="tab-activity" @if($selected !== 'activity') hidden @endif>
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
                                        <button class="provider-test" type="submit">Retry</button>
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
</div>
</div>
@endsection
