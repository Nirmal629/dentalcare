<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $isPatientPortal ? data_get($siteCopy, 'shared.patient_portal_login.title') : 'Staff sign in' }} | {{ $clinic['name'] }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="workspace-body">
    <main class="workspace-auth">
        <a href="{{ route('home') }}" class="workspace-brand">
            @if (!empty($branding['logo']))
                <img src="{{ asset($branding['logo']) }}" alt="{{ $clinic['name'] }}">
            @else
                <span>{{ $clinic['name'] }}</span>
            @endif
        </a>
        <section class="workspace-panel">
            <p class="eyebrow">{{ $isPatientPortal ? data_get($siteCopy, 'shared.patient_portal_login.title') : 'Secure clinic workspace' }}</p>
            <h1>{{ $isPatientPortal ? data_get($siteCopy, 'shared.patient_portal_login.title') : 'Welcome back.' }}</h1>
            <p>{{ $isPatientPortal ? data_get($siteCopy, 'shared.patient_portal_login.description') : 'Sign in with your individual staff account.' }}</p>
            <form method="post" action="{{ route('login.store') }}">
                @csrf
                @if ($errors->any()) <div class="workspace-error" role="alert">{{ $errors->first() }}</div> @endif
                <label>{{ $isPatientPortal ? data_get($siteCopy, 'shared.patient_portal_login.email_label') : 'Email address' }}<input type="email" name="email" autocomplete="username" required autofocus value="{{ old('email') }}"></label>
                <label>{{ $isPatientPortal ? data_get($siteCopy, 'shared.patient_portal_login.password_label') : 'Password' }}<input type="password" name="password" autocomplete="current-password" required></label>
                <a href="{{ route('password.request') }}">{{ $isPatientPortal ? data_get($siteCopy, 'shared.patient_portal_login.forgot_password') : 'Forgot password?' }}</a>
                <button class="button button-primary" type="submit">{{ $isPatientPortal ? data_get($siteCopy, 'shared.patient_portal_login.submit') : 'Sign in' }}</button>
                @if ($isPatientPortal)
                    @if (session('status')) <p role="status">{{ session('status') }}</p> @endif
                    <p>New to the patient portal? <a href="{{ route('patient.register') }}">Create an account</a></p>
                @endif
            </form>
        </section>
        <p class="workspace-footnote">{{ $isPatientPortal ? data_get($siteCopy, 'shared.patient_portal_login.account_note') : 'If you need access, contact your organization administrator.' }}</p>
    </main>
</body>
</html>
