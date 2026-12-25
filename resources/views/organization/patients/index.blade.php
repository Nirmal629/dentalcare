@extends('dashboard.layout')
@section('title', 'Patients')
@section('heading', 'Patients')
@section('intro', $organization->name)
@section('content')
@if(session('status'))<div class="workspace-success dashboard-alert" role="status">{{ session('status') }}</div>@endif
<section class="directory-panel">
<div class="directory-summary"><span>Total <strong>{{ $patients->total() }}</strong></span><span>Showing <strong>{{ $patients->count() }}</strong></span><span>Appointments <strong>{{ $patients->sum('appointment_requests_count') }}</strong></span></div>
<div class="directory-toolbar"><form id="patient-search-form" method="get" action="{{ route('organization.patients.index', $organization->slug) }}"><input id="patient-search" name="q" type="search" value="{{ request('q') }}" maxlength="160" placeholder="Search name, patient ID, phone or email" aria-label="Search patients"><select name="per_page" onchange="this.form.submit()" aria-label="Rows per page"><option value="25" @selected(request('per_page', 25)==25)>25 rows</option><option value="50" @selected(request('per_page', 50)==50)>50 rows</option><option value="100" @selected(request('per_page', 100)==100)>100 rows</option></select><button class="desk-primary" type="submit">Search</button></form>@if($canManagePatients)<a class="desk-primary" href="{{ route('organization.patients.create', $organization->slug) }}">+ Add patient</a>@endif</div>
<div class="desk-scroll"><table class="directory-table"><thead><tr><th>Patient</th><th>Patient ID</th><th>Clinic</th><th>Contact</th><th>Appointments</th><th>Status</th><th></th></tr></thead><tbody>
@forelse($patients as $patient)<tr><td><strong>{{ $patient->full_name }}</strong><small>{{ $patient->patient_number }}</small></td><td>{{ $patient->patient_number }}</td><td>{{ $patient->clinic->name }}</td><td>{{ $patient->phone }}<small>{{ $patient->email ?? 'No email' }}</small></td><td>{{ $patient->appointment_requests_count }}</td><td><span class="request-status status-{{ $patient->status }}">{{ ucfirst($patient->status) }}</span></td><td><a class="button button-small button-quiet" href="{{ route('organization.patients.show', [$organization->slug, $patient->id]) }}">Open profile</a></td></tr>@empty<tr><td colspan="7" class="admin-empty">No patient profiles found. Profiles are created when an authorized staff member confirms an appointment or from Add patient.</td></tr>@endforelse
</tbody></table></div><footer class="directory-footer"><span>Showing {{ $patients->firstItem() ?? 0 }}–{{ $patients->lastItem() ?? 0 }} of {{ $patients->total() }}</span>{{ $patients->links('pagination::simple-default') }}</footer>
</section>
@endsection
