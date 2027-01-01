@extends('dashboard.layout')
@section('title', 'Clinics')
@section('heading', 'Clinic locations')
@section('intro', 'Manage the locations and availability state for this organization.')
@section('content')
@if(session('status'))<div class="workspace-success dashboard-alert" role="status">{{ session('status') }}</div>@endif
@if($errors->any())<div class="workspace-error dashboard-alert" role="alert">{{ $errors->first() }}</div>@endif
@php
$clinicTabs=['users'=>'Clinic List','add-user'=>'Add clinic','roles'=>'Booking policies','add-role'=>'Doctor schedules','closures'=>'Closures','calendar'=>'Calendar'];
$clinicTab=session('clinic_tab',request('tab','users'));
$clinicTab=is_string($clinicTab)&&isset($clinicTabs[$clinicTab])?$clinicTab:'users';
@endphp
<div class="access-settings clinic-settings"><nav class="access-tabs" aria-label="Clinic settings">
@foreach($clinicTabs as $key=>$label)
<a id="clinic-tab-{{ $key }}" href="{{ request()->fullUrlWithQuery(['tab'=>$key]) }}" aria-controls="clinic-panel-{{ $key }}" @if($clinicTab===$key) aria-current="page" @endif>{{ $label }}</a>
@endforeach</nav>
<div class="access-panel" id="clinic-panel-users" aria-labelledby="clinic-tab-users" @if($clinicTab!=='users') hidden @endif><section class="dashboard-card admin-section"><div class="dashboard-card-heading"><div><p class="eyebrow">Organization locations</p><h2>Configured clinics</h2></div><span class="admin-count">{{ $clinics->count() }} locations</span></div>
    <div class="clinic-admin-list">@forelse($clinics as $clinic)<div class="clinic-admin-row"><strong>{{ $clinic->name }}</strong><span>{{ ucfirst($clinic->status) }}</span><button class="access-icon" type="button" data-clinic-edit="{{ $clinic->id }}" title="Edit clinic" aria-label="Edit {{ $clinic->name }}"><svg class="icon" viewBox="0 0 24 24"><path d="m15 4 5 5M4 20l5-1L20 8a2 2 0 0 0-5-5L4 14l-1 7Z"/></svg></button><dialog class="desk-dialog clinic-edit-dialog" id="clinic-edit-{{ $clinic->id }}" @if($errors->any() && (int)session('clinic_edit_id')===(int)$clinic->id) data-reopen @endif><header><h2>Edit clinic</h2><button  type="button" data-close aria-label="Close" title="Close"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg></button></header><form class="admin-form"  method="post" action="{{ route('organization.clinics.update', [$organization->slug, $clinic->id]) }}">@csrf @method('put')<div class="clinic-row-title"><span class="clinic-monogram">{{ mb_substr($clinic->name, 0, 1) }}</span><span><strong>{{ $clinic->name }}</strong><small>/book/{{ $organization->slug }}/{{ $clinic->slug }}</small></span></div><label>Clinic name<input name="name" value="{{ $clinic->name }}" required maxlength="160"></label><label>URL key<input name="slug" value="{{ $clinic->slug }}" required pattern="[A-Za-z0-9_-]+" maxlength="100"></label><label>Status<select name="status"><option value="active" @selected($clinic->status === 'active')>Active</option><option value="inactive" @selected($clinic->status === 'inactive')>Inactive</option></select></label>@include('organization.partials.clinic-fields',['detailsClinic'=>$clinic])<button class="button button-small button-secondary" type="submit">Update clinic</button></form></dialog></div>@empty<div class="dashboard-empty"><strong>No clinics configured</strong><p>Add a clinic location to set up its workspace.</p></div>@endforelse</div>
</section>
</div>
<div class="access-panel" id="clinic-panel-add-user" aria-labelledby="clinic-tab-add-user" @if($clinicTab!=='add-user') hidden @endif><section class="dashboard-card admin-section"><div class="dashboard-card-heading"><div><p class="eyebrow">Location setup</p><h2>Add a clinic</h2></div></div>
    <form class="admin-form" method="post" action="{{ route('organization.clinics.store', $organization->slug) }}">@csrf<div class="admin-field-grid admin-field-grid-three"><label>Clinic name<input name="name" required maxlength="160" placeholder="Clinic location name"></label><label>URL key<input name="slug" required pattern="[A-Za-z0-9_-]+" maxlength="100" placeholder="location-key"><small>Used in clinic booking URLs.</small></label><label>Status<select name="status"><option value="active">Active</option><option value="inactive">Inactive</option></select></label></div>@include('organization.partials.clinic-fields',['detailsClinic'=>null])<button class="button button-primary" type="submit">Add clinic</button></form>
</section>
</div>
<div class="access-panel" id="clinic-panel-roles" aria-labelledby="clinic-tab-roles" @if($clinicTab!=='roles') hidden @endif><section class="dashboard-card admin-section">
    <div class="dashboard-card-heading"><div><p class="eyebrow">Booking controls</p><h2>Booking policies</h2></div></div>
    <p class="workspace-note">Duration and booking horizon apply to new requests. The timezone cannot be changed while appointments are pending, confirmed or checked in. Existing appointment times are preserved.</p>
    @foreach($clinics as $clinic)
        @if(! $membership->clinic_id || (int) $membership->clinic_id === (int) $clinic->id)
        <form class="admin-form clinic-form" method="post" action="{{ route('organization.clinics.booking-policy', [$organization->slug, $clinic->id]) }}">
            @csrf @method('put')
            <h3>{{ $clinic->name }}</h3>
            <label>Slot duration (minutes)<input type="number" name="booking_duration_minutes" min="5" max="180" required value="{{ data_get($clinic->settings, 'booking_duration_minutes', 30) }}"></label>
            <label>Public booking horizon (months)<input type="number" name="booking_horizon_months" min="1" max="24" required value="{{ data_get($clinic->settings, 'booking_horizon_months', 6) }}"></label>
            <label>Clinic timezone<input name="booking_timezone" list="booking-timezones" maxlength="64" required value="{{ data_get($clinic->settings, 'booking_timezone', config('app.timezone')) }}"><small>Use an IANA timezone, for example Asia/Kolkata.</small></label>
            <button class="button button-small button-secondary" type="submit">Save booking policy</button>
        </form>
        @endif
    @endforeach
    <datalist id="booking-timezones">@foreach(timezone_identifiers_list() as $timezone)<option value="{{ $timezone }}">@endforeach</datalist>
</section>
</div>
<div class="access-panel" id="clinic-panel-add-role" aria-labelledby="clinic-tab-add-role" @if($clinicTab!=='add-role') hidden @endif><section class="dashboard-card admin-section"><div class="dashboard-card-heading"><div><p class="eyebrow">Doctor schedules</p><h2>Availability calendar</h2></div></div><form class="admin-form clinic-form" method="post" action="{{ route('organization.clinics.availability',$organization->slug) }}">@csrf<label>Clinic<select name="clinic_id" required>@foreach($clinics as $clinic)<option value="{{ $clinic->id }}">{{ $clinic->name }}</option>@endforeach</select></label><label>Doctor<select name="doctor_user_id" required>@foreach($doctors as $doctor)<option value="{{ $doctor->id }}">{{ $doctor->name }}</option>@endforeach</select></label><label>Weekday<select name="weekday">@foreach(['Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'] as $day)<option value="{{ $loop->index }}">{{ $day }}</option>@endforeach</select></label><label>Starts at<input type="time" name="starts_at" required></label><label>Ends at<input type="time" name="ends_at" required></label><button class="desk-primary">Save availability</button></form><div class="desk-scroll"><table class="directory-table"><thead><tr><th>Clinic</th><th>Day</th><th>Doctor</th><th>Window</th></tr></thead><tbody>@forelse($availability as $slot)<tr><td>{{ $slot->clinic->name }}</td><td>{{ ['Sun','Mon','Tue','Wed','Thu','Fri','Sat'][$slot->weekday] }}</td><td>{{ $doctors->firstWhere('id',$slot->doctor_user_id)?->name }}</td><td>{{ substr($slot->starts_at,0,5) }}–{{ substr($slot->ends_at,0,5) }}</td></tr>@empty<tr><td colspan="4">No availability windows configured.</td></tr>@endforelse</tbody></table></div></section>
</div>
<div class="access-panel" id="clinic-panel-closures" aria-labelledby="clinic-tab-closures" @if($clinicTab!=='closures') hidden @endif><section class="dashboard-card admin-section"><div class="dashboard-card-heading"><div><p class="eyebrow">Booking controls</p><h2>Clinic closures</h2></div></div><p class="workspace-note">Closed dates will return no appointment slots to patients.</p><form class="admin-form clinic-form" method="post" action="{{ route('organization.clinics.closure',$organization->slug) }}">@csrf<label>Clinic<select name="clinic_id" required>@foreach($clinics as $clinic)<option value="{{ $clinic->id }}">{{ $clinic->name }}</option>@endforeach</select></label><label>Date<input type="date" name="closed_on" min="{{ now()->toDateString() }}" required></label><label>Reason<input name="reason" maxlength="200" placeholder="Holiday or maintenance"></label><button class="desk-primary">Add closure</button></form></section>
<div class="desk-scroll"><table class="directory-table"><thead><tr><th>Clinic</th><th>Closed date</th><th>Reason</th><th></th></tr></thead><tbody>@forelse($closures as $closure)<tr><td>{{ $closure->clinic->name }}</td><td>{{ $closure->closed_on->format('d M Y') }}</td><td>{{ $closure->reason ?: 'Closed' }}</td><td><form method="post" action="{{ route('organization.clinics.closure.delete',[$organization->slug,$closure->id]) }}">@csrf @method('delete')<button class="button button-small button-quiet">Remove</button></form></td></tr>@empty<tr><td colspan="4">No future closures configured.</td></tr>@endforelse</tbody></table></div>
</div>
<div class="access-panel" id="clinic-panel-calendar" aria-labelledby="clinic-tab-calendar" @if($clinicTab!=='calendar') hidden @endif>
<section class="dashboard-card admin-section">
    <h2>Availability calendar</h2>
    @if($clinics->isNotEmpty())
        <label class="clinic-calendar-picker" for="clinic-calendar-select">Clinic
            <select id="clinic-calendar-select" data-clinic-calendar-select>
                @foreach($clinics as $calendarClinic)
                    <option value="{{ route('appointments.calendar.events',[$organization->slug,$calendarClinic->slug]) }}">{{ $calendarClinic->name }}</option>
                @endforeach
            </select>
        </label>
        <div class="calendar-toolbar"><button type="button" data-calendar-prev aria-label="Previous month">&lsaquo;</button><h3 data-calendar-title aria-live="polite"></h3><button type="button" data-calendar-next aria-label="Next month">&rsaquo;</button></div>
        <div class="clinic-calendar-scroll"><div class="calendar-grid" data-calendar data-endpoint="{{ route('appointments.calendar.events',[$organization->slug,$clinics->first()->slug]) }}"></div></div>
        <p class="calendar-legend">Green shows availability. Red shows held or booked times.</p>
    @else
        <p>Add a clinic to view its calendar.</p>
    @endif
</section>
</div>
</div>
@endsection
