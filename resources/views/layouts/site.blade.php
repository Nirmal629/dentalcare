<!doctype html>
<html lang="en-IN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0b2b45">
    <meta name="description" content="{{ $page['seo']['description'] }}">
    <meta name="robots" content="index, follow">
    <link rel="canonical" href="{{ rtrim(url()->current(), '/') }}/">
    @if (!empty($branding['favicon']))<link rel="icon" type="image/png" sizes="32x32" href="{{ asset($branding['favicon']) }}">@endif
    @if (!empty($branding['icon_192']))<link rel="icon" type="image/png" sizes="192x192" href="{{ asset($branding['icon_192']) }}">@endif
    @if (!empty($branding['apple_touch_icon']))<link rel="apple-touch-icon" sizes="180x180" href="{{ asset($branding['apple_touch_icon']) }}">@endif
    @if (!empty($branding['shortcut_icon']))<link rel="shortcut icon" href="{{ asset($branding['shortcut_icon']) }}">@endif
    <meta property="og:type" content="website">
    <meta property="og:title" content="{{ $page['seo']['title'] }}">
    <meta property="og:description" content="{{ $page['seo']['description'] }}">
    <meta property="og:url" content="{{ rtrim(url()->current(), '/') }}/">
    @if (!empty($page['hero_image']))<meta property="og:image" content="{{ asset($page['hero_image']) }}">@endif
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $page['seo']['title'] }}">
    <meta name="twitter:description" content="{{ $page['seo']['description'] }}">
    @if (!empty($page['hero_image']))<meta name="twitter:image" content="{{ asset($page['hero_image']) }}">@endif
    <title>{{ $page['seo']['title'] }}</title>

    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif

    @stack('head')
</head>
<body style="@if(!empty($theme['primary_color']))--blue: {{ e($theme['primary_color']) }};@endif @if(!empty($theme['accent_color']))--teal: {{ e($theme['accent_color']) }};@endif">
    <div class="brand-loader" role="status" aria-label="{{ data_get($siteCopy, 'shared.loading') }}">
        <div class="brand-loader-orbit">
            @if (!empty($branding['logo']))
                <img src="{{ asset($branding['logo']) }}" alt="{{ $clinic['name'] }}">
            @else
                <span class="brand-loader-name">{{ $clinic['name'] }}</span>
            @endif
        </div>
        <span>{{ data_get($siteCopy, 'shared.loading') }}</span>
    </div>
    <a class="skip-link" href="#main-content">{{ data_get($siteCopy, 'shared.skip_content') }}</a>
    @include('partials.icon-library')
    @include('partials.site-header')
    <main id="main-content">
        @yield('content')
    </main>
    @include('partials.site-footer')
    @stack('scripts')
</body>
</html>
