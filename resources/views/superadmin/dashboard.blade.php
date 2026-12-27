@extends('dashboard.layout')
@section('title','Super Admin')
@section('heading','Clinic dashboard')
@section('intro','Good to see you.')
@section('content')
<section class="dashboard-card admin-section">
<h2>Organization modules</h2>
<nav class="desk-filters" aria-label="Organization modules">
@foreach([
    ['clinics.manage','organization.clinics.index','Clinics and schedules'],
    ['users.manage','organization.access.index','Team and roles'],
    ['clinics.manage','organization.content.index','Website CMS'],
    ['clinics.manage','organization.reviews.index','Reviews'],
    ['patients.view','organization.patients.index','Patients'],
    ['appointments.view','organization.appointments.index','Appointments'],
    ['leads.view','organization.leads.index','Leads'],
    ['messages.view','messages.index','Messages'],
    ['seo.view','seo.pipeline.index','SEO'],
    ['products.view','organization.products.index','Inventory'],
    ['loyalty.view','loyalty.index','Loyalty'],
    ['payments.view','payments.index','Visit payments'],
    ['payments.view','product-invoices.index','Product invoices'],
    ['payments.view','finance.summary','Daily finance report'],
] as [$permission,$destination,$label])
@if(auth()->user()->hasPermissionInOrganization($permission,$organization->id))
<a class="button button-secondary" href="{{ route($destination,$organization->slug) }}">{{ $label }}</a>
@endif
@endforeach
</nav></section>
<div class="dashboard-metrics">
    <article><span>Clinics in workspace</span><strong>{{ $clinicCount }}</strong><small>Locations</small></article>
    <article><span>Team accounts</span><strong>{{ $userCount }}</strong><small>Members</small></article>
    <article><span>Needs attention</span><strong>{{ $requestCount }}</strong><small>Pending</small></article>
    @if($analytics)
        <article><span>Clicks today</span><strong>{{ $analytics['daily']->get($analytics['today']->toDateString(),0) }}</strong></article>
        <article><span>{{ $analytics['today']->format('F') }} clicks</span><strong>{{ $analytics['current'] }}</strong></article>
        <article><span>{{ $analytics['today']->subMonthNoOverflow()->format('F') }} clicks</span><strong>{{ $analytics['prior'] }}</strong></article>
    @endif
</div>
<div class="clinic-insights">
    @if($analytics)
        <section class="dashboard-card">
            <header>Website clicks
                <select aria-label="Chart period" data-chart-period><option value="7">7 days</option><option value="28">28 days</option></select>
            </header>
            @if($analytics['change'] !== null)<p class="clinic-trend-summary">{{ number_format($analytics['change'], 1) }}% compared with {{ $analytics['matched'] }} clicks through {{ $analytics['today']->subMonthNoOverflow()->format('d M') }}.</p>@endif
            @foreach([7,28] as $period)
                @php
                    $series = collect(range($period-1,0))->mapWithKeys(function ($offset) use ($analytics) {
                        $day = $analytics['today']->subDays($offset)->toDateString();
                        return [$day => $analytics['daily']->get($day,0)];
                    });
                    $peak = max(1,$series->max());
                @endphp
                <div data-period="{{ $period }}" @if($period!==7) hidden @endif>
                    <svg viewBox="0 0 400 150" role="img" aria-label="{{ $series->sum() }} website clicks over {{ $period }} days">
                        <path d="M10 15H390 M10 55H390 M10 95H390 M10 135H390" stroke="#dfe7ef"/>
                        <polyline fill="none" stroke="#10192d" stroke-width="4" stroke-linejoin="round" points="{{ $series->values()->map(fn($n,$i)=>($i*380/($period-1)+10).','. (135-120*$n/$peak))->implode(' ') }}"/>
                        @foreach($series as $day => $count)
                            <circle cx="{{ 10+$loop->index*380/($period-1) }}" cy="{{ 135-120*$count/$peak }}" r="3" fill="#10192d"><title>{{ $day }} · {{ $count }} clicks</title></circle>
                        @endforeach
                    </svg>
                    <footer>{{ $analytics['today']->subDays($period-1)->format('d M') }} <strong>{{ $series->sum() }} clicks</strong> {{ $analytics['today']->format('d M') }}</footer>
                </div>
            @endforeach
        </section>
    @endif
    <section class="dashboard-card">
        <header>Appointment status</header>
        <div class="clinic-status">
            @foreach(['pending'=>'Pending','confirmed'=>'Confirmed','present'=>'Checked in','completed'=>'Completed','cancelled'=>'Cancelled'] as $status=>$label)
                <div>{{ $label }}<strong>{{ $statuses->get($status,0) }}</strong></div>
            @endforeach
            <div>Total<strong>{{ $statuses->sum() }}</strong></div>
        </div>
    </section>
    <section class="dashboard-card clinic-alerts">
        <header>Attention needed</header>
        @if(auth()->user()->hasPermissionInOrganization('appointments.view', $organization->id))
            <a href="{{ route('organization.appointments.index',$organization->slug) }}" class="{{ $requestCount ? 'attention' : '' }}"><strong>Appointment requests</strong>{{ $requestCount }} awaiting review</a>
        @endif
        @if($leadCount !== null)
            <a href="{{ route('organization.leads.index', $organization->slug) }}" class="{{ $leadCount ? 'review' : '' }}"><strong>{{ $leadCount }} active enquiries</strong>Open lead queue &rarr;</a>
        @endif
        @if($analytics && $analytics['change'] !== null && $analytics['change'] <= -$analytics['threshold'])
            <a class="attention" href="#activity"><strong>Traffic drop alert</strong>{{ number_format(abs($analytics['change']),1) }}% fewer clicks</a>
        @endif
    </section>
</div>
@if($leadAlerts->isNotEmpty())<section class="dashboard-card lead-alert-card"><div class="dashboard-card-heading"><div><p class="eyebrow">New enquiry alert</p><h2>{{ $leadAlerts->count() }} unread website {{ \Illuminate\Support\Str::plural('enquiry', $leadAlerts->count()) }}</h2></div></div><div class="lead-alert-list">@foreach($leadAlerts as $alert)<a href="{{ $alert->data['url'] }}"><strong>{{ $alert->data['name'] }}</strong><span>{{ $alert->data['phone'] }} · {{ $alert->data['lead_reference'] }}</span><small>{{ $alert->data['source'] }}</small></a>@endforeach</div></section>@endif
<div class="dashboard-content-grid"><section class="dashboard-card"><div class="dashboard-card-heading"><div><p class="eyebrow">Patient journey</p><h2>Recent appointment requests</h2></div>@if(auth()->user()->hasPermissionInOrganization('appointments.view', $organization->id))<a href="{{ route('organization.appointments.index',$organization->slug) }}">View all <svg class="icon"><use href="#icon-arrow-up-right"/></svg></a>@endif</div>@forelse($recentRequests as $request)<article class="dashboard-request-row"><div class="request-avatar">{{ mb_substr($request->patient_name,0,1) }}</div><div class="request-patient"><strong>{{ $request->patient_name }}</strong><span>{{ $request->clinic->name }} · {{ $request->preferred_date->format('d M') }} at {{ substr($request->preferred_time,0,5) }}</span></div><span class="request-status status-{{ $request->status }}">{{ ucfirst($request->status) }}</span></article>@empty<div class="dashboard-empty"><strong>No appointment requests yet</strong><p>New requests from your booking page will appear here.</p></div>@endforelse</section>
<section class="dashboard-card dashboard-shortcuts"><p class="eyebrow">Workspace controls</p><h2>Administration</h2>@if(auth()->user()->hasPermissionInOrganization('clinics.manage', $organization->id))<a href="{{ route('organization.clinics.index',$organization->slug) }}"><span class="shortcut-icon">⌖</span><span><strong>Clinic locations</strong><small>Names and availability state</small></span><svg class="icon"><use href="#icon-arrow-up-right"/></svg></a>@endif @if(auth()->user()->hasPermissionInOrganization('users.manage', $organization->id))<a href="{{ route('organization.access.index',$organization->slug) }}"><span class="shortcut-icon">◎</span><span><strong>Team and permissions</strong><small>Manage workspace access</small></span><svg class="icon"><use href="#icon-arrow-up-right"/></svg></a>@endif @if(auth()->user()->hasPermissionInOrganization('audit.view', $organization->id))<a href="{{ route('organization.access.audit',$organization->slug) }}"><span class="shortcut-icon">◷</span><span><strong>Security activity</strong><small>Review recent changes</small></span><svg class="icon"><use href="#icon-arrow-up-right"/></svg></a>@endif</section></div>
@endsection
