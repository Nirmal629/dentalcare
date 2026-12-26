<section class="appointment-section page-booking-section">
    <div class="container">
        <div class="page-section-heading">
            <p class="eyebrow"><span class="eyebrow-dot"></span>{{ data_get($siteCopy, 'pages.booking.eyebrow') }}</p>
            <h2>{{ data_get($siteCopy, 'pages.booking.title') }}</h2>
            <p>{{ data_get($siteCopy, 'pages.booking.description') }}</p>
        </div>
        <div class="page-booking-grid">
            <aside class="appointment-aside">
                <div class="appointment-aside-top">
                    <p class="eyebrow eyebrow-light">{{ data_get($siteCopy, 'pages.booking.visit') }}</p>
                    <h3>{{ $clinic['name'] }}</h3>
                    <div class="working-hours-list">
                        @foreach ($clinic['hours_schedule'] as $schedule)
                            <div><strong>{{ $schedule['days'] }}</strong><span>{{ $schedule['hours'] }}</span></div>
                        @endforeach
                    </div>
                    <p>{{ $clinic['address'] }}</p>
                </div>
                @if ($phoneLink)
                    <a class="appointment-emergency" href="tel:{{ $phoneLink }}">
                        <span class="emergency-icon"><svg class="icon"><use href="#icon-phone"/></svg></span>
                        <span><small>{{ data_get($siteCopy, 'pages.booking.call') }}</small><strong>{{ $clinic['phone'] }}</strong></span>
                    </a>
                @endif
            </aside>
            @include('partials.appointment-form')
        </div>
    </div>
</section>
