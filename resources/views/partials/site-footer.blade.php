@php
    $footerPhoneLink = $clinic['phone'] ? preg_replace('/[^0-9+]/', '', $clinic['phone']) : null;
    $footerWhatsappLink = $footerPhoneLink ? 'https://wa.me/'.preg_replace('/\D/', '', $clinic['phone']) : null;
    $footerMapLink = $homepage['location']['map_url'] ?: 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($clinic['address']);
@endphp
<footer class="site-footer">
    <section class="footer-cta" aria-label="{{ data_get($siteCopy, 'shared.footer.cta_aria') }}">
        <div class="container footer-cta-inner">
            <div>
                <h2>{{ data_get($siteCopy, 'shared.footer.cta_title') }}</h2>
                <p>{{ data_get($siteCopy, 'shared.footer.cta_description') }}</p>
            </div>
            <div class="footer-cta-actions">
                <a class="button button-light" href="{{ $appointmentUrl ?? route('contact').'#appointment' }}">{{ ($appointmentAvailable ?? false) ? data_get($siteCopy, 'shared.footer.book') : data_get($siteCopy, 'shared.footer.book_unavailable') }} <svg class="icon"><use href="#icon-arrow-up-right"/></svg></a>
                @if ($footerPhoneLink)
                    <a class="button button-ghost" href="tel:{{ $footerPhoneLink }}"><svg class="icon"><use href="#icon-phone"/></svg>{{ data_get($siteCopy, 'shared.footer.call') }}</a>
                @endif
            </div>
        </div>
    </section>
    <div class="container footer-main">
        <div class="footer-brand">
            <a class="brand brand-footer" href="{{ route('home') }}">
                <span class="footer-logo-wrap">
                    @if (!empty($branding['logo']))
                        <img class="brand-logo" src="{{ asset($branding['logo']) }}" alt="{{ $clinic['name'] }}" width="2172" height="533">
                    @else
                        <strong>{{ $clinic['name'] }}</strong>
                    @endif
                </span>
            </a>
            <p>{{ str_replace('{city}', $clinic['city'], data_get($siteCopy, 'shared.footer.brand_description')) }}</p>
        </div>
        <div class="footer-column">
            <h2>{{ $navigation['footer']['services']['label'] ?? data_get($siteCopy, 'shared.footer.services_label') }}</h2>
            @foreach (array_slice($pages['services'] ?? [], 0, 7, true) as $slug => $service)
                <a href="{{ route('service.show', ['slug' => $slug]) }}">{{ $service['nav_title'] }}</a>
            @endforeach
        </div>
        <div class="footer-column">
            <h2>{{ $navigation['footer']['company']['label'] ?? data_get($siteCopy, 'shared.footer.company_label') }}</h2>
            @foreach ($navigation['footer']['company']['items'] ?? [] as $item)
                <a href="{{ route($item['route']) }}@if(!empty($item['fragment']))#{{ $item['fragment'] }}@endif">{{ $item['label'] }}</a>
            @endforeach
        </div>
        <div class="footer-column">
            <h2>{{ $navigation['footer']['help']['label'] ?? data_get($siteCopy, 'shared.footer.help_label') }}</h2>
            @foreach ($navigation['footer']['help']['items'] ?? [] as $item)
                <a href="{{ route($item['route']) }}@if(!empty($item['fragment']))#{{ $item['fragment'] }}@endif">{{ $item['label'] }}</a>
            @endforeach
            <a href="{{ $homepage['instagram']['url'] }}" target="_blank" rel="noopener noreferrer">{{ data_get($siteCopy, 'shared.footer.instagram_prefix') }} {{ $homepage['instagram']['handle'] }}</a>
        </div>
        <div class="footer-column footer-contact">
            <h2>{{ $navigation['footer']['visit_label'] ?? data_get($siteCopy, 'shared.footer.visit') }}</h2>
            <p><svg class="icon"><use href="#icon-pin"/></svg>{{ $clinic['address'] }}</p>
            <a href="{{ $footerMapLink }}" target="_blank" rel="noopener noreferrer">{{ data_get($siteCopy, 'shared.footer.directions') }} <svg class="icon"><use href="#icon-arrow-up-right"/></svg></a>
            @if ($footerPhoneLink)
                <a href="tel:{{ $footerPhoneLink }}"><svg class="icon"><use href="#icon-phone"/></svg>{{ $clinic['phone'] }}</a>
            @endif
            <p><svg class="icon"><use href="#icon-clock"/></svg>{{ $clinic['hours'] }}</p>
        </div>
    </div>
    <div class="container footer-bottom">
        <p>{{ $navigation['footer']['copyright'] ?? ('© '.now()->year.' '.$clinic['name'].'. All rights reserved.') }}</p>
        <p>{{ data_get($siteCopy, 'shared.footer.disclaimer') }}</p>
        <a href="#main-content" class="back-to-top">{{ data_get($siteCopy, 'shared.footer.back_to_top') }} ↑</a>
    </div>
</footer>
@if ($footerPhoneLink)
    <nav class="floating-contact-actions" aria-label="{{ data_get($siteCopy, 'shared.footer.quick_contact') }}">
        <a class="floating-contact floating-whatsapp" href="{{ $footerWhatsappLink }}?text={{ rawurlencode(str_replace('{clinic}', $clinic['name'], data_get($siteCopy, 'shared.footer.whatsapp_message'))) }}" target="_blank" rel="noopener noreferrer" aria-label="{{ data_get($siteCopy, 'shared.footer.whatsapp_aria') }}">
            <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M20.5 11.7a8.6 8.6 0 0 1-12.7 7.5L3 20.5l1.3-4.6a8.6 8.6 0 1 1 16.2-4.2Z"/><path d="M8.2 8.4c.2-.5.4-.5.7-.5h.5c.2 0 .4.1.5.4l.7 1.6c.1.2.1.4 0 .6l-.5.6c-.2.2-.2.4-.1.6.4.7 1 1.3 1.7 1.7.2.1.4.1.6-.1l.6-.7c.2-.2.4-.2.6-.1l1.5.7c.3.1.4.3.4.5 0 .4-.2 1-.6 1.3-.4.4-1 .6-1.6.5-1-.2-2.2-.7-3.4-1.8-1.4-1.3-2.1-2.7-2.3-3.6-.2-.7.1-1.4.7-1.7Z"/></svg>
        </a>
        <a class="floating-contact floating-call" href="tel:{{ $footerPhoneLink }}" aria-label="{{ data_get($siteCopy, 'shared.footer.call_aria') }}">
            <svg class="icon"><use href="#icon-phone"/></svg>
        </a>
    </nav>
@endif

    @if(request()->routeIs('home','about','services','service.show','gallery','locations','location.show','blog','contact'))
        <div class="analytics-choice" hidden data-endpoint="{{ URL::temporarySignedRoute('website.events', now()->addHours(2), ['page' => request()->path()]) }}" data-token="{{ csrf_token() }}">
            <label><input type="checkbox"> {{ data_get($siteCopy, 'shared.footer.analytics_consent') }}</label>
        </div>
    @endif
