<section class="appointment-section page-booking-section">
    <div class="container">
        <div class="page-section-heading">
            <p class="eyebrow"><span class="eyebrow-dot"></span>Book in 30 seconds</p>
            <h2>Book a visit at Endocare near you.</h2>
            <p>Share your contact details and treatment concern. The clinic will confirm the next available appointment.</p>
        </div>
        <div class="page-booking-grid">
            <aside class="appointment-aside">
                <div class="appointment-aside-top">
                    <p class="eyebrow eyebrow-light">Visit our clinic</p>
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
                        <span><small>Call the clinic</small><strong>{{ $clinic['phone'] }}</strong></span>
                    </a>
                @endif
            </aside>
            @include('partials.appointment-form')
        </div>
    </div>
</section>
