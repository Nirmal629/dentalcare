@extends('dashboard.layout')
@section('title', $patient ? 'Edit patient' : 'Add patient')
@section('heading', $patient ? 'Update patient profile' : 'Add patient')
@section('intro', 'Keep contact details in this organization and clinic workspace.')
@section('content')
<div class="modal-page-backdrop"><dialog class="desk-dialog modal-page" open>
    <form method="post" action="{{ $patient ? route('organization.patients.update', [$organization->slug, $patient->id]) : route('organization.patients.store', $organization->slug) }}" class="workspace-form patient-modal-form">
        @csrf @if($patient) @method('put') @endif
        <header><strong>{{ $patient ? 'Edit patient' : 'Add patient' }}</strong><a href="{{ $patient ? route('organization.patients.show', [$organization->slug, $patient->id]) : route('organization.patients.index', $organization->slug) }}" aria-label="Close">×</a></header>
        <div>
        @if(!$patient)<label for="clinic_id">Clinic<select id="clinic_id" name="clinic_id" required><option value="">Choose clinic</option>@foreach($clinics as $clinic)<option value="{{ $clinic->id }}" @selected((string) old('clinic_id') === (string) $clinic->id)>{{ $clinic->name }}</option>@endforeach</select></label>@endif
        <label for="full_name">Patient name<input id="full_name" name="full_name" value="{{ old('full_name', $patient?->full_name) }}" maxlength="160" required></label>
        <label for="phone">Phone<input id="phone" name="phone" type="tel" value="{{ old('phone', $patient?->phone) }}" maxlength="32" required></label>
        <label for="email">Email<input id="email" name="email" type="email" value="{{ old('email', $patient?->email) }}" maxlength="255"></label>
        </div><footer><a href="{{ $patient ? route('organization.patients.show', [$organization->slug, $patient->id]) : route('organization.patients.index', $organization->slug) }}">Cancel</a><button class="desk-primary" type="submit">{{ $patient ? 'Save changes' : 'Create profile' }}</button></footer>
    </form>
</dialog></div>
@endsection
