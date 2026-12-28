@extends('dashboard.layout')
@section('title', 'Appointment requests')
@section('heading', 'Appointment requests')
@section('intro', 'Review preferred times, assign a doctor, and confirm directly with the patient.')
@section('content')
@if(session('status'))<div class="workspace-success dashboard-alert" role="status">{{ session('status') }}</div>@endif
@if($errors->any())<div class="workspace-error dashboard-alert" role="alert">{{ $errors->first() }}</div>@endif
<div class="dashboard-metrics admin-metrics admin-metrics-four">
    <article><span>Total requests</span><strong>{{ $counts['total'] }}</strong><small>In your authorized scope</small></article>
    <article><span>Needs review</span><strong>{{ $counts['pending'] }}</strong><small>Awaiting a decision</small></article>
    <article><span>Confirmed</span><strong>{{ $counts['confirmed'] }}</strong><small>Ready for patient arrival</small></article>
    <article><span>Checked in</span><strong>{{ $counts['present'] }}</strong><small>Waiting for a doctor</small></article>
</div>
<section class="dashboard-card admin-section">
    <div class="dashboard-card-heading"><div><p class="eyebrow">Patient journey</p><h2>Requests</h2></div><span class="admin-count">{{ $requests->total() }} records</span></div>
    <div class="audit-table-wrap"><table class="audit-table admin-table appointment-admin-table"><thead><tr><th>Patient</th><th>Contact</th><th>Clinic</th><th>Service</th><th>Preferred time</th><th>Doctor</th><th>Status / action</th></tr></thead><tbody>
    @forelse($requests as $item)
        <tr>
            <td><strong>{{ $item->patient_name }}</strong><small>{{ $item->reference }} · {{ $item->request_type === 'follow_up' ? 'Follow-up' : 'New request' }}</small>
                @if($item->patient_id && auth()->user()->hasPermissionInOrganization('patients.view', $organization->id))<small><a href="{{ route('organization.patients.show', [$organization->slug, $item->patient_id]) }}">Profile {{ $item->patient?->patient_number }}</a></small>@endif
            </td>
            <td>{{ $item->patient_phone }}<small>{{ $item->patient_email ?? 'No email provided' }}</small></td>
            <td>{{ $item->clinic->name }}</td>
            <td>{{ $item->service_key ? (config('pages.services.'.$item->service_key.'.nav_title') ?? $item->service_key) : 'Not selected' }}</td>
            <td>{{ $item->preferred_date->format('d M Y') }}<small>{{ substr($item->preferred_time, 0, 5) }}</small></td>
            <td>{{ $item->doctor?->name ?? 'Not assigned' }}</td>
            <td>
                <span class="request-status status-{{ $item->status }}">{{ $item->status === 'present' ? 'Checked in' : ucfirst($item->status) }}</span>
                @if($item->status === 'pending')
                    <form class="appointment-action-form" method="post" action="{{ route('organization.appointments.update', [$organization->slug, $item->id]) }}">
                        @csrf @method('put')
                        <label class="sr-only" for="doctor-{{ $item->id }}">Assign doctor for {{ $item->patient_name }}</label>
                        <select id="doctor-{{ $item->id }}" name="doctor_user_id" required><option value="">Assign doctor</option>@foreach($doctors as $doctor)<option value="{{ $doctor->id }}" @selected($item->doctor_user_id === $doctor->id)>{{ $doctor->name }}</option>@endforeach</select>
                        @if($canManagePatients)
                            <label class="sr-only" for="patient-number-{{ $item->id }}">Existing patient number</label>
                            <input id="patient-number-{{ $item->id }}" name="patient_number" placeholder="{{ $item->patient_id ? 'Keep linked profile' : 'Existing patient no. (optional)' }}" maxlength="24" autocomplete="off">
                        @endif
                        <div><button class="button button-small button-primary" name="status" value="confirmed" type="submit" @disabled($doctors->isEmpty())>Confirm</button><button class="button button-small button-quiet" name="status" value="cancelled" type="submit" formnovalidate>Decline</button></div>
                    </form>
                @elseif($item->status === 'confirmed' && $canCheckIn)
                    <form method="post" action="{{ route('frontdesk.appointments.checkin', [$organization->slug, $item->id]) }}">@csrf<button class="button button-small button-secondary" type="submit">Check in</button></form>
                    <form method="post" action="{{ route('organization.appointments.update', [$organization->slug, $item->id]) }}">@csrf @method('put')<button class="button button-small button-quiet" name="status" value="cancelled" type="submit">Cancel</button><button class="button button-small button-quiet" name="status" value="no_show" type="submit">Mark no-show</button></form>
                @elseif($item->status === 'present')<small>Checked in {{ $item->checked_in_at?->format('H:i') }}</small>@endif
            </td>
        </tr>
    @empty<tr><td colspan="7" class="admin-empty">No appointment requests yet.</td></tr>@endforelse
    </tbody></table></div>
    {{ $requests->links() }}
</section>
@endsection
