@php
    $patientMembership = auth()->check() ? auth()->user()->activeOrganizations()->first() : null;
    $patientPortalDashboardUrl = $patientMembership
        && \App\Models\Role::query()->whereKey($patientMembership->pivot->role_id)->where('organization_id', $patientMembership->id)->where('key', 'patient')->exists()
            ? route('patient.dashboard')
            : null;
    $headerPhone = $clinic['phone'] ? preg_replace('/[^0-9+]/', '', $clinic['phone']) : null;
    $headerWhatsapp = $headerPhone ? 'https://wa.me/'.preg_replace('/\D/', '', $clinic['phone']) : null;
@endphp
<header class="site-header">
    <div class="topline">
        <div class="container topline-inner">
            <div class="topline-info">
                <a href="{{ route('locations') }}"><svg class="icon"><use href="#icon-pin"/></svg>{{ data_get($siteCopy, 'shared.header.visit_prefix') }} {{ $clinic['city'] }}</a>
                <span><svg class="icon"><use href="#icon-clock"/></svg>{{ $clinic['hours'] }}</span>
            </div>
            <div class="topline-actions">
                <a class="topline-rating" href="{{ $homepage['reviews_url'] }}" target="_blank" rel="noopener noreferrer" aria-label="{{ data_get($siteCopy, 'shared.header.reviews_aria') }}">G <span>★</span> {{ $homepage['stories']['review_score'] }}{{ data_get($siteCopy, 'shared.header.google_rating_suffix') }}</a>
                @if ($headerPhone)
                    <a href="tel:{{ $headerPhone }}"><svg class="icon"><use href="#icon-phone"/></svg>{{ $clinic['phone'] }}</a>
                @endif
                @if ($headerWhatsapp)
                    <a href="{{ $headerWhatsapp }}" target="_blank" rel="noopener noreferrer"><svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M20.5 11.7a8.6 8.6 0 0 1-12.7 7.5L3 20.5l1.3-4.6a8.6 8.6 0 1 1 16.2-4.2Z"/><path d="M8.2 8.4c.2-.5.4-.5.7-.5h.5c.2 0 .4.1.5.4l.7 1.6c.1.2.1.4 0 .6l-.5.6c-.2.2-.2.4-.1.6.4.7 1 1.3 1.7 1.7.2.1.4.1.6-.1l.6-.7c.2-.2.4-.2.6-.1l1.5.7c.3.1.4.3.4.5 0 .4-.2 1-.6 1.3-.4.4-1 .6-1.6.5-1-.2-2.2-.7-3.4-1.8-1.4-1.3-2.1-2.7-2.3-3.6-.2-.7.1-1.4.7-1.7Z"/></svg>{{ data_get($siteCopy, 'shared.header.whatsapp') }}</a>
                @endif
            </div>
        </div>
    </div>
    <div class="container nav-wrap">
        <a class="brand" href="{{ route('home') }}" aria-label="{{ str_replace('{clinic}', $clinic['name'], data_get($siteCopy, 'shared.header.logo_home_aria')) }}">
            @if (!empty($branding['logo']))
                <img class="brand-logo" src="{{ asset($branding['logo']) }}" alt="{{ $clinic['name'] }}" width="2172" height="533">
            @else
                <span class="brand-name">{{ $clinic['name'] }}</span>
            @endif
        </a>

        <button class="menu-toggle" type="button" aria-controls="primary-navigation" aria-expanded="false" aria-label="{{ data_get($siteCopy, 'shared.header.open_menu') }}" data-open-label="{{ data_get($siteCopy, 'shared.header.open_menu') }}" data-close-label="{{ data_get($siteCopy, 'shared.header.close_menu') }}">
            <svg class="icon menu-open"><use href="#icon-menu"/></svg>
            <svg class="icon menu-close"><use href="#icon-close"/></svg>
        </button>
        @if ($patientPortalDashboardUrl)
            <a class="button button-small button-outline patient-portal-mobile" href="{{ $patientPortalDashboardUrl }}" aria-label="Patient dashboard" title="Patient dashboard"><svg class="icon" aria-hidden="true"><use href="#icon-dashboard"/></svg></a>
            <form class="patient-logout-mobile" method="post" action="{{ route('logout') }}">
                @csrf
                <button class="button button-small button-outline" type="submit" aria-label="Log out" title="Log out"><svg class="icon" aria-hidden="true"><use href="#icon-logout"/></svg></button>
            </form>
        @elseif (auth()->guest())
            <a class="button button-small button-outline patient-portal-mobile" href="{{ route('patient.login') }}" aria-label="{{ data_get($siteCopy, 'shared.header.patient_portal_aria') }}">
                {{ data_get($siteCopy, 'shared.header.patient_portal_short') }}
            </a>
        @endif

        <nav class="primary-navigation" id="primary-navigation" aria-label="{{ data_get($siteCopy, 'shared.header.navigation_aria') }}">
            @foreach (collect($navigation['primary'] ?? [])->sortBy('sort_order') as $item)
                @if ($item['enabled'] ?? true)
                    @if (($item['type'] ?? 'link') === 'services')
                        <details class="nav-dropdown nav-dropdown-services @if (request()->routeIs('services', 'service.show')) is-active @endif">
                            <summary>{{ $item['label'] }} <svg class="icon"><use href="#icon-arrow"/></svg></summary>
                            <div class="nav-dropdown-menu nav-services-menu">
                                <div class="nav-services-grid">
                                @foreach ($pages['services'] ?? [] as $slug => $service)
                                    <a class="nav-service-link" href="{{ route('service.show', ['slug' => $slug]) }}">
                                        <span class="nav-service-icon"><svg class="icon"><use href="#{{ $service['nav_icon'] ?? 'icon-tooth' }}"/></svg></span>
                                        <span>{{ $service['nav_title'] }}</span>
                                    </a>
                                @endforeach
                                </div>
                                <div class="nav-services-footer">
                                    <a class="nav-services-all" href="{{ route('services') }}">{{ $navigation['services_label'] ?? data_get($siteCopy, 'home.services.all_cta') }} <svg class="icon"><use href="#icon-arrow"/></svg></a>
                                    <span>{{ $navigation['services_note'] ?? '' }} <a href="{{ route('contact') }}#appointment">{{ $navigation['services_cta'] ?? data_get($siteCopy, 'pages.service.consultation') }}</a></span>
                                </div>
                            </div>
                        </details>
                    @elseif (($item['type'] ?? 'link') === 'locations')
                        <details class="nav-dropdown @if (request()->routeIs('locations', 'location.show')) is-active @endif">
                            <summary>{{ $item['label'] }} <svg class="icon"><use href="#icon-arrow"/></svg></summary>
                            <div class="nav-dropdown-menu">
                                @foreach ($pages['locations'] ?? [] as $slug => $location)
                                    <a href="{{ route('location.show', ['slug' => $slug]) }}">{{ $location['nav_title'] }}</a>
                                @endforeach
                                <a href="{{ route('locations') }}">{{ $navigation['locations_all_label'] ?? data_get($siteCopy, 'pages.breadcrumb_locations') }}</a>
                            </div>
                        </details>
                    @else
                        <a href="{{ route($item['route']) }}" @if (request()->routeIs($item['route'])) aria-current="page" @endif>{{ $item['label'] }}</a>
                    @endif
                @endif
            @endforeach
            @if ($patientPortalDashboardUrl)
                <a href="{{ $patientPortalDashboardUrl }}" aria-label="Patient dashboard" title="Patient dashboard"><svg class="icon" aria-hidden="true"><use href="#icon-dashboard"/></svg></a>
                <form class="patient-logout-nav" method="post" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" aria-label="Log out" title="Log out"><svg class="icon" aria-hidden="true"><use href="#icon-logout"/></svg></button>
                </form>
            @elseif (auth()->guest())
                <a href="{{ route('patient.login') }}" aria-label="{{ data_get($siteCopy, 'shared.header.patient_portal_aria') }}">
                    {{ data_get($siteCopy, 'shared.header.patient_portal') }}
                </a>
            @endif
        </nav>

        <a class="button button-small button-primary nav-cta" href="{{ $appointmentUrl ?? route('contact').'#appointment' }}">
            {{ ($appointmentAvailable ?? false) ? ($navigation['appointment_cta'] ?? data_get($siteCopy, 'shared.header.appointment_cta')) : data_get($siteCopy, 'shared.header.appointment_cta_unavailable') }} <svg class="icon"><use href="#icon-arrow-up-right"/></svg>
        </a>
    </div>
</header>
