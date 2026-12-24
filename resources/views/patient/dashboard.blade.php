@extends('dashboard.layout')
@section('title', 'Patient')
@section('heading', 'Your patient portal')
@section('intro')Find a clinic and request a visit with {{ $organization->name }}.@endsection
@section('content')
<section class="dashboard-card patient-welcome-card"><div class="patient-welcome-art" aria-hidden="true"><span>+</span><i></i><b></b></div><div class="patient-welcome-copy"><p class="eyebrow">Welcome to your care workspace</p><h2>Start with a clinic visit</h2><p>Your personal appointment history and visit summaries are not connected yet. You can still browse clinic locations and send an appointment request.</p><a class="button button-primary" href="{{ route('services') }}">Explore dental services <svg class="icon"><use href="#icon-arrow-up-right"/></svg></a></div></section>
<section class="dashboard-card patient-clinics-card"><div class="dashboard-card-heading"><div><p class="eyebrow">Choose a location</p><h2>Clinics accepting requests</h2></div><a href="{{ route('locations') }}">All locations <svg class="icon"><use href="#icon-arrow-up-right"/></svg></a></div>
    @if($clinics->isNotEmpty())<div class="patient-clinic-grid">@foreach($clinics as $clinic)<article class="patient-clinic-card"><span class="clinic-monogram">{{ mb_substr($clinic->name, 0, 1) }}</span><div><h3>{{ $clinic->name }}</h3><p>Request a preferred appointment time at this location.</p><a href="{{ route('appointments.create', [$organization->slug, $clinic->slug]) }}">Request an appointment <svg class="icon"><use href="#icon-arrow-up-right"/></svg></a></div></article>@endforeach</div>@else<div class="dashboard-empty"><strong>No active clinic locations yet</strong><p>Visit the public website for current clinic information.</p><a href="{{ route('locations') }}">View clinic locations</a></div>@endif
</section>
<p class="patient-privacy-note"><span aria-hidden="true">i</span>Your portal does not yet show medical or billing records. Do not send health details through a general website enquiry.</p>
@endsection
