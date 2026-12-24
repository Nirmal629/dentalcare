<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Manage your follow-up · {{ $organization->name }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="workspace-body">
<main class="workspace-auth">
    <section class="workspace-panel follow-up-action-panel">
        <a class="workspace-brand" href="{{ route('home') }}"><img src="{{ asset('images/endocare-logo.svg') }}" alt="Endocare Dental"></a>
        <p class="eyebrow">Follow-up appointment</p>
        <h1>Manage your visit</h1>
        <p class="follow-up-action-intro">{{ $appointmentRequest->clinic->name }} · {{ $appointmentRequest->preferred_date->format('d M Y') }} at {{ substr($appointmentRequest->preferred_time, 0, 5) }}</p>
        <p class="follow-up-reference">Reference <strong>{{ $appointmentRequest->reference }}</strong></p>

        <section class="follow-up-reschedule">
            <h2>Request another time</h2>
            <p>Your new preferred time will be sent to the clinic. It is not confirmed until the clinic replies.</p>
            <form method="post" action="{{ URL::temporarySignedRoute('appointments.followups.reschedule', $appointmentRequest->preferred_date->copy()->endOfDay()->addDays(2), ['organization' => $organization->slug, 'appointmentRequest' => $appointmentRequest->id, 'version' => $appointmentRequest->reminder_token_version], false) }}">
                @csrf
                <div class="booking-datetime">
                    <label>Preferred date<input name="preferred_date" type="date" required min="{{ now()->toDateString() }}" max="{{ now()->addMonths(12)->toDateString() }}"></label>
                    <label>Preferred time<input name="preferred_time" type="time" required></label>
                </div>
                @error('preferred_date')<p class="form-error">{{ $message }}</p>@enderror
                @error('preferred_time')<p class="form-error">{{ $message }}</p>@enderror
                <button class="button button-secondary" type="submit">Request new time</button>
            </form>
        </section>

        <section class="follow-up-cancel">
            <h2>Cancel this follow-up</h2>
            <p>This will cancel the confirmed follow-up appointment.</p>
            <form method="post" action="{{ URL::temporarySignedRoute('appointments.followups.cancel', $appointmentRequest->preferred_date->copy()->endOfDay()->addDays(2), ['organization' => $organization->slug, 'appointmentRequest' => $appointmentRequest->id, 'version' => $appointmentRequest->reminder_token_version], false) }}">
                @csrf
                <button class="button button-quiet" type="submit">Cancel follow-up</button>
            </form>
        </section>
    </section>
</main>
</body>
</html>
