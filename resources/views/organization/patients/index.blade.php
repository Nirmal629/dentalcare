@extends('dashboard.layout')
@section('title', 'Patients')
@section('heading', 'Patient directory')
@section('intro', 'Find patient profiles and review clinic-scoped appointment history.')
@section('content')
@if(session('status'))<div class="workspace-success dashboard-alert" role="status">{{ session('status') }}</div>@endif
<section class="dashboard-card admin-section">
    <div class="dashboard-card-heading"><div><p class="eyebrow">Patient records</p><h2>Directory</h2></div>@if($canManagePatients)<a class="button button-primary button-small" href="{{ route('organization.patients.create', $organization->slug) }}">Add patient</a>@endif</div>
    <form id="patient-search-form" method="get" action="{{ route('organization.patients.index', $organization->slug) }}" class="patient-search-form"><label for="patient-search">Search by name, number, phone or email</label><div><input id="patient-search" name="q" type="search" value="{{ request('q') }}" maxlength="160"><button class="button button-secondary button-small" type="submit">Search</button></div></form><div class="listing-toolbar"><span>{{ $patients->total() }} records</span><label>Rows <select name="per_page" form="patient-search-form" onchange="this.form.submit()"><option value="25" @selected(request('per_page', 25)==25)>25</option><option value="50" @selected(request('per_page')==50)>50</option><option value="100" @selected(request('per_page')==100)>100</option></select></label></div>
    <div class="audit-table-wrap"><table class="audit-table admin-table"><thead><tr><th>Patient</th><th>Clinic</th><th>Contact</th><th>Appointments</th><th>Status</th><th></th></tr></thead><tbody>
        @forelse($patients as $patient)<tr><td><strong>{{ $patient->full_name }}</strong><small>{{ $patient->patient_number }}</small></td><td>{{ $patient->clinic->name }}</td><td>{{ $patient->phone }}<small>{{ $patient->email ?? 'No email' }}</small></td><td>{{ $patient->appointment_requests_count }}</td><td><span class="request-status status-{{ $patient->status }}">{{ ucfirst($patient->status) }}</span></td><td><a class="button button-small button-quiet" href="{{ route('organization.patients.show', [$organization->slug, $patient->id]) }}">Open profile</a></td></tr>
        @empty<tr><td colspan="6" class="admin-empty">No patient profiles found. Profiles are created when an authorized staff member confirms an appointment or from Add patient.</td></tr>@endforelse
    </tbody></table></div>{{ $patients->links() }}
</section>
@endsection
