@extends('dashboard.layout')
@section('title', 'Patient profile')
@section('heading', $patient->full_name)
@section('intro', $patient->patient_number.' · '.$patient->clinic->name)
@section('content')
@if(session('status'))<div class="workspace-success dashboard-alert" role="status">{{ session('status') }}</div>@endif
<div class="patient-profile-grid">
    <section class="dashboard-card patient-profile-card"><div class="dashboard-card-heading"><div><p class="eyebrow">Contact details</p><h2>Profile</h2></div><span class="request-status status-{{ $patient->status }}">{{ ucfirst($patient->status) }}</span></div>
        @if($canManagePatients)<form method="post" action="{{ route('organization.patients.update', [$organization->slug, $patient->id]) }}" class="workspace-form">@csrf @method('put')<label for="full_name">Patient name</label><input id="full_name" name="full_name" value="{{ old('full_name', $patient->full_name) }}" maxlength="160" required><label for="phone">Phone</label><input id="phone" name="phone" type="tel" value="{{ old('phone', $patient->phone) }}" maxlength="32" required><label for="email">Email</label><input id="email" name="email" type="email" value="{{ old('email', $patient->email) }}" maxlength="255"><button class="button button-secondary button-small" type="submit">Save profile</button></form>
        @else<div class="patient-contact-details"><p><span>Phone</span><strong>{{ $patient->phone }}</strong></p><p><span>Email</span><strong>{{ $patient->email ?? 'Not provided' }}</strong></p></div>@endif
    </section>
    <section class="dashboard-card patient-history-card"><div class="dashboard-card-heading"><div><p class="eyebrow">Visit history</p><h2>Appointments and care</h2></div><span class="admin-count">{{ $appointments->total() }} visits</span></div>
        <div class="patient-history-list">@forelse($appointments as $appointment)<article><div><strong>{{ $appointment->preferred_date->format('d M Y') }}</strong><small>{{ $appointment->clinic->name }} · {{ $appointment->reference }}</small></div><div><span>{{ $appointment->service_key ? (config('pages.services.'.$appointment->service_key.'.nav_title') ?? $appointment->service_key) : ($appointment->request_type === 'follow_up' ? 'Follow-up visit' : 'Dental visit') }}</span><small>{{ $appointment->doctor?->name ?? 'Doctor not assigned' }}</small></div><span class="request-status status-{{ $appointment->status }}">{{ ucfirst($appointment->status) }}</span></article>@empty<p class="admin-empty">No appointments are linked to this profile yet.</p>@endforelse</div>{{ $appointments->links() }}
    </section>
</div>
@endsection
