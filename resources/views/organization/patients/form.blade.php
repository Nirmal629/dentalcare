@extends('dashboard.layout')
@section('title', $patient ? 'Edit patient' : 'Add patient')
@section('heading', $patient ? 'Update patient profile' : 'Add patient')
@section('intro', 'Keep contact details in this organization and clinic workspace.')
@section('content')
<section class="dashboard-card patient-form-card">
    <form method="post" action="{{ $patient ? route('organization.patients.update', [$organization->slug, $patient->id]) : route('organization.patients.store', $organization->slug) }}" class="workspace-form">
        @csrf @if($patient) @method('put') @endif
        @if(!$patient)<label for="clinic_id">Clinic</label><select id="clinic_id" name="clinic_id" required><option value="">Choose clinic</option>@foreach($clinics as $clinic)<option value="{{ $clinic->id }}" @selected((string) old('clinic_id') === (string) $clinic->id)>{{ $clinic->name }}</option>@endforeach</select>@error('clinic_id')<p class="form-error">{{ $message }}</p>@enderror @endif
        <label for="full_name">Patient name</label><input id="full_name" name="full_name" value="{{ old('full_name', $patient?->full_name) }}" maxlength="160" required>@error('full_name')<p class="form-error">{{ $message }}</p>@enderror
        <label for="phone">Phone</label><input id="phone" name="phone" type="tel" value="{{ old('phone', $patient?->phone) }}" maxlength="32" required>@error('phone')<p class="form-error">{{ $message }}</p>@enderror
        <label for="email">Email</label><input id="email" name="email" type="email" value="{{ old('email', $patient?->email) }}" maxlength="255">@error('email')<p class="form-error">{{ $message }}</p>@enderror
        <div class="patient-form-actions"><button class="button button-primary" type="submit">{{ $patient ? 'Save changes' : 'Create profile' }}</button><a class="button button-quiet" href="{{ $patient ? route('organization.patients.show', [$organization->slug, $patient->id]) : route('organization.patients.index', $organization->slug) }}">Cancel</a></div>
    </form>
</section>
@endsection
