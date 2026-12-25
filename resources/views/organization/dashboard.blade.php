@extends('dashboard.layout')
@section('title', 'Organization workspace')
@section('heading', 'Workspace overview')
@section('intro', 'A clear view of your team, clinics, and patient requests.')
@section('content')
<div class="dashboard-metrics">
    <article><span>Clinics</span><strong>{{ $clinicCount }}</strong><small>Configured locations</small></article>
    <article><span>Team members</span><strong>{{ $userCount }}</strong><small>Active organization accounts</small></article>
    @if($canViewRequests)<article><span>Needs attention</span><strong>{{ $requestCount }}</strong><small>Appointment requests awaiting review</small></article>@endif
</div>
<div class="dashboard-content-grid">
    @if($canViewRequests)<section class="dashboard-card"><div class="dashboard-card-heading"><div><p class="eyebrow">Patient journey</p><h2>Recent requests</h2></div>@if(auth()->user()->hasPermissionInOrganization('appointments.view', $organization->id))<a href="{{ route('organization.appointments.index', $organization->slug) }}">View all <svg class="icon"><use href="#icon-arrow-up-right"/></svg></a>@endif</div>
        @forelse($recentRequests as $request)<article class="dashboard-request-row"><div class="request-avatar">{{ mb_substr($request->patient_name, 0, 1) }}</div><div class="request-patient"><strong>{{ $request->patient_name }}</strong><span>{{ $request->clinic->name }} · {{ $request->preferred_date->format('d M') }} at {{ substr($request->preferred_time, 0, 5) }}</span></div><span class="request-status status-{{ $request->status }}">{{ ucfirst($request->status) }}</span></article>@empty<div class="dashboard-empty"><strong>No appointment requests yet</strong><p>Requests from your booking page will appear here.</p></div>@endforelse
    </section>
    @endif
    <section class="dashboard-card dashboard-shortcuts"><p class="eyebrow">Workspace controls</p><h2>Manage your workspace</h2>
        @if(auth()->user()->hasPermissionInOrganization('clinics.manage', $organization->id))<a href="{{ route('organization.clinics.index', $organization->slug) }}"><span class="shortcut-icon">⌖</span><span><strong>Clinic locations</strong><small>Names and operating status</small></span><svg class="icon"><use href="#icon-arrow-up-right"/></svg></a>@endif
        @if(auth()->user()->hasPermissionInOrganization('users.manage', $organization->id))<a href="{{ route('organization.access.index', $organization->slug) }}"><span class="shortcut-icon">◎</span><span><strong>Team and permissions</strong><small>Manage roles and organization access</small></span><svg class="icon"><use href="#icon-arrow-up-right"/></svg></a>@endif
        @if(auth()->user()->hasPermissionInOrganization('audit.view', $organization->id))<a href="{{ route('organization.access.audit', $organization->slug) }}"><span class="shortcut-icon">◷</span><span><strong>Security activity</strong><small>Review recent account changes</small></span><svg class="icon"><use href="#icon-arrow-up-right"/></svg></a>@endif
    </section>
</div>
@endsection
