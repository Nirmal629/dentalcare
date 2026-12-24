<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Account security</title>@vite(['resources/css/app.css','resources/js/app.js'])</head>
<body class="workspace-body"><main class="workspace-auth"><section class="workspace-panel">
<p class="eyebrow">Account security</p>
@if($verified)
    <h1>Two-step verification is on</h1>
    @if($codes)
        <p>Save these single-use recovery codes somewhere private. They will only appear once.</p>
        @foreach($codes as $value)<div><code>{{ $value }}</code></div>@endforeach
    @endif
    <a class="button button-primary" href="{{ route('mfa.continue') }}">Continue to dashboard</a>
@else
    <h1>{{ $secret ? 'Set up your authenticator' : 'Verify your sign-in' }}</h1>
    @if($secret)
        <p>Add a time-based account in your authenticator app using this setup key.</p>
        <code style="overflow-wrap:anywhere">{{ $secret }}</code>
    @endif
    @if($errors->any())<p role="alert">{{ $errors->first() }}</p>@endif
    <form method="post" action="{{ route('mfa.verify') }}">@csrf
        <label>{{ $secret ? 'Six-digit code' : 'Authenticator or recovery code' }}
            <input name="code" autocomplete="one-time-code" maxlength="20" required autofocus>
        </label>
        <button class="button button-primary">Verify</button>
    </form>
@endif
<form method="post" action="{{ route('logout') }}">@csrf<button>Sign out</button></form>
</section></main></body></html>