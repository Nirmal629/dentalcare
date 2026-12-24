@extends('dashboard.layout')
@section('title', 'Lead details')
@section('heading', $lead->full_name)
@section('intro', $lead->reference.' · '.$lead->clinic->name)
@section('content')
@if(session('status'))<div class="workspace-success dashboard-alert" role="status">{{ session('status') }}</div>@endif
<div class="lead-detail-grid">
    <section class="dashboard-card lead-detail-card"><div class="dashboard-card-heading"><div><p class="eyebrow">Website enquiry</p><h2>Contact details</h2></div><span class="request-status status-{{ $lead->status }}">{{ ucfirst(str_replace('_', ' ', $lead->status)) }}</span></div>
        <div class="lead-detail-fields"><p><span>Phone</span><strong><a href="tel:{{ preg_replace('/[^0-9+]/', '', $lead->phone) }}">{{ $lead->phone }}</a></strong></p><p><span>Email</span><strong>@if($lead->email)<a href="mailto:{{ $lead->email }}">{{ $lead->email }}</a>@else Not provided @endif</strong></p><p><span>Clinic requested</span><strong>{{ $lead->clinic->name }}</strong></p><p><span>Source</span><strong>{{ $lead->source_url ?: 'Website contact page' }}</strong></p><p><span>Contact consent recorded</span><strong>{{ $lead->contact_consent_at->format('d M Y, H:i') }}</strong></p><div><span>Message</span><p>{{ $lead->message }}</p></div></div>
        @if($canManageLeads && $assignees->isNotEmpty() && ($isSuperAdmin || !$lead->assigned_to))<form class="lead-assignment-panel" method="post" action="{{ route('organization.leads.assign', [$organization->slug, $lead->id]) }}">@csrf @method('put')<label for="lead-assignee">Assign to</label><select id="lead-assignee" name="assigned_to" required><option value="">Choose a Lead Executive</option>@foreach($assignees as $assignee)<option value="{{ $assignee->id }}" @selected((int) $lead->assigned_to === (int) $assignee->id)>{{ $assignee->name }}</option>@endforeach</select><button class="button button-secondary button-small" type="submit">Save assignment</button></form>@endif
    </section>
    <section class="dashboard-card lead-call-card"><div class="dashboard-card-heading"><div><p class="eyebrow">Caller follow-up</p><h2>Log a call</h2></div></div>
        @if($canManageLeads && ($lead->assigned_to === auth()->id() || $isSuperAdmin))
            <form class="workspace-form" method="post" action="{{ route('organization.leads.calls.store', [$organization->slug, $lead->id]) }}">@csrf
                <label for="outcome">Call outcome</label><select id="outcome" name="outcome" required><option value="">Choose outcome</option><option value="answered">Answered</option><option value="no_answer">No answer</option><option value="callback_requested">Callback requested</option><option value="appointment_booked">Appointment booked</option><option value="not_interested">Not interested</option><option value="wrong_number">Wrong number</option></select>
                <label for="selected_clinic_id">Clinic selected by caller</label><select id="selected_clinic_id" name="selected_clinic_id"><option value="">No clinic choice recorded</option>@foreach($clinics as $clinic)<option value="{{ $clinic->id }}" @selected((int) $lead->selected_clinic_id === (int) $clinic->id)>{{ $clinic->name }}</option>@endforeach</select>
                <label for="notes">Call notes</label><textarea id="notes" name="notes" rows="4" maxlength="2000" placeholder="Record the call outcome and agreed next step"></textarea>
                <button class="button button-primary" type="submit">Save call outcome</button>
            </form>
        @else<p class="admin-empty">Assign this enquiry to yourself before logging a call.</p>@endif
    </section>
</div>
<section class="dashboard-card admin-section lead-call-history"><div class="dashboard-card-heading"><div><p class="eyebrow">Activity</p><h2>Call history</h2></div><span class="admin-count">{{ $calls->count() }} calls</span></div>
    <div class="patient-history-list">@forelse($calls as $call)<article><div><strong>{{ $call->called_at->format('d M Y, H:i') }}</strong><small>{{ $call->actor->name }}</small></div><div><span>{{ ucfirst(str_replace('_', ' ', $call->outcome)) }}</span>@if($call->selectedClinic)<small>Clinic choice: {{ $call->selectedClinic->name }}</small>@endif @if($call->notes)<p>{{ $call->notes }}</p>@endif</div></article>@empty<p class="admin-empty">No calls have been logged yet.</p>@endforelse</div>
</section>
@endsection
