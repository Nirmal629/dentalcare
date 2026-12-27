<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Access denied</title>
    <style>
        body{margin:0;min-height:100vh;display:grid;place-items:center;background:#f4f7fb;color:#14243b;font:16px/1.5 system-ui,sans-serif}
        main{box-sizing:border-box;width:min(90%,32rem);padding:2rem;background:#fff;border:1px solid #dfe7ef;border-radius:1rem;box-shadow:0 12px 32px #14243b14}
        .code{color:#4b617b;font-weight:600}h1{font-size:1.75rem;margin:.5rem 0}p{color:#4b617b}a{display:inline-block;margin:.5rem 1rem .5rem 0;color:#145ea8;font-weight:600}a:focus-visible{outline:3px solid #145ea8;outline-offset:3px}
    </style>
</head>
<body>
    <main>
        <div class="code">403 · Access denied</div>
        <h1>You do not have access to this page.</h1>
        <p>Contact your organization administrator if you believe you need access.</p>
        @auth
            <a href="{{ route('mfa.continue') }}">Return to your dashboard</a>
        @else
            <a href="{{ route('login') }}">Sign in</a>
        @endauth
        <a href="{{ route('home') }}">Public website</a>
    </main>
</body>
</html>
