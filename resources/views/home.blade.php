@php
    $phoneLink = $clinic['phone'] ? preg_replace('/[^0-9+]/', '', $clinic['phone']) : null;
    $whatsappLink = $phoneLink ? 'https://wa.me/'.preg_replace('/\D/', '', $clinic['phone']) : null;
    $mapLink = $homepage['location']['map_url'] ?: 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($clinic['address']);
    $mapEmbedUrl = $homepage['location']['map_embed_url'];
    $structuredData = [
        '@context' => 'https://schema.org',
        '@type' => 'Dentist',
        'name' => $clinic['name'],
        'url' => route('home'),
        'description' => $homepage['seo']['description'],
        'address' => [
            '@type' => 'PostalAddress',
            'addressLocality' => $clinic['city'],
            'addressRegion' => $clinic['region'],
            'addressCountry' => $clinic['country'],
        ],
        'areaServed' => [
            '@type' => 'City',
            'name' => $clinic['city'],
        ],
    ];

    if ($clinic['phone']) {
        $structuredData['telephone'] = $clinic['phone'];
    }

    if ($clinic['email']) {
        $structuredData['email'] = $clinic['email'];
    }

    $faqStructuredData = [
        '@context' => 'https://schema.org',
        '@type' => 'FAQPage',
        'mainEntity' => collect($homepage['faqs'])->map(fn ($faq) => [
            '@type' => 'Question',
            'name' => $faq['question'],
            'acceptedAnswer' => [
                '@type' => 'Answer',
                'text' => $faq['answer'],
            ],
        ])->all(),
    ];
@endphp
<!doctype html>
<html lang="en-IN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0b2b45">
    <meta name="description" content="{{ $homepage['seo']['description'] }}">
    <meta name="robots" content="index, follow">
    <link rel="canonical" href="{{ route('home') }}">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset($branding['favicon'] ?: 'favicon-32.png') }}?v=2">
    <link rel="icon" type="image/png" sizes="192x192" href="{{ asset('favicon-192.png') }}?v=2">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}?v=2">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}?v=2">

    <meta property="og:type" content="website">
    <meta property="og:title" content="{{ $homepage['seo']['title'] }}">
    <meta property="og:description" content="{{ $homepage['seo']['description'] }}">
    <meta property="og:url" content="{{ route('home') }}">
    <meta property="og:image" content="{{ asset($homepage['hero']['image']) }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $homepage['seo']['title'] }}">
    <meta name="twitter:description" content="{{ $homepage['seo']['description'] }}">
    <meta name="twitter:image" content="{{ asset($homepage['hero']['image']) }}">

    <title>{{ $homepage['seo']['title'] }}</title>

    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif

    <script type="application/ld+json">@json($structuredData)</script>
    <script type="application/ld+json">@json($faqStructuredData)</script>
</head>
<body style="@if(!empty($theme['primary_color']))--blue: {{ e($theme['primary_color']) }};@endif @if(!empty($theme['accent_color']))--teal: {{ e($theme['accent_color']) }};@endif">
@if($cmsEmpty)<div role="status" style="padding:12px 18px;background:#fff7ed;color:#9a3412;text-align:center;font-size:13px">Website content is being configured for this clinic.</div>@endif
    <div class="brand-loader" role="status" aria-label="Loading Endocare Dental">
        <div class="brand-loader-orbit"><img src="{{ asset($branding['logo'] ?: 'images/endocare-logo.svg') }}" alt="{{ $clinic['name'] }}"></div>
        <span>Preparing your smile care</span>
    </div>
    <a class="skip-link" href="#main-content">Skip to content</a>

    <svg class="icon-library" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
        <symbol id="icon-tooth" viewBox="0 0 24 24"><path d="M12 3.2c-1.6-1.4-4.1-1.5-5.8-.2-2 1.6-2 4.3-1.2 6.6.6 1.7 1.2 2.9 1.7 5.2.4 1.9.9 5 2.3 5 .9 0 1.2-1.2 1.6-2.6.3-1.2.7-2.5 1.4-2.5s1.1 1.3 1.4 2.5c.4 1.4.7 2.6 1.6 2.6 1.4 0 1.9-3.1 2.3-5 .5-2.3 1.1-3.5 1.7-5.2.8-2.3.8-5-1.2-6.6-1.7-1.3-4.2-1.2-5.8.2Z"/><path d="M8.2 6.1c1-.7 2.1-.7 3.1-.1"/></symbol>
        <symbol id="icon-heart" viewBox="0 0 24 24"><path d="M20.8 8.7c0 5.1-8.8 10.1-8.8 10.1S3.2 13.8 3.2 8.7a4.6 4.6 0 0 1 8.8-1.8 4.6 4.6 0 0 1 8.8 1.8Z"/></symbol>
        <symbol id="icon-spark" viewBox="0 0 24 24"><path d="m12 2 1.8 7.2L21 11l-7.2 1.8L12 20l-1.8-7.2L3 11l7.2-1.8L12 2Z"/><path d="m19 16 .8 2.2L22 19l-2.2.8L19 22l-.8-2.2L16 19l2.2-.8L19 16Z"/></symbol>
        <symbol id="icon-shield" viewBox="0 0 24 24"><path d="M12 3 20 6v5.5c0 5.3-3.4 8.2-8 9.5-4.6-1.3-8-4.2-8-9.5V6l8-3Z"/><path d="m8.5 12 2.3 2.3 4.8-5"/></symbol>
        <symbol id="icon-implant" viewBox="0 0 24 24"><path d="M6 4h12M7 7h10M8 10h8l-1 9-2-4-1 4-2-4-2 4-1-9Z"/><path d="M9 4v3m6-3v3"/></symbol>
        <symbol id="icon-align" viewBox="0 0 24 24"><path d="M4 5h16M4 19h16M7 5v4a5 5 0 0 0 10 0V5M7 19v-4a5 5 0 0 1 10 0v4"/><path d="M10 12h4"/></symbol>
        <symbol id="icon-child" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M5 21a7 7 0 0 1 14 0M10 8h.01M14 8h.01M10 10.5c1.2 1 2.8 1 4 0"/></symbol>
        <symbol id="icon-arrow" viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6"/></symbol>
        <symbol id="icon-arrow-up-right" viewBox="0 0 24 24"><path d="M7 17 17 7M7 7h10v10"/></symbol>
        <symbol id="icon-pin" viewBox="0 0 24 24"><path d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/></symbol>
        <symbol id="icon-phone" viewBox="0 0 24 24"><path d="M7 3H4.5a1.5 1.5 0 0 0-1.5 1.7C4 13 11 20 19.3 21a1.5 1.5 0 0 0 1.7-1.5V17l-5-2-1.5 2a15 15 0 0 1-5.5-5.5l2-1.5-2-5Z"/></symbol>
        <symbol id="icon-mail" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m4 7 8 6 8-6"/></symbol>
        <symbol id="icon-clock" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></symbol>
        <symbol id="icon-calendar" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18M8 14h.01M12 14h.01M16 14h.01M8 17h.01M12 17h.01"/></symbol>
        <symbol id="icon-check" viewBox="0 0 24 24"><path d="m5 12 4 4L19 6"/></symbol>
        <symbol id="icon-menu" viewBox="0 0 24 24"><path d="M4 7h16M4 12h16M4 17h16"/></symbol>
        <symbol id="icon-close" viewBox="0 0 24 24"><path d="m6 6 12 12M18 6 6 18"/></symbol>
    </svg>

    @include('partials.site-header')

    <main id="main-content">
        <section class="welcome" id="home">
            <div class="container welcome-grid">
                <div class="welcome-copy">
                    <p class="kicker"><svg class="icon"><use href="#icon-pin"/></svg> Specialist dental care in {{ $clinic['city'] }}</p>
                    <h1>Your smile, <br>in <em>expert hands.</em></h1>
                    <p class="welcome-description">From your child&rsquo;s first check-up to implants and smile design, meet the specialists who will care for your whole family.</p>
                    <div class="welcome-actions">
                        <a class="button button-primary" href="#contact"><svg class="icon"><use href="#icon-calendar"/></svg>Book Appointment</a>
                        <a href="#services">Explore services <svg class="icon"><use href="#icon-arrow"/></svg></a>
                    </div>
                    <a class="rating-line" href="{{ $homepage['reviews_url'] }}"><strong>{{ $homepage['stories']['review_score'] }}/5</strong> <span aria-hidden="true">&#9733;&#9733;&#9733;&#9733;&#9733;</span> {{ $homepage['stories']['review_count'] }} Google reviews</a>
                </div>
                <div class="portrait">
                    <div class="halo"></div>
                    <span class="dental-float dental-float-one" aria-hidden="true"><svg class="icon"><use href="#icon-tooth"/></svg></span>
                    <span class="dental-float dental-float-two" aria-hidden="true"><svg class="icon"><use href="#icon-spark"/></svg></span>
                    <svg class="icon glint"><use href="#icon-spark"/></svg>
                    <img src="{{ asset($homepage['hero']['image']) }}" alt="{{ $homepage['hero']['image_alt'] }}" fetchpriority="high">
                    @if (!empty($homepage['dentists'][0]))
                        <a href="#team" class="signature"><svg class="icon"><use href="#icon-check"/></svg><span>MEET YOUR SPECIALIST<strong>{{ $homepage['dentists'][0]['name'] }}</strong></span></a>
                    @endif
                </div>
            </div>
        </section>
        <div class="container finder">
            <svg class="icon"><use href="#icon-tooth"/></svg>
            <label for="treatment">Find a treatment</label>
            <select id="treatment">
                <option value="{{ route('services') }}">All dental services</option>
                @foreach (config('pages.services') as $slug => $service)
                    <option value="{{ route('service.show', ['slug' => $slug]) }}">{{ $service['nav_title'] }}</option>
                @endforeach
            </select>
            <a class="button button-primary" href="{{ route('services') }}">View details <svg class="icon"><use href="#icon-arrow-up-right"/></svg></a>
        </div>

        <section class="care-selector section" aria-labelledby="care-selector-title">
            <div class="container">
                <div class="section-heading compact-heading">
                    <div><p class="eyebrow"><span class="eyebrow-dot"></span>Start where you are</p><h2 id="care-selector-title">What would you like help with?</h2></div>
                    <p class="section-intro">Choose a starting point and we’ll guide you to the right care.</p>
                </div>
                <div class="care-selector-grid">
                    <a class="care-choice" href="#services"><span class="care-choice-icon"><svg class="icon"><use href="#icon-heart"/></svg></span><span><strong>I have a dental problem</strong><small>Comfortable, expert treatment</small></span><svg class="icon" aria-hidden="true"><use href="#icon-arrow-up-right"/></svg></a>
                    <a class="care-choice" href="{{ route('service.show', ['slug' => 'smile-design']) }}"><span class="care-choice-icon"><svg class="icon"><use href="#icon-spark"/></svg></span><span><strong>I want to improve my smile</strong><small>Explore cosmetic options</small></span><svg class="icon" aria-hidden="true"><use href="#icon-arrow-up-right"/></svg></a>
                    <a class="care-choice" href="{{ route('service.show', ['slug' => 'pediatric-dentistry']) }}"><span class="care-choice-icon"><svg class="icon"><use href="#icon-child"/></svg></span><span><strong>I’m booking for my child</strong><small>Gentle family dentistry</small></span><svg class="icon" aria-hidden="true"><use href="#icon-arrow-up-right"/></svg></a>
                </div>
            </div>
        </section>

        <section class="visit-guide section" aria-labelledby="visit-guide-title">
            <div class="container visit-guide-grid">
                <div><p class="eyebrow"><span class="eyebrow-dot"></span>A calmer first visit</p><h2 id="visit-guide-title">Know what to expect before you arrive.</h2><p class="body-copy">Every first visit is a conversation. We make space for your questions, explain what we find and help you choose your next step with confidence.</p><a class="button button-primary" href="#contact">Book your first visit <svg class="icon"><use href="#icon-arrow-up-right"/></svg></a></div>
                <div class="visit-steps"><article><b>01</b><h3>Meet your dentist</h3><p>Tell us what brings you in and what matters most.</p></article><article><b>02</b><h3>Understand your options</h3><p>Get clear explanations in simple, reassuring language.</p></article><article><b>03</b><h3>Leave with a plan</h3><p>Know your next step, timeline and expected investment.</p></article></div>
            </div>
        </section>

        @if(($cmsVisibility['smile-results'] ?? true))<section class="results-section section" id="smile-results">
            <div class="container results-highlight"><div><p class="eyebrow"><span class="eyebrow-dot"></span>Real transformations</p><h2>Small changes can make a big difference.</h2><p class="body-copy">Explore a few of the smiles our team has helped restore and refine.</p><a class="button button-outline" href="{{ route('gallery') }}">See more results <svg class="icon"><use href="#icon-arrow-up-right"/></svg></a></div><div class="before-after-card"><div class="before-after-images"><img src="{{ asset('images/result-before-1.webp') }}" alt="Before treatment smile" loading="lazy"><img src="{{ asset('images/result-after-1.webp') }}" alt="After treatment smile" loading="lazy"><span class="before-label">Before</span><span class="after-label">After</span><input type="range" min="10" max="90" value="50" aria-label="Compare before and after result"></div></div></div>
        </section>

        @endif
        @if(($cmsVisibility['about'] ?? true))<section class="section about-section" id="about">
            <div class="container about-grid">
                <div class="about-visual">
                    <img src="{{ asset($homepage['about']['image']) }}" alt="{{ $homepage['about']['image_alt'] }}" loading="lazy" width="1100" height="900">
                    <div class="about-sticker"><span class="sticker-mark"><svg class="icon"><use href="#icon-tooth"/></svg></span><span>{{ $homepage['about']['note'] }}</span></div>
                    <div class="about-orbit"></div>
                </div>
                <div class="about-copy">
                    <p class="eyebrow"><span class="eyebrow-dot"></span>{{ $homepage['about']['eyebrow'] }}</p>
                    <h2>{{ $homepage['about']['title'] }}</h2>
                    @foreach ($homepage['about']['paragraphs'] as $paragraph)
                        <p class="body-copy">{{ $paragraph }}</p>
                    @endforeach
                    <ul class="check-list">
                        <li><span><svg class="icon"><use href="#icon-check"/></svg></span>Time to talk through your concerns</li>
                        <li><span><svg class="icon"><use href="#icon-check"/></svg></span>Clear explanations before treatment</li>
                        <li><span><svg class="icon"><use href="#icon-check"/></svg></span>A plan shaped around your needs</li>
                    </ul>
                    <div class="about-facts">
                        @foreach ($homepage['about']['facts'] as $fact)
                            <div><strong>{{ $fact['value'] }}</strong><small>{{ $fact['label'] }}</small></div>
                        @endforeach
                    </div>
                    <a class="text-link" href="#care">Discover our approach <svg class="icon"><use href="#icon-arrow"/></svg></a>
                </div>
            </div>
        </section>

        @endif
        @if(($cmsVisibility['services'] ?? true))<section class="section services-section" id="services">
            <div class="container">
                <div class="section-heading">
                    <div>
                        <p class="eyebrow"><span class="eyebrow-dot"></span>Care for every stage of your smile</p>
                        <h2>Comprehensive dental care, tailored for every smile.</h2>
                        <p class="section-intro">Start with what matters to you. We’ll help you understand the available care and choose a comfortable next step.</p>
                    </div>
                    <a class="button button-outline" href="{{ route('services') }}">Explore all services <svg class="icon"><use href="#icon-arrow-up-right"/></svg></a>
                </div>

                <div class="service-grid">
                    @foreach ($homepage['services'] as $service)
                        <article class="service-card">
                            <a class="service-image" href="{{ route('service.show', ['slug' => $service['slug']]) }}" aria-label="Learn about {{ $service['title'] }}">
                                <img src="{{ asset($service['image']) }}" alt="" loading="lazy" width="720" height="360">
                            </a>
                            <div class="service-card-top">
                                <span class="service-icon tone-{{ $service['tone'] }}"><svg class="icon"><use href="#{{ $service['icon'] }}"/></svg></span>
                                <span class="service-index">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                            </div>
                            <h3><a href="{{ route('service.show', ['slug' => $service['slug']]) }}">{{ $service['title'] }}</a></h3>
                            <span class="service-price">{{ $service['price'] }} <small>Consultation confirms final cost</small></span>
                            <p>{{ $service['description'] }}</p>
                            <a class="card-link" href="{{ route('service.show', ['slug' => $service['slug']]) }}" aria-label="Learn about {{ $service['title'] }}">Explore treatment <svg class="icon"><use href="#icon-arrow-up-right"/></svg></a>
                        </article>
                    @endforeach
                </div>
                <p class="medical-note">Treatment suitability is assessed individually. A dental professional can discuss options for your needs.</p>
            </div>
        </section>

        </section>@endif
        <section class="section commitment-section" id="care">
            <div class="container commitment-grid">
                <div class="commitment-copy">
                    <p class="eyebrow"><span class="commitment-eyebrow-icon"><svg class="icon"><use href="#icon-shield"/></svg></span>{{ $homepage['commitment']['eyebrow'] }}</p>
                    <h2>{{ $homepage['commitment']['title_prefix'] }} <span>{{ $homepage['commitment']['title_highlight'] }}</span></h2>
                    <p class="body-copy">{{ $homepage['commitment']['description'] }}</p>
                    <div class="commitment-points">
                        @foreach ($homepage['commitment']['points'] as $point)
                            <article class="commitment-point">
                                <span class="commitment-check"><svg class="icon"><use href="#icon-check"/></svg></span>
                                <div><h3>{{ $point['title'] }}</h3><p>{{ $point['description'] }}</p></div>
                            </article>
                        @endforeach
                    </div>
                </div>
                <div class="commitment-visual">
                    <div class="commitment-pattern"></div>
                    @foreach ($homepage['commitment']['photos'] as $photo)
                        <img class="commitment-photo commitment-photo-{{ $loop->iteration }}" src="{{ asset($photo['image']) }}" alt="{{ $photo['alt'] }}" loading="lazy" width="600" height="760">
                    @endforeach
                    <div class="commitment-callout">
                        <span class="experience-icon"><svg class="icon"><use href="#icon-phone"/></svg></span>
                        <span><strong>{{ $homepage['commitment']['experience'] }}</strong><small>{{ $homepage['commitment']['experience_label'] }}</small></span>
                    </div>
                </div>
            </div>
        </section>

        <section class="section faq-section" id="faq">
            <div class="container faq-grid">
                <div class="faq-intro">
                    <p class="eyebrow"><span class="eyebrow-dot"></span>FAQs</p>
                    <h2>Everything you need to know about dental care</h2>
                    <p class="body-copy">Find quick answers about the clinic, treatments and your visit. For advice about your own dental health, speak with a dentist.</p>
                    <a class="faq-note" href="{{ $phoneLink ? 'tel:'.$phoneLink : '#contact' }}">
                        <span class="faq-note-icon"><svg class="icon"><use href="#icon-phone"/></svg></span>
                        <span><small>We always take care of your smile</small><strong>Emergency Care</strong><small>{{ $clinic['phone'] }}</small></span>
                    </a>
                </div>
                <div class="faq-list">
                    @foreach ($homepage['faqs'] as $faq)
                        <details class="faq-item" @if ($loop->first) open @endif>
                            <summary>{{ $faq['question'] }}<span class="faq-toggle" aria-hidden="true"></span></summary>
                            <div class="faq-answer"><p>{{ $faq['answer'] }}</p></div>
                        </details>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="stories-section">
            <div class="container stories-heading">
                <div>
                    <p class="eyebrow eyebrow-light"><span class="eyebrow-dot"></span>{{ $homepage['stories']['eyebrow'] }}</p>
                    <h2>{{ $homepage['stories']['title'] }}</h2>
                </div>
                <a class="button button-light" href="#contact">Contact us now <svg class="icon"><use href="#icon-arrow-up-right"/></svg></a>
            </div>
        </section>

        @if(($cmsVisibility['reviews'] ?? true))<section class="reviews-section" id="reviews">
            <div class="container">
                <div class="google-review-panel">
                    <div class="google-review-summary">
                        <strong>EXCELLENT</strong>
                        <span class="review-stars" aria-label="5 out of 5 stars">★★★★★</span>
                        <small>Based on {{ $homepage['stories']['review_count'] }} reviews</small>
                        <span class="google-wordmark">Google</span>
                    </div>
                    <div class="review-grid">
                        @foreach (($reviews->isNotEmpty() ? $reviews : collect($homepage['reviews'])) as $review)
                            <article class="review-card">
                                <span class="review-source-mark">G</span>
                                <div class="review-stars" aria-label="{{ data_get($review,'rating',5) }} out of 5 stars">★★★★★</div>
                                <p>{{ data_get($review,'review_text',data_get($review,'summary','')) }}</p>
                                <div class="review-author"><span>G</span><div><strong>Google patient review</strong><small>Public feedback summary</small></div></div>
                            </article>
                        @endforeach
                    </div>
                    <a class="review-panel-link" href="{{ $homepage['reviews_url'] }}" target="_blank" rel="noopener noreferrer">Read all Google reviews <svg class="icon"><use href="#icon-arrow-up-right"/></svg></a>
                </div>

                <div class="video-stories-heading">
                    <div>
                        <p class="eyebrow"><span class="eyebrow-dot"></span>In their own words</p>
                        <h2>Hear from our real patients</h2>
                    </div>
                    <a class="text-link" href="{{ $homepage['reviews_url'] }}" target="_blank" rel="noopener noreferrer">View all <svg class="icon"><use href="#icon-arrow-up-right"/></svg></a>
                </div>
                <div class="video-story-carousel">
                    <button class="carousel-arrow carousel-previous" type="button" aria-label="Previous patient stories" data-carousel-prev>
                        <svg class="icon"><use href="#icon-arrow"/></svg>
                    </button>
                    <div class="video-story-grid" id="patient-story-carousel">
                        @foreach ($homepage['stories']['videos'] as $video)
                            <article class="video-story-card">
                                <div class="video-story-frame">
                                    <iframe src="https://www.youtube-nocookie.com/embed/{{ $video['video_id'] }}?rel=0" title="Patient story: {{ $video['title'] }}" loading="lazy" referrerpolicy="strict-origin-when-cross-origin" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" allowfullscreen></iframe>
                                </div>
                                <div class="video-story-copy">
                                    <span class="review-stars" aria-label="5 out of 5 stars">★★★★★</span>
                                    <strong>{{ $video['title'] }}</strong>
                                    <small>{{ $video['treatment'] }}</small>
                                </div>
                            </article>
                        @endforeach
                    </div>
                    <button class="carousel-arrow carousel-next" type="button" aria-label="Next patient stories" data-carousel-next>
                        <svg class="icon"><use href="#icon-arrow"/></svg>
                    </button>
                </div>
                <div class="carousel-dots" role="group" aria-label="Patient story pages"></div>
            </div>
        </section>

        @endif
        <section class="section results-section" id="results">
            <div class="container">
                <div class="section-heading">
                    <div>
                        <p class="eyebrow"><span class="eyebrow-dot"></span>Smile transformations</p>
                        <h2>Stunning results that showcase the impact of smile care.</h2>
                    </div>
                    <a class="button button-primary" href="#contact">Contact us <svg class="icon"><use href="#icon-arrow-up-right"/></svg></a>
                </div>
                <div class="results-grid">
                    @foreach ($homepage['results'] as $result)
                        <article class="result-card">
                            <div class="result-comparison" style="--split: 50%">
                                <img class="result-before" src="{{ asset($result['before_image']) }}" alt="{{ $result['before_alt'] }}" loading="lazy" width="768" height="512">
                                <img class="result-after" src="{{ asset($result['after_image']) }}" alt="{{ $result['after_alt'] }}" loading="lazy" width="768" height="512">
                                <span class="comparison-label comparison-before">Before</span>
                                <span class="comparison-label comparison-after">After</span>
                                <span class="comparison-divider" aria-hidden="true"><svg class="icon"><use href="#icon-arrow"/></svg></span>
                                <input class="comparison-range" type="range" min="0" max="100" value="50" aria-label="Drag to compare before and after images">
                            </div>
                            <p>{{ $result['caption'] }}</p>
                        </article>
                    @endforeach
                </div>
                <p class="medical-note">Individual results vary from patient to patient.</p>
            </div>
        </section>

        <section class="section team-section" id="team">
            <div class="container">
                <div class="section-heading">
                    <div>
                        <p class="eyebrow"><span class="eyebrow-dot"></span>Our doctors</p>
                        <h2>Meet our expert dentists</h2>
                    </div>
                    <a class="button button-primary" href="#contact">Contact <svg class="icon"><use href="#icon-arrow-up-right"/></svg></a>
                </div>
                <div class="team-grid">
                    @forelse ($homepage['dentists'] as $dentist)
                        <article class="team-card">
                            @if (!empty($dentist['image']))
                                <img src="{{ asset($dentist['image']) }}" alt="{{ $dentist['image_alt'] ?? $dentist['name'] }}" loading="lazy">
                            @else
                                <div class="team-image-placeholder"><svg class="icon"><use href="#icon-child"/></svg></div>
                            @endif
                            <div>
                                <span class="team-department">{{ $dentist['department'] }}</span>
                                <h3>{{ $dentist['name'] }}</h3>
                                <p>Lead Dentist</p>
                                <small>{{ $dentist['qualification'] }}</small>
                                <a class="team-profile-link" href="#contact">Book a consultation <svg class="icon"><use href="#icon-arrow-up-right"/></svg></a>
                            </div>
                        </article>
                    @empty
                        @for ($slot = 0; $slot < 2; $slot++)
                            <article class="team-card team-placeholder">
                                <div class="team-image-placeholder"><svg class="icon"><use href="#icon-child"/></svg></div>
                                <div><h3>Clinician profile</h3><p>Add verified name and qualifications</p><small>Profiles can be managed in the homepage content.</small></div>
                            </article>
                        @endfor
                    @endforelse
                </div>
            </div>
        </section>

        <section class="guides-section" id="guides">
            <div class="container">
                <div class="section-heading">
                    <div>
                        <p class="eyebrow"><span class="eyebrow-dot"></span>From our blog</p>
                        <h2>Dental care tips and guides</h2>
                    </div>
                    <a class="text-link" href="https://endocaredental.in/blog/" target="_blank" rel="noopener noreferrer">View all articles <svg class="icon"><use href="#icon-arrow-up-right"/></svg></a>
                </div>
                <div class="guide-grid">
                    @foreach ($homepage['guides'] as $guide)
                        <article class="guide-card">
                            <div class="guide-image"><img src="{{ asset($guide['image']) }}" alt="{{ $guide['image_alt'] }}" loading="lazy" width="900" height="600"><span>{{ $guide['read_time'] }}</span></div>
                            <div class="guide-content">
                                <p class="guide-category">{{ $guide['category'] }}</p>
                                <h3>{{ $guide['title'] }}</h3>
                                <p>{{ $guide['description'] }}</p>
                                <a class="card-link" href="{{ $guide['url'] }}" target="_blank" rel="noopener noreferrer" aria-label="Read {{ $guide['title'] }}">Read article <svg class="icon"><use href="#icon-arrow-up-right"/></svg></a>
                            </div>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="appointment-section" id="contact">
            <div class="container">
                <div class="section-heading">
                    <div>
                        <p class="eyebrow"><span class="eyebrow-dot"></span>{{ $homepage['appointment']['eyebrow'] }}</p>
                        <h2>{{ $homepage['appointment']['title'] }}</h2>
                        <p class="section-intro">{{ $homepage['appointment']['description'] }}</p>
                    </div>
                </div>
                <div class="appointment-grid">
                    <aside class="appointment-aside">
                        <div class="appointment-aside-top">
                            <h3>Working Hours</h3>
                            <div class="working-hours-list">
                                @foreach ($clinic['hours_schedule'] as $schedule)
                                    <div><strong>{{ $schedule['days'] }}</strong><span>{{ $schedule['hours'] }}</span></div>
                                @endforeach
                            </div>
                        </div>
                        @if ($phoneLink)
                            <a class="appointment-emergency" href="tel:{{ $phoneLink }}">
                                <span class="emergency-icon"><svg class="icon"><use href="#icon-phone"/></svg></span>
                                <span><small>We always take care of your smile</small><strong>Emergency Care</strong><small>{{ $clinic['phone'] }}</small></span>
                            </a>
                        @endif
                    </aside>
                    <form class="appointment-form" action="{{ $clinic['email'] ? 'mailto:'.$clinic['email'].'?subject='.rawurlencode('Appointment request - '.$clinic['name']) : '#contact' }}" method="get" @if (!$clinic['email'] && $whatsappLink) data-whatsapp-url="{{ $whatsappLink }}" @endif>
                        <p class="appointment-form-intro">Same-day appointments may be available. The clinic will confirm by WhatsApp.</p>
                        <div class="form-grid">
                            <label>First name<input name="first_name" autocomplete="given-name" placeholder="First name" required></label>
                            <label>Last name<input name="last_name" autocomplete="family-name" placeholder="Last name" required></label>
                            <label>Email<input name="email" type="email" autocomplete="email" placeholder="name@example.com"></label>
                            <label>Phone<input name="phone" type="tel" autocomplete="tel" placeholder="+91" required></label>
                            <label>Clinic
                                <select name="clinic" required>
                                    <option value="">Choose a clinic</option>
                                    @foreach ($homepage['appointment']['available_clinics'] as $location)
                                        <option value="{{ $location }}">{{ $location }}</option>
                                    @endforeach
                                </select>
                            </label>
                            <label>Concern
                                <select name="concern" required>
                                    <option value="">Choose a concern</option>
                                    @foreach ($homepage['appointment']['available_services'] as $service)
                                        <option value="{{ $service }}">{{ $service }}</option>
                                    @endforeach
                                </select>
                            </label>
                        </div>
                        @if ($clinic['email'])
                            <label class="form-consent"><input type="checkbox" name="consent" value="yes" required> I agree to be contacted about this appointment request.</label>
                            <button class="button button-primary form-submit" type="submit">Book free consultation <svg class="icon"><use href="#icon-arrow-up-right"/></svg></button>
                            <small class="form-privacy">This opens your email app to send your request. Please don’t include sensitive health information.</small>
                        @else
                            @if ($whatsappLink)
                                <button class="button button-primary form-submit" type="submit">Book free consultation <svg class="icon"><use href="#icon-arrow-up-right"/></svg></button>
                                <p class="form-notice">This opens WhatsApp with your appointment details. Please don’t include sensitive health information.</p>
                            @else
                                <button class="button button-primary form-submit" type="button" disabled>Booking contact not configured</button>
                                <p class="form-notice">Add the clinic’s phone number or email in the server’s private `.env` to enable appointment requests.</p>
                            @endif
                        @endif
                    </form>
                </div>
            </div>
        </section>

        @if(($cmsVisibility['location'] ?? true))<section class="location-section" id="location">
            <div class="container location-grid">
                <div class="location-details">
                    <div class="location-heading">
                    <p class="eyebrow"><span class="eyebrow-dot"></span>Find us</p>
                    <h2>{{ $homepage['location']['title'] }}</h2>
                    <p class="section-intro">{{ $homepage['location']['description'] }}</p>
                    </div>
                    <article class="location-card">
                        <span class="contact-card-icon"><svg class="icon"><use href="#icon-pin"/></svg></span>
                        <div><h3>{{ $clinic['name'] }}</h3><p>{{ $clinic['address'] }}</p></div>
                        <a class="text-link" href="{{ $mapLink }}" target="_blank" rel="noopener noreferrer">Get directions <svg class="icon"><use href="#icon-arrow-up-right"/></svg></a>
                        @if ($phoneLink)
                            <a class="location-phone" href="tel:{{ $phoneLink }}"><svg class="icon"><use href="#icon-phone"/></svg>{{ $clinic['phone'] }}</a>
                        @endif
                        <small class="location-hours">{{ $clinic['hours'] }}</small>
                    </article>
                </div>
                <iframe class="location-map" src="{{ $mapEmbedUrl }}" title="Map showing the clinic location" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>
            </div>
        </section>@endif

        <section class="instagram-section" id="instagram">
            <div class="container instagram-panel">
                <div class="instagram-copy">
                    <span class="instagram-mark" aria-hidden="true">◎</span>
                    <p class="eyebrow">Follow us</p>
                    <h2>More smiles, every week on Instagram</h2>
                    <div class="instagram-topics"><span>Before &amp; afters</span><span>Patient stories</span><span>Clinic life in Lucknow</span></div>
                    <a class="button button-instagram" href="{{ $homepage['instagram']['url'] }}" target="_blank" rel="noopener noreferrer">Follow {{ $homepage['instagram']['handle'] }} <svg class="icon"><use href="#icon-arrow-up-right"/></svg></a>
                </div>
                <div class="instagram-image-grid">
                    @foreach ($homepage['instagram_images'] as $image)
                        <a href="{{ $homepage['instagram']['url'] }}" target="_blank" rel="noopener noreferrer" aria-label="View Endocare on Instagram">
                            <img src="{{ asset($image['image']) }}" alt="{{ $image['alt'] }}" loading="lazy" width="384" height="256">
                        </a>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="footer-cta">
            <div class="container footer-cta-inner">
                <div><h2>Ready to book your dental visit?</h2><p>Specialist dental care in Lucknow, seven days a week. Call, book online or message us on WhatsApp.</p></div>
                <div class="footer-cta-actions">
                    <a class="button button-light" href="#contact">Book an appointment <svg class="icon"><use href="#icon-arrow-up-right"/></svg></a>
                    @if ($phoneLink)
                        <a class="button button-ghost" href="tel:{{ $phoneLink }}"><svg class="icon"><use href="#icon-phone"/></svg> {{ $clinic['phone'] }}</a>
                        <a class="button button-ghost" href="{{ $whatsappLink }}" target="_blank" rel="noopener noreferrer">WhatsApp</a>
                    @endif
                </div>
            </div>
        </section>
    </main>

    @include('partials.site-footer')
</body>
</html>
