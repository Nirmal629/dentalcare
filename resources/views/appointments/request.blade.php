<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Request an appointment · {{ $clinic->name }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="workspace-body">
<main class="workspace-auth">
    <section class="workspace-panel booking-panel">
        <a class="workspace-brand" href="{{ route('home') }}">
            @if(!empty($branding['logo']))<img src="{{ asset($branding['logo']) }}" alt="{{ $clinic->name }}">@else<span>{{ $clinic->name }}</span>@endif
        </a>
        <p class="eyebrow">Appointment request · {{ $organization->name }}</p>
        <h1>Choose a time to visit.</h1>
        <p>{{ $clinic->name }} will confirm availability with you.</p>
        @if($errors->any())<div class="workspace-error" role="alert">{{ $errors->first() }}</div>@endif
        <form method="post" action="{{ route('appointments.store', [$organization->slug, $clinic->slug]) }}">
            @csrf
            <label>Your name<input name="patient_name" required maxlength="160" autocomplete="name" value="{{ old('patient_name') }}"></label>
            <label>Phone<input name="patient_phone" type="tel" required maxlength="32" autocomplete="tel" value="{{ old('patient_phone') }}"></label>
            <label>Email (optional)<input name="patient_email" type="email" maxlength="255" autocomplete="email" value="{{ old('patient_email') }}"></label>
            <label>Service<select name="service_key"><option value="">I’m not sure yet</option>@foreach($services as $key => $service)<option value="{{ $key }}" @selected(old('service_key') === $key)>{{ $service['nav_title'] ?? $service['title'] ?? $key }}</option>@endforeach</select></label>
            <label>Doctor<select name="doctor_user_id" data-slot-doctor required><option value="">Choose a doctor</option>@foreach($doctors as $doctor)<option value="{{ $doctor->id }}" @selected((string) old('doctor_user_id') === (string) $doctor->id)>{{ $doctor->name }}</option>@endforeach</select></label>
            <div class="booking-datetime">
                <label>Preferred date<input name="preferred_date" data-slot-date data-slot-endpoint="{{ route('appointments.slots',[$organization->slug,$clinic->slug]) }}" type="date" min="{{ now()->toDateString() }}" max="{{ now()->addMonths(6)->toDateString() }}" required value="{{ old('preferred_date') }}"></label>
                <label>Preferred time<select name="preferred_time" data-slot-time data-selected-time="{{ old('preferred_time') }}" aria-describedby="slot-feedback" required><option value="">Choose a doctor and date first</option></select><small id="slot-feedback" data-slot-feedback role="status"></small></label>
            </div>
            <label class="booking-consent"><input type="checkbox" name="contact_consent" value="yes" required @checked(old('contact_consent'))><span>I agree to be contacted about this appointment request. I will not include sensitive health information in this form.</span></label>
            <button class="button button-primary" type="submit">Send appointment request</button>
        </form>
    </section>
</main>
</body>
</html>
