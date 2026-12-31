<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Patient registration | {{ $organization?->name ?? 'Dental clinic' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="workspace-body">
    <main class="workspace-auth">
        <a href="{{ route('home') }}" class="workspace-brand">{{ $organization?->name ?? 'Dental clinic' }}</a>
        <section class="workspace-panel">
            <p class="eyebrow">Patient portal</p>
            <h1>Create your account.</h1>
            <p>Register with an active clinic to access your own patient portal.</p>
            @if ($errors->any()) <div class="workspace-error" role="alert">{{ $errors->first() }}</div> @endif
            @if (! $organization)
                <p role="status">Online registration is unavailable for this website. Please contact the clinic.</p>
            @elseif ($clinics->isEmpty())
                <p role="status">Online registration is unavailable because this organization has no active clinics. Please contact the clinic team.</p>
            @elseif (! $patientRole)
                <p role="status">Patient registration is not configured yet. Please contact the clinic team.</p>
            @else
                <form method="post" action="{{ route('patient.register.store') }}">
                    @csrf
                    <label>Full name<input name="name" autocomplete="name" maxlength="160" required value="{{ old('name') }}"></label>
                    <label>Email address<input type="email" name="email" autocomplete="email" maxlength="255" required value="{{ old('email') }}"></label>
                    <label>Phone with country code<input type="tel" name="phone" placeholder="+91 9876543210" autocomplete="tel" maxlength="32" required value="{{ old('phone') }}"></label>
                    <label>Clinic<select name="clinic_id" required>
                        <option value="">Choose a clinic</option>
                        @foreach ($clinics as $clinic)
                            <option value="{{ $clinic->id }}" @selected((string) old('clinic_id') === (string) $clinic->id)>{{ $clinic->name }}</option>
                        @endforeach
                    </select></label>
                    <label>Password<input type="password" name="password" autocomplete="new-password" minlength="12" required></label>
                    <label>Confirm password<input type="password" name="password_confirmation" autocomplete="new-password" minlength="12" required></label>
                    <button class="button button-primary" type="submit">Create patient account</button>
                </form>
            @endif
            <p>Already registered? <a href="{{ route('patient.login') }}">Sign in</a></p>
        </section>
    </main>
</body>
</html>
