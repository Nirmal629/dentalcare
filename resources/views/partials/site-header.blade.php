<header class="site-header">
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
            <a href="{{ route('contact') }}" @if (request()->routeIs('contact')) aria-current="page" @endif>Contact</a>
        </nav>

        <a class="button button-small button-primary nav-cta" href="{{ route('contact') }}#appointment">
            Book Appointment <svg class="icon"><use href="#icon-arrow-up-right"/></svg>
        </a>
    </div>
</header>
