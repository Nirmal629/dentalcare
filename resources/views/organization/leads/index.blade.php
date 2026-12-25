@extends('dashboard.layout')
@section('title', 'Lead queue')
@section('heading', 'Website enquiries')
@section('intro', 'Review consented enquiries, assign a caller and keep follow-up outcomes in one place.')
@section('content')
@if($errors->any())<p role="alert" class="dashboard-alert">{{ $errors->first() }}</p>@endif
@if($routingClinics->isNotEmpty())
<details class="dashboard-card admin-section" @if($errors->any()) open @endif>
    <summary><strong>Automatic caller assignment</strong></summary>
    <p>New enquiries go to the primary caller, then to the backup if the primary loses access. Leave both blank to use the shared queue.</p>
    @foreach($routingClinics as $clinic)
        <form class="lead-assign-form" method="post" action="{{ route('organization.leads.routing', [$organization->slug, $clinic->id]) }}">
            @csrf @method('put')
            <strong>{{ $clinic->name }}</strong>
            @foreach(['primary', 'backup'] as $position => $field)
                <label>{{ ucfirst($field) }}
                    <select name="{{ $field }}">
                        <option value="">None</option>
                        @foreach($assignees as $person)
                            @continue($person->pivot->clinic_id && $person->pivot->clinic_id != $clinic->id)
                            <option value="{{ $person->id }}" @selected(data_get($organization->settings, "lead_routing.$clinic->id.$position") == $person->id)>{{ $person->name }}</option>
                        @endforeach
                    </select>
                </label>
            @endforeach
            <button class="button button-small" type="submit">Save preferences</button>
        </form>
    @endforeach
</details>
@endif
@if(session('status'))<div class="workspace-success dashboard-alert" role="status">{{ session('status') }}</div>@endif
<section class="dashboard-card admin-section"><div class="dashboard-card-heading"><div><p class="eyebrow">Lead operations</p><h2>Enquiry queue</h2></div><span class="admin-count">{{ $leads->total() }} records</span></div><form class="listing-toolbar" method="get"><label>Rows <select name="per_page" onchange="this.form.submit()"><option value="25" @selected(request('per_page', 25)==25)>25</option><option value="50" @selected(request('per_page')==50)>50</option><option value="100" @selected(request('per_page')==100)>100</option></select></label></form>
    <div class="audit-table-wrap"><table class="audit-table admin-table lead-table"><thead><tr><th>Enquiry</th><th>Contact</th><th>Source</th><th>Clinic</th><th>Assigned caller</th><th>Status</th><th></th></tr></thead><tbody>
        @forelse($leads as $lead)<tr><td><strong>{{ $lead->full_name }}</strong><small>{{ $lead->reference }} · {{ $lead->created_at->format('d M Y, H:i') }}</small></td><td>{{ $lead->phone }}<small>{{ $lead->email ?? 'No email' }}</small></td><td><span class="lead-source">{{ $lead->source }}</span><small>{{ $lead->source_url ?: 'Website contact page' }}</small></td><td>{{ $lead->clinic->name }}@if($lead->selectedClinic)<small>Caller selected: {{ $lead->selectedClinic->name }}</small>@endif</td><td>{{ $lead->assignee?->name ?? 'Unassigned' }}
            @if($canManageLeads && $assignees->isNotEmpty() && ($isSuperAdmin || !$lead->assigned_to))<form class="lead-assign-form" method="post" action="{{ route('organization.leads.assign', [$organization->slug, $lead->id]) }}">@csrf @method('put')<label class="sr-only" for="assignee-{{ $lead->id }}">Assign {{ $lead->full_name }}</label><select id="assignee-{{ $lead->id }}" name="assigned_to" required><option value="">Assign caller</option>@foreach($assignees as $assignee)<option value="{{ $assignee->id }}" @selected((int) $lead->assigned_to === (int) $assignee->id)>{{ $assignee->name }}</option>@endforeach</select><button class="button button-small button-secondary" type="submit">Assign</button></form>@endif
        </td><td><span class="request-status status-{{ $lead->status }}">{{ ucfirst(str_replace('_', ' ', $lead->status)) }}</span></td><td><a class="button button-small button-quiet" href="{{ route('organization.leads.show', [$organization->slug, $lead->id]) }}">Open</a></td></tr>
        @empty<tr><td colspan="7" class="admin-empty">No enquiries are waiting. Website submissions will appear here after the visitor gives contact consent.</td></tr>@endforelse
    </tbody></table></div>{{ $leads->links() }}
</section>
@endsection
