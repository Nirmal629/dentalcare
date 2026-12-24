<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Staff sign in | Endocare</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="workspace-body">
    <main class="workspace-auth">
        <a href="{{ route('home') }}" class="workspace-brand"><img src="{{ asset('images/endocare-logo.svg') }}" alt="Endocare Dental"></a>
        <section class="workspace-panel">
            <p class="eyebrow">Secure clinic workspace</p>
            <h1>Welcome back.</h1>
            <p>Sign in with your individual staff account.</p>
            <form method="post" action="{{ route('login.store') }}">
                @csrf
                @if ($errors->any()) <div class="workspace-error" role="alert">{{ $errors->first() }}</div> @endif
                <label>Email address<input type="email" name="email" autocomplete="username" required autofocus value="{{ old('email') }}"></label>
                <label>Password<input type="password" name="password" autocomplete="current-password" required></label>
                <a href="{{ route('password.request') }}">Forgot password?</a>
                <button class="button button-primary" type="submit">Sign in</button>
            </form>
        </section>
        <p class="workspace-footnote">If you need access, contact your organization administrator.</p>
    </main>
</body>
</html>
