<!doctype html>
<html lang="en-IN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0b2b45">
    <meta name="description" content="{{ $page['seo']['description'] }}">
    <meta name="robots" content="index, follow">
    <link rel="canonical" href="{{ rtrim(url()->current(), '/') }}/">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset($branding['favicon'] ?? 'favicon-32.png') }}?v=2">
    <link rel="icon" type="image/png" sizes="192x192" href="{{ asset('favicon-192.png') }}?v=2">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}?v=2">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}?v=2">
    <meta property="og:type" content="website">
    <meta property="og:title" content="{{ $page['seo']['title'] }}">
    <meta property="og:description" content="{{ $page['seo']['description'] }}">
    <meta property="og:url" content="{{ rtrim(url()->current(), '/') }}/">
    <meta property="og:image" content="{{ asset($page['hero_image'] ?? 'images/clinic-hero.webp') }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $page['seo']['title'] }}">
    <meta name="twitter:description" content="{{ $page['seo']['description'] }}">
    <meta name="twitter:image" content="{{ asset($page['hero_image'] ?? 'images/clinic-hero.webp') }}">
    <title>{{ $page['seo']['title'] }}</title>

    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif

    @stack('head')
</head>
<body style="@if(!empty($theme['primary_color']))--blue: {{ e($theme['primary_color']) }};@endif @if(!empty($theme['accent_color']))--teal: {{ e($theme['accent_color']) }};@endif">
    <div class="brand-loader" role="status" aria-label="Loading Endocare Dental">
        <div class="brand-loader-orbit"><img src="{{ asset(($branding['logo'] ?? null) ?: 'images/endocare-logo.svg') }}" alt="{{ $clinic['name'] ?? 'Clinic' }}"></div>
        <span>Preparing your smile care</span>
    </div>
    <a class="skip-link" href="#main-content">Skip to content</a>
    @include('partials.icon-library')
    @include('partials.site-header')
    <main id="main-content">
        @yield('content')
    </main>
    @include('partials.site-footer')
    @stack('scripts')
</body>
</html>
