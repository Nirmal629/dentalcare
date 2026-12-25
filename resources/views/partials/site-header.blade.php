@php
    $headerPhone = $clinic['phone'] ? preg_replace('/[^0-9+]/', '', $clinic['phone']) : null;
    $headerWhatsapp = $headerPhone ? 'https://wa.me/'.preg_replace('/\D/', '', $clinic['phone']) : null;
@endphp
<header class="site-header">
    <div class="topline">
        <div class="container topline-inner">
            <div class="topline-info">
                <a href="{{ route('locations') }}"><svg class="icon"><use href="#icon-pin"/></svg>Visit our clinic in {{ $clinic['city'] }}</a>
                <span><svg class="icon"><use href="#icon-clock"/></svg>{{ $clinic['hours'] }}</span>
            </div>
            <div class="topline-actions">
                <a class="topline-rating" href="{{ $homepage['reviews_url'] }}" target="_blank" rel="noopener noreferrer" aria-label="Read Endocare's Google reviews">G <span>★</span> {{ $homepage['stories']['review_score'] }}/5 on Google</a>
                @if ($headerPhone)
                    <a href="tel:{{ $headerPhone }}"><svg class="icon"><use href="#icon-phone"/></svg>{{ $clinic['phone'] }}</a>
                @endif
                @if ($headerWhatsapp)
                    <a href="{{ $headerWhatsapp }}" target="_blank" rel="noopener noreferrer"><svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M20.5 11.7a8.6 8.6 0 0 1-12.7 7.5L3 20.5l1.3-4.6a8.6 8.6 0 1 1 16.2-4.2Z"/><path d="M8.2 8.4c.2-.5.4-.5.7-.5h.5c.2 0 .4.1.5.4l.7 1.6c.1.2.1.4 0 .6l-.5.6c-.2.2-.2.4-.1.6.4.7 1 1.3 1.7 1.7.2.1.4.1.6-.1l.6-.7c.2-.2.4-.2.6-.1l1.5.7c.3.1.4.3.4.5 0 .4-.2 1-.6 1.3-.4.4-1 .6-1.6.5-1-.2-2.2-.7-3.4-1.8-1.4-1.3-2.1-2.7-2.3-3.6-.2-.7.1-1.4.7-1.7Z"/></svg>WhatsApp us</a>
                @endif
            </div>
        </div>
    </div>
    <div class="container nav-wrap">
        <a class="brand" href="{{ route('home') }}" aria-label="{{ $clinic['name'] }} home">
            <img class="brand-logo" src="{{ asset('images/endocare-logo.svg') }}" alt="" width="2172" height="533">
        </a>

        <button class="menu-toggle" type="button" aria-controls="primary-navigation" aria-expanded="false" aria-label="Open navigation">
            <svg class="icon menu-open"><use href="#icon-menu"/></svg>
            <svg class="icon menu-close"><use href="#icon-close"/></svg>
        </button>

        <nav class="primary-navigation" id="primary-navigation" aria-label="Main navigation">
            <a href="{{ route('home') }}" @if (request()->routeIs('home')) aria-current="page" @endif>Home</a>
            <a href="{{ route('about') }}" @if (request()->routeIs('about')) aria-current="page" @endif>About</a>
            <details class="nav-dropdown nav-dropdown-services @if (request()->routeIs('services', 'service.show')) is-active @endif">
                <summary>Services <svg class="icon"><use href="#icon-arrow"/></svg></summary>
                <div class="nav-dropdown-menu nav-services-menu">
                    <div class="nav-services-grid">
                    @foreach (config('pages.services', []) as $slug => $service)
                        <a class="nav-service-link" href="{{ route('service.show', ['slug' => $slug]) }}">
                            <span class="nav-service-icon"><svg class="icon"><use href="#{{ $service['nav_icon'] ?? 'icon-tooth' }}"/></svg></span>
                            <span>{{ $service['nav_title'] }}</span>
                        </a>
                    @endforeach
                    </div>
                    <div class="nav-services-footer">
                        <a class="nav-services-all" href="{{ route('services') }}">View all services <svg class="icon"><use href="#icon-arrow"/></svg></a>
                        <span>Not sure what treatment you need? <a href="{{ route('contact') }}#appointment">Book a consultation</a></span>
                    </div>
                </div>
            </details>
            <a href="{{ route('gallery') }}" @if (request()->routeIs('gallery')) aria-current="page" @endif>Gallery</a>
            <details class="nav-dropdown @if (request()->routeIs('locations', 'location.show')) is-active @endif">
                <summary>Locations <svg class="icon"><use href="#icon-arrow"/></svg></summary>
                <div class="nav-dropdown-menu">
                    @foreach (config('pages.locations', []) as $slug => $location)
                        <a href="{{ route('location.show', ['slug' => $slug]) }}">{{ $location['nav_title'] }}</a>
                    @endforeach
                    <a href="{{ route('locations') }}">All locations</a>
                </div>
            </details>
            <a href="{{ route('blog') }}" @if (request()->routeIs('blog')) aria-current="page" @endif>Blog</a>
            <a href="{{ route('products.public') }}" @if (request()->routeIs('products.public')) aria-current="page" @endif>Our Products</a>
            <a href="{{ route('contact') }}" @if (request()->routeIs('contact')) aria-current="page" @endif>Contact</a>
        </nav>

        <a class="button button-small button-primary nav-cta" href="{{ route('contact') }}#appointment">
            Book Appointment <svg class="icon"><use href="#icon-arrow-up-right"/></svg>
        </a>
    </div>
</header>
