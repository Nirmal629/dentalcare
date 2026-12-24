@extends('dashboard.layout')
@section('title', 'Consultation')
@section('heading', 'Patient consultation')
@section('intro', 'Record this visit for the assigned patient.')
@section('content')
<section class="dashboard-card">
    <div class="dashboard-card-heading"><div><p class="eyebrow">{{ $appointmentRequest->clinic->name }} · {{ $appointmentRequest->reference }}</p><h2>{{ $appointmentRequest->patient_name }}</h2><p>{{ $appointmentRequest->preferred_date?->format('d M Y') }} at {{ $appointmentRequest->preferred_time }}</p></div><span class="request-status status-pending">{{ ucfirst($appointmentRequest->status) }}</span></div>
    @if (session('status'))<div class="form-success" role="status">{{ session('status') }}</div>@endif
    <form method="post" action="{{ route('doctor.consultations.store', [$organization->slug, $appointmentRequest->id]) }}" class="workspace-form">
        @csrf
        <label for="diagnosis">Diagnosis</label><textarea id="diagnosis" name="diagnosis" rows="5" required maxlength="20000">{{ old('diagnosis', $consultation?->diagnosis) }}</textarea>@error('diagnosis')<p class="form-error">{{ $message }}</p>@enderror
        <label for="recommendations">Recommendations</label><textarea id="recommendations" name="recommendations" rows="4" maxlength="20000">{{ old('recommendations', $consultation?->recommendations) }}</textarea>@error('recommendations')<p class="form-error">{{ $message }}</p>@enderror
        <label for="medicines">Medicines</label><textarea id="medicines" name="medicines" rows="4" maxlength="20000">{{ old('medicines', $consultation?->medicines) }}</textarea>@error('medicines')<p class="form-error">{{ $message }}</p>@enderror
        <fieldset class="consultation-follow-up"><legend>Follow-up appointment (optional)</legend><p>With the patient’s agreement, request a follow-up at this clinic. Front Desk must confirm availability before it is booked.</p><div class="booking-datetime"><label for="follow_up_date">Preferred date<input id="follow_up_date" name="follow_up_date" type="date" min="{{ now()->toDateString() }}" max="{{ now()->addMonths(12)->toDateString() }}" value="{{ old('follow_up_date', $consultation?->follow_up_date?->toDateString()) }}"></label><label for="follow_up_time">Preferred time<input id="follow_up_time" name="follow_up_time" type="time" value="{{ old('follow_up_time', $consultation?->follow_up_time) }}"></label></div><label class="booking-consent"><input type="checkbox" name="follow_up_consent" value="yes" @checked(old('follow_up_consent') || $consultation?->follow_up_consented_at)><span>Patient agreed to this follow-up request.</span></label>@error('follow_up_date')<p class="form-error">{{ $message }}</p>@enderror @error('follow_up_time')<p class="form-error">{{ $message }}</p>@enderror @error('follow_up_consent')<p class="form-error">{{ $message }}</p>@enderror</fieldset>
        <button class="button" type="submit">Save consultation</button>
    </form>
</section>
@endsection
