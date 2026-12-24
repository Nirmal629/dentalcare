@php
    $footerPhoneLink = $clinic['phone'] ? preg_replace('/[^0-9+]/', '', $clinic['phone']) : null;
    $footerWhatsappLink = $footerPhoneLink ? 'https://wa.me/'.preg_replace('/\D/', '', $clinic['phone']) : null;
    $footerMapLink = $homepage['location']['map_url'] ?: 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($clinic['address']);
@endphp
<footer class="site-footer">
    <section class="footer-cta" aria-label="Book an appointment">
        <div class="container footer-cta-inner">
            <div>
                <h2>Thoughtful dental care starts with a conversation.</h2>
                <p>Talk with our team about your needs and the right next step.</p>
            </div>
            <div class="footer-cta-actions">
                <a class="button button-light" href="{{ route('contact') }}#appointment">Book an appointment <svg class="icon"><use href="#icon-arrow-up-right"/></svg></a>
                @if ($footerPhoneLink)
                    <a class="button button-ghost" href="tel:{{ $footerPhoneLink }}"><svg class="icon"><use href="#icon-phone"/></svg>Call us</a>
                @endif
            </div>
        </div>
    </section>
    <div class="container footer-main">
        <div class="footer-brand">
            <a class="brand brand-footer" href="{{ route('home') }}">
                <span class="footer-logo-wrap"><img class="brand-logo" src="{{ asset('images/endocare-logo.svg') }}" alt="" width="2172" height="533"></span>
            </a>
            <p>Thoughtful dental care, clear guidance and a more comfortable experience in {{ $clinic['city'] }}.</p>
        </div>
        <div class="footer-column">
            <h2>Services</h2>
            @foreach (array_slice(config('pages.services', []), 0, 7, true) as $slug => $service)
                <a href="{{ route('service.show', ['slug' => $slug]) }}">{{ $service['nav_title'] }}</a>
            @endforeach
        </div>
        <div class="footer-column">
            <h2>Company</h2>
            <a href="{{ route('home') }}">Home</a>
            <a href="{{ route('about') }}">About</a>
            <a href="{{ route('gallery') }}">Gallery</a>
            <a href="{{ route('blog') }}">Blog</a>
            <a href="{{ route('contact') }}">Contact</a>
        </div>
        <div class="footer-column">
            <h2>Help</h2>
            <a href="{{ route('locations') }}">Locations</a>
            <a href="{{ route('contact') }}#appointment">Book appointment</a>
            <a href="{{ $homepage['instagram']['url'] }}" target="_blank" rel="noopener noreferrer">Instagram {{ $homepage['instagram']['handle'] }}</a>
        </div>
        <div class="footer-column footer-contact">
            <h2>Visit us</h2>
            <p><svg class="icon"><use href="#icon-pin"/></svg>{{ $clinic['address'] }}</p>
            <a href="{{ $footerMapLink }}" target="_blank" rel="noopener noreferrer">Get directions <svg class="icon"><use href="#icon-arrow-up-right"/></svg></a>
            @if ($footerPhoneLink)
                <a href="tel:{{ $footerPhoneLink }}"><svg class="icon"><use href="#icon-phone"/></svg>{{ $clinic['phone'] }}</a>
            @endif
            <p><svg class="icon"><use href="#icon-clock"/></svg>{{ $clinic['hours'] }}</p>
        </div>
    </div>
    <div class="container footer-bottom">
        <p>© {{ now()->year }} {{ $clinic['name'] }}. All rights reserved.</p>
        <p>Information on this site is general in nature and is not a substitute for professional dental advice.</p>
        <a href="#main-content" class="back-to-top">Back to top ↑</a>
    </div>
</footer>
@if ($footerPhoneLink)
    <nav class="floating-contact-actions" aria-label="Quick contact">
        <a class="floating-contact floating-whatsapp" href="{{ $footerWhatsappLink }}?text={{ rawurlencode('Hello, I would like to contact '.$clinic['name'].'.') }}" target="_blank" rel="noopener noreferrer" aria-label="Message the clinic on WhatsApp">
            <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M20.5 11.7a8.6 8.6 0 0 1-12.7 7.5L3 20.5l1.3-4.6a8.6 8.6 0 1 1 16.2-4.2Z"/><path d="M8.2 8.4c.2-.5.4-.5.7-.5h.5c.2 0 .4.1.5.4l.7 1.6c.1.2.1.4 0 .6l-.5.6c-.2.2-.2.4-.1.6.4.7 1 1.3 1.7 1.7.2.1.4.1.6-.1l.6-.7c.2-.2.4-.2.6-.1l1.5.7c.3.1.4.3.4.5 0 .4-.2 1-.6 1.3-.4.4-1 .6-1.6.5-1-.2-2.2-.7-3.4-1.8-1.4-1.3-2.1-2.7-2.3-3.6-.2-.7.1-1.4.7-1.7Z"/></svg>
        </a>
        <a class="floating-contact floating-call" href="tel:{{ $footerPhoneLink }}" aria-label="Call the clinic">
            <svg class="icon"><use href="#icon-phone"/></svg>
        </a>
    </nav>
@endif

    @if(request()->routeIs('home','about','services','service.show','gallery','locations','location.show','blog','contact'))
        <div class="analytics-choice" hidden data-endpoint="{{ URL::temporarySignedRoute('website.events', now()->addHours(2), ['page' => request()->path()]) }}" data-token="{{ csrf_token() }}">
            <label><input type="checkbox"> Share page views and link clicks to help improve this website</label>
        </div>
    @endif
