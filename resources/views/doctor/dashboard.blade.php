@extends('dashboard.layout')
@section('title', 'Doctor')
@section('heading', 'Your clinical day')
@section('intro', 'Your assigned patient queue and follow-up requests, in one place.')
@section('content')
<div class="dashboard-metrics admin-metrics-three"><article><span>Waiting patients</span><strong>{{ $waiting->count() }}</strong><small>Checked in and assigned to you</small></article><article><span>Follow-up requests</span><strong>{{ $pendingFollowUps }}</strong><small>Awaiting clinic confirmation</small></article><article><span>Confirmed follow-ups</span><strong>{{ $confirmedFollowUps }}</strong><small>On your follow-up list</small></article></div>
<div class="dashboard-content-grid doctor-content-grid">
    <section class="dashboard-card"><div class="dashboard-card-heading"><div><p class="eyebrow">Live clinic queue</p><h2>Waiting patients</h2></div><a href="{{ route('doctor.waiting') }}">Refresh <svg class="icon"><use href="#icon-arrow-up-right"/></svg></a></div>
        @forelse($waiting as $item)<article class="dashboard-request-row"><div class="request-avatar">{{ mb_substr($item->patient_name, 0, 1) }}</div><div class="request-patient"><strong>{{ $item->patient_name }}</strong><span>{{ $item->clinic->name }} · checked in {{ $item->checked_in_at?->format('H:i') }}</span></div><span class="request-status status-present">Waiting</span><a class="button button-small button-primary" href="{{ route('doctor.consultations.edit', [$organization->slug, $item->id]) }}">Open visit</a></article>@empty<div class="dashboard-empty"><strong>No patients waiting</strong><p>Patients checked in and assigned to you will appear here.</p></div>@endforelse
    </section>
    <section class="dashboard-card"><div class="dashboard-card-heading"><div><p class="eyebrow">Continuity of care</p><h2>Follow-up requests</h2></div></div>
        @forelse($followUps as $followUp)<article class="dashboard-request-row"><div class="request-avatar">{{ mb_substr($followUp->patient_name, 0, 1) }}</div><div class="request-patient"><strong>{{ $followUp->patient_name }}</strong><span>{{ $followUp->clinic->name }} · {{ $followUp->preferred_date->format('d M Y') }} at {{ substr($followUp->preferred_time, 0, 5) }}</span></div><span class="request-status status-{{ $followUp->status }}">{{ $followUp->status === 'pending' ? 'Awaiting confirmation' : 'Confirmed' }}</span></article>@empty<div class="dashboard-empty"><strong>No follow-up requests</strong><p>Patient-approved follow-ups from your completed visits will appear here.</p></div>@endforelse
    </section>
</div>
@endsection
