@extends('dashboard.layout')
@section('title', 'Front Desk')
@section('heading', 'Front desk overview')
@section('intro', 'Stay on top of requests, arrivals, and follow-up bookings.')
@section('content')
<div class="dashboard-metrics admin-metrics-four"><article><span>Needs a response</span><strong>{{ $requestCount }}</strong><small>New patient requests</small></article><article><span>Confirmed today</span><strong>{{ $confirmedToday }}</strong><small>Preferred for today</small></article><article><span>Checked in</span><strong>{{ $checkedInCount }}</strong><small>Waiting for a doctor</small></article><article><span>Follow-ups</span><strong>{{ $followUpCount }}</strong><small>Awaiting confirmation</small></article></div>
<div class="dashboard-content-grid frontdesk-content-grid">
    <section class="dashboard-card"><div class="dashboard-card-heading"><div><p class="eyebrow">Booking desk</p><h2>Requests to review</h2></div><a href="{{ route('organization.appointments.index', $organization->slug) }}">Open queue <svg class="icon"><use href="#icon-arrow-up-right"/></svg></a></div>
        @forelse($recentRequests as $request)<article class="dashboard-request-row"><div class="request-avatar">{{ mb_substr($request->patient_name, 0, 1) }}</div><div class="request-patient"><strong>{{ $request->patient_name }}</strong><span>{{ $request->clinic->name }} · {{ $request->preferred_date->format('d M Y') }} at {{ substr($request->preferred_time, 0, 5) }}</span></div><span class="request-status status-pending">New request</span></article>@empty<div class="dashboard-empty"><strong>All requests are up to date</strong><p>New patient requests will show here when they arrive.</p></div>@endforelse
    </section>
    <section class="dashboard-card"><div class="dashboard-card-heading"><div><p class="eyebrow">Continuity of care</p><h2>Follow-up requests</h2></div></div>
        @forelse($recentFollowUps as $followUp)<article class="dashboard-request-row"><div class="request-avatar">{{ mb_substr($followUp->patient_name, 0, 1) }}</div><div class="request-patient"><strong>{{ $followUp->patient_name }}</strong><span>{{ $followUp->clinic->name }} · {{ $followUp->preferred_date->format('d M') }} at {{ substr($followUp->preferred_time, 0, 5) }} · {{ $followUp->doctor?->name ?? 'Doctor not assigned' }}</span></div><span class="request-status status-{{ $followUp->status }}">{{ ucfirst($followUp->status) }}</span></article>@empty<div class="dashboard-empty"><strong>No follow-ups to confirm</strong><p>Patient-approved requests from completed consultations will appear here.</p></div>@endforelse
    </section>
</div>
@endsection
