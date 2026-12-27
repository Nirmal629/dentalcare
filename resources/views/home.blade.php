@php
    $homeCopy = $siteCopy['home'];
    $highlightResult = $homepage['results'][0] ?? null;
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
    @if (!empty($branding['favicon']))<link rel="icon" type="image/png" sizes="32x32" href="{{ asset($branding['favicon']) }}">@endif
    @if (!empty($branding['icon_192']))<link rel="icon" type="image/png" sizes="192x192" href="{{ asset($branding['icon_192']) }}">@endif
    @if (!empty($branding['apple_touch_icon']))<link rel="apple-touch-icon" sizes="180x180" href="{{ asset($branding['apple_touch_icon']) }}">@endif
    @if (!empty($branding['shortcut_icon']))<link rel="shortcut icon" href="{{ asset($branding['shortcut_icon']) }}">@endif

    <meta property="og:type" content="website">
    <meta property="og:title" content="{{ $homepage['seo']['title'] }}">
    <meta property="og:description" content="{{ $homepage['seo']['description'] }}">
    <meta property="og:url" content="{{ route('home') }}">
    @if (!empty($homepage['hero']['image']))<meta property="og:image" content="{{ asset($homepage['hero']['image']) }}">@endif
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $homepage['seo']['title'] }}">
    <meta name="twitter:description" content="{{ $homepage['seo']['description'] }}">
    @if (!empty($homepage['hero']['image']))<meta name="twitter:image" content="{{ asset($homepage['hero']['image']) }}">@endif

    <title>{{ $homepage['seo']['title'] }}</title>

    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif

    <script type="application/ld+json">@json($structuredData)</script>
    <script type="application/ld+json">@json($faqStructuredData)</script>
</head>
<body style="@if(!empty($theme['primary_color']))--blue: {{ e($theme['primary_color']) }};@endif @if(!empty($theme['accent_color']))--teal: {{ e($theme['accent_color']) }};@endif">
@if($cmsEmpty)<div role="status" style="padding:12px 18px;background:#fff7ed;color:#9a3412;text-align:center;font-size:13px">{{ data_get($siteCopy, 'shared.website_configuring') }}</div>@endif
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
                    <p class="kicker"><svg class="icon"><use href="#icon-pin"/></svg> {{ $homepage['hero']['eyebrow'] }}</p>
                    <h1>{{ $homepage['hero']['display_title_first'] }}<br><em>{{ $homepage['hero']['display_title_second'] }}</em></h1>
                    <p class="welcome-description">{{ $homepage['hero']['description'] }}</p>
                    <div class="welcome-actions">
                        <a class="button button-primary" href="{{ $appointmentUrl }}"><svg class="icon"><use href="#icon-calendar"/></svg>{{ $appointmentAvailable ? data_get($homeCopy, 'hero.book') : data_get($homeCopy, 'hero.book_unavailable') }}</a>
                        <a href="#services">{{ data_get($homeCopy, 'hero.explore') }} <svg class="icon"><use href="#icon-arrow"/></svg></a>
                    </div>
                    <a class="rating-line" href="{{ $homepage['reviews_url'] }}"><strong>{{ $homepage['stories']['review_score'] }}/5</strong> <span aria-hidden="true">&#9733;&#9733;&#9733;&#9733;&#9733;</span> {{ $homepage['stories']['review_count'] }} {{ data_get($homeCopy, 'hero.review_count_suffix') }}</a>
                </div>
                <div class="portrait">
                    <div class="halo"></div>
                    <span class="dental-float dental-float-one" aria-hidden="true"><svg class="icon"><use href="#icon-tooth"/></svg></span>
                    <span class="dental-float dental-float-two" aria-hidden="true"><svg class="icon"><use href="#icon-spark"/></svg></span>
                    <svg class="icon glint"><use href="#icon-spark"/></svg>
                    @if (!empty($homepage['hero']['image']))
                        <img src="{{ asset($homepage['hero']['image']) }}" alt="{{ $homepage['hero']['image_alt'] }}" fetchpriority="high">
                    @endif
                    @if (!empty($homepage['dentists'][0]))
                        <a href="#team" class="signature"><svg class="icon"><use href="#icon-check"/></svg><span>{{ data_get($homeCopy, 'hero.meet_specialist') }}<strong>{{ $homepage['dentists'][0]['name'] }}</strong></span></a>
                    @endif
                </div>
            </div>
        </section>
        <div class="container finder">
            <svg class="icon"><use href="#icon-tooth"/></svg>
            <label for="treatment">{{ data_get($homeCopy, 'finder.label') }}</label>
            <select id="treatment">
                <option value="{{ route('services') }}">{{ data_get($homeCopy, 'finder.all') }}</option>
                @foreach ($pages['services'] as $slug => $service)
                    <option value="{{ route('service.show', ['slug' => $slug]) }}">{{ $service['nav_title'] }}</option>
                @endforeach
            </select>
            <a class="button button-primary" href="{{ route('services') }}">{{ data_get($homeCopy, 'finder.details') }} <svg class="icon"><use href="#icon-arrow-up-right"/></svg></a>
        </div>

        <section class="care-selector section" aria-labelledby="care-selector-title">
            <div class="container">
                <div class="section-heading compact-heading">
                    <div><p class="eyebrow"><span class="eyebrow-dot"></span>{{ data_get($homeCopy, 'care_selector.eyebrow') }}</p><h2 id="care-selector-title">{{ data_get($homeCopy, 'care_selector.title') }}</h2></div>
                    <p class="section-intro">{{ data_get($homeCopy, 'care_selector.description') }}</p>
                </div>
                <div class="care-selector-grid">
                    @foreach (data_get($homeCopy, 'care_selector.choices', []) as $choice)
                        <a class="care-choice" href="{{ $loop->first ? '#services' : route('service.show', ['slug' => $choice['service']]) }}"><span class="care-choice-icon"><svg class="icon"><use href="#{{ $loop->first ? 'icon-heart' : ($loop->last ? 'icon-child' : 'icon-spark') }}"/></svg></span><span><strong>{{ $choice['title'] }}</strong><small>{{ $choice['description'] }}</small></span><svg class="icon" aria-hidden="true"><use href="#icon-arrow-up-right"/></svg></a>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="visit-guide section" aria-labelledby="visit-guide-title">
            <div class="container visit-guide-grid">
                <div><p class="eyebrow"><span class="eyebrow-dot"></span>{{ data_get($homeCopy, 'visit.eyebrow') }}</p><h2 id="visit-guide-title">{{ data_get($homeCopy, 'visit.title') }}</h2><p class="body-copy">{{ data_get($homeCopy, 'visit.description') }}</p><a class="button button-primary" href="#contact">{{ data_get($homeCopy, 'visit.cta') }} <svg class="icon"><use href="#icon-arrow-up-right"/></svg></a></div>
                <div class="visit-steps">@foreach (data_get($homeCopy, 'visit.steps', []) as $step)<article><b>{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</b><h3>{{ $step['title'] }}</h3><p>{{ $step['description'] }}</p></article>@endforeach</div>
            </div>
        </section>

        @if(($cmsVisibility['smile-results'] ?? true))<section class="results-section section" id="smile-results">
            <div class="container results-highlight"><div><p class="eyebrow"><span class="eyebrow-dot"></span>{{ data_get($homeCopy, 'results_highlight.eyebrow') }}</p><h2>{{ data_get($homeCopy, 'results_highlight.title') }}</h2><p class="body-copy">{{ data_get($homeCopy, 'results_highlight.description') }}</p><a class="button button-outline" href="{{ route('gallery') }}">{{ data_get($homeCopy, 'results_highlight.cta') }} <svg class="icon"><use href="#icon-arrow-up-right"/></svg></a></div>@if($highlightResult)<div class="before-after-card"><div class="before-after-images"><img src="{{ asset($highlightResult['before_image']) }}" alt="{{ $highlightResult['before_alt'] }}" loading="lazy"><img src="{{ asset($highlightResult['after_image']) }}" alt="{{ $highlightResult['after_alt'] }}" loading="lazy"><span class="before-label">{{ data_get($homeCopy, 'results_highlight.before') }}</span><span class="after-label">{{ data_get($homeCopy, 'results_highlight.after') }}</span><input type="range" min="10" max="90" value="50" aria-label="{{ data_get($homeCopy, 'results_highlight.compare_aria') }}"></div></div>@endif</div>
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
                        @foreach (data_get($homeCopy, 'about.checklist', []) as $point)
                            <li><span><svg class="icon"><use href="#icon-check"/></svg></span>{{ $point }}</li>
                        @endforeach
                    </ul>
                    <div class="about-facts">
                        @foreach ($homepage['about']['facts'] as $fact)
                            <div><strong>{{ $fact['value'] }}</strong><small>{{ $fact['label'] }}</small></div>
                        @endforeach
                    </div>
                    <a class="text-link" href="#care">{{ data_get($homeCopy, 'about.approach') }} <svg class="icon"><use href="#icon-arrow"/></svg></a>
                </div>
            </div>
        </section>

        @endif
        @if(($cmsVisibility['services'] ?? true))<section class="section services-section" id="services">
            <div class="container">
                <div class="section-heading">
                    <div>
                        <p class="eyebrow"><span class="eyebrow-dot"></span>{{ data_get($homeCopy, 'services.eyebrow') }}</p>
                        <h2>{{ data_get($homeCopy, 'services.title') }}</h2>
                        <p class="section-intro">{{ data_get($homeCopy, 'services.description') }}</p>
                    </div>
                    <a class="button button-outline" href="{{ route('services') }}">{{ data_get($homeCopy, 'services.all_cta') }} <svg class="icon"><use href="#icon-arrow-up-right"/></svg></a>
                </div>

                <div class="service-grid">
                    @foreach ($homepage['services'] as $service)
                        <article class="service-card">
                            <a class="service-image" href="{{ route('service.show', ['slug' => $service['slug']]) }}" aria-label="{{ data_get($homeCopy, 'services.learn_aria', 'Learn about') }} {{ $service['title'] }}">
                                <img src="{{ asset($service['image']) }}" alt="" loading="lazy" width="720" height="360">
                            </a>
                            <div class="service-card-top">
                                <span class="service-icon tone-{{ $service['tone'] }}"><svg class="icon"><use href="#{{ $service['icon'] }}"/></svg></span>
                                <span class="service-index">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                            </div>
                            <h3><a href="{{ route('service.show', ['slug' => $service['slug']]) }}">{{ $service['title'] }}</a></h3>
                            <span class="service-price">{{ $service['price'] }} <small>{{ data_get($homeCopy, 'services.price_note') }}</small></span>
                            <p>{{ $service['description'] }}</p>
                            <a class="card-link" href="{{ route('service.show', ['slug' => $service['slug']]) }}" aria-label="{{ data_get($homeCopy, 'services.learn_aria', 'Learn about') }} {{ $service['title'] }}">{{ data_get($homeCopy, 'services.treatment_cta') }} <svg class="icon"><use href="#icon-arrow-up-right"/></svg></a>
                        </article>
                    @endforeach
                </div>
                <p class="medical-note">{{ data_get($homeCopy, 'services.medical_note') }}</p>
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
                    <p class="eyebrow"><span class="eyebrow-dot"></span>{{ data_get($homeCopy, 'faq.eyebrow') }}</p>
                    <h2>{{ data_get($homeCopy, 'faq.title') }}</h2>
                    <p class="body-copy">{{ data_get($homeCopy, 'faq.description') }}</p>
                    <a class="faq-note" href="{{ $phoneLink ? 'tel:'.$phoneLink : '#contact' }}">
                        <span class="faq-note-icon"><svg class="icon"><use href="#icon-phone"/></svg></span>
                        <span><small>{{ data_get($homeCopy, 'faq.reassurance') }}</small><strong>{{ data_get($homeCopy, 'faq.emergency') }}</strong><small>{{ $clinic['phone'] }}</small></span>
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
                <a class="button button-light" href="#contact">{{ data_get($homeCopy, 'stories.contact') }} <svg class="icon"><use href="#icon-arrow-up-right"/></svg></a>
            </div>
        </section>

        @if(($cmsVisibility['reviews'] ?? true))<section class="reviews-section" id="reviews">
            <div class="container">
                <div class="google-review-panel">
                    <div class="google-review-summary">
                        @if ($reviews->isNotEmpty())
                        <strong>Patient reviews</strong>
                        <span>{{ number_format($reviews->avg('rating'), 1) }}/5</span>
                        <small>{{ $reviews->count() }} published reviews shown</small>
                        @else
                        <strong>{{ data_get($homeCopy, 'stories.excellent') }}</strong>
                        <span class="review-stars" aria-label="{{ data_get($homeCopy, 'stories.rating_aria') }}">★★★★★</span>
                        <small>{{ str_replace('{count}', $homepage['stories']['review_count'], data_get($homeCopy, 'stories.based_on')) }}</small>
                        <span class="google-wordmark">Google</span>
                        @endif
                    </div>
                    <div class="review-grid">
                        @foreach (($reviews->isNotEmpty() ? $reviews : collect($homepage['reviews'])) as $review)
                            <article class="review-card">
                                @if (data_get($review, 'source_label', 'Google') === 'Google')<span class="review-source-mark">G</span>@endif
                                <div class="review-stars" aria-label="{{ data_get($review,'rating',5) }} out of 5 stars">{{ str_repeat('★', (int) data_get($review, 'rating', 5)) }}{{ str_repeat('☆', 5 - (int) data_get($review, 'rating', 5)) }}</div>
                                <p>{{ data_get($review,'review_text',data_get($review,'summary','')) }}</p>
                                <div class="review-author"><div><strong>{{ data_get($review, 'display_name', data_get($homeCopy, 'stories.review_author')) }}</strong><small>{{ data_get($review, 'source_label', data_get($homeCopy, 'stories.review_summary')) }}</small></div></div>
                            </article>
                        @endforeach
                    </div>
                    <a class="review-panel-link" href="{{ $homepage['reviews_url'] }}" target="_blank" rel="noopener noreferrer">{{ data_get($homeCopy, 'stories.all_reviews') }} <svg class="icon"><use href="#icon-arrow-up-right"/></svg></a>
                </div>

                @if ($acceptsVisitorReviews)
                    @include('partials.visitor-review-form')
                @endif

                <div class="video-stories-heading">
                    <div>
                        <p class="eyebrow"><span class="eyebrow-dot"></span>{{ data_get($homeCopy, 'stories.video_eyebrow') }}</p>
                        <h2>{{ data_get($homeCopy, 'stories.video_title') }}</h2>
                    </div>
                    <a class="text-link" href="{{ $homepage['reviews_url'] }}" target="_blank" rel="noopener noreferrer">{{ data_get($homeCopy, 'stories.view_all') }} <svg class="icon"><use href="#icon-arrow-up-right"/></svg></a>
                </div>
                <div class="video-story-carousel">
                    <button class="carousel-arrow carousel-previous" type="button" aria-label="{{ data_get($homeCopy, 'stories.previous') }}" data-carousel-prev>
                        <svg class="icon"><use href="#icon-arrow"/></svg>
                    </button>
                    <div class="video-story-grid" id="patient-story-carousel">
                        @foreach ($homepage['stories']['videos'] as $video)
                            <article class="video-story-card">
                                <div class="video-story-frame">
                                    <iframe src="https://www.youtube-nocookie.com/embed/{{ $video['video_id'] }}?rel=0" title="{{ str_replace('{title}', $video['title'], data_get($homeCopy, 'stories.story_title')) }}" loading="lazy" referrerpolicy="strict-origin-when-cross-origin" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" allowfullscreen></iframe>
                                </div>
                                <div class="video-story-copy">
                                    <span class="review-stars" aria-label="{{ data_get($homeCopy, 'stories.rating_aria') }}">★★★★★</span>
                                    <strong>{{ $video['title'] }}</strong>
                                    <small>{{ $video['treatment'] }}</small>
                                </div>
                            </article>
                        @endforeach
                    </div>
                    <button class="carousel-arrow carousel-next" type="button" aria-label="{{ data_get($homeCopy, 'stories.next') }}" data-carousel-next>
                        <svg class="icon"><use href="#icon-arrow"/></svg>
                    </button>
                </div>
                <div class="carousel-dots" role="group" aria-label="{{ data_get($homeCopy, 'stories.pages_aria') }}" data-page-label-template="{{ data_get($homeCopy, 'stories.page_button_aria') }}"></div>
            </div>
        </section>

        @endif
        <section class="section results-section" id="results">
            <div class="container">
                <div class="section-heading">
                    <div>
                        <p class="eyebrow"><span class="eyebrow-dot"></span>{{ data_get($homeCopy, 'results.eyebrow') }}</p>
                        <h2>{{ data_get($homeCopy, 'results.title') }}</h2>
                    </div>
                    <a class="button button-primary" href="#contact">{{ data_get($homeCopy, 'results.contact') }} <svg class="icon"><use href="#icon-arrow-up-right"/></svg></a>
                </div>
                <div class="results-grid">
                    @foreach ($homepage['results'] as $result)
                        <article class="result-card">
                            <div class="result-comparison" style="--split: 50%">
                                <img class="result-before" src="{{ asset($result['before_image']) }}" alt="{{ $result['before_alt'] }}" loading="lazy" width="768" height="512">
                                <img class="result-after" src="{{ asset($result['after_image']) }}" alt="{{ $result['after_alt'] }}" loading="lazy" width="768" height="512">
                                <span class="comparison-label comparison-before">{{ data_get($homeCopy, 'results.before') }}</span>
                                <span class="comparison-label comparison-after">{{ data_get($homeCopy, 'results.after') }}</span>
                                <span class="comparison-divider" aria-hidden="true"><svg class="icon"><use href="#icon-arrow"/></svg></span>
                                <input class="comparison-range" type="range" min="0" max="100" value="50" aria-label="{{ data_get($homeCopy, 'results.compare_aria') }}">
                            </div>
                            <p>{{ $result['caption'] }}</p>
                        </article>
                    @endforeach
                </div>
                <p class="medical-note">{{ data_get($homeCopy, 'results.medical_note') }}</p>
            </div>
        </section>

        <section class="section team-section" id="team">
            <div class="container">
                <div class="section-heading">
                    <div>
                        <p class="eyebrow"><span class="eyebrow-dot"></span>{{ data_get($homeCopy, 'team.eyebrow') }}</p>
                        <h2>{{ data_get($homeCopy, 'team.title') }}</h2>
                    </div>
                    <a class="button button-primary" href="#contact">{{ data_get($homeCopy, 'team.contact') }} <svg class="icon"><use href="#icon-arrow-up-right"/></svg></a>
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
                                <p>{{ data_get($homeCopy, 'team.lead_dentist') }}</p>
                                <small>{{ $dentist['qualification'] }}</small>
                                <a class="team-profile-link" href="#contact">{{ data_get($homeCopy, 'team.consultation') }} <svg class="icon"><use href="#icon-arrow-up-right"/></svg></a>
                            </div>
                        </article>
                    @empty
                        @for ($slot = 0; $slot < 2; $slot++)
                            <article class="team-card team-placeholder">
                                <div class="team-image-placeholder"><svg class="icon"><use href="#icon-child"/></svg></div>
                                <div><h3>{{ data_get($homeCopy, 'team.placeholder_title') }}</h3><p>{{ data_get($homeCopy, 'team.placeholder_description') }}</p><small>{{ data_get($homeCopy, 'team.placeholder_note') }}</small></div>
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
                        <p class="eyebrow"><span class="eyebrow-dot"></span>{{ data_get($homeCopy, 'guides.eyebrow') }}</p>
                        <h2>{{ data_get($homeCopy, 'guides.title') }}</h2>
                    </div>
                    <a class="text-link" href="{{ route('blog') }}">{{ data_get($homeCopy, 'guides.all') }} <svg class="icon"><use href="#icon-arrow-up-right"/></svg></a>
                </div>
                <div class="guide-grid">
                    @foreach ($homepage['guides'] as $guide)
                        <article class="guide-card">
                            <div class="guide-image"><img src="{{ asset($guide['image']) }}" alt="{{ $guide['image_alt'] }}" loading="lazy" width="900" height="600"><span>{{ $guide['read_time'] }}</span></div>
                            <div class="guide-content">
                                <p class="guide-category">{{ $guide['category'] }}</p>
                                <h3>{{ $guide['title'] }}</h3>
                                <p>{{ $guide['description'] }}</p>
                                <a class="card-link" href="{{ $guide['url'] }}" target="_blank" rel="noopener noreferrer" aria-label="{{ data_get($homeCopy, 'guides.read') }} {{ $guide['title'] }}">{{ data_get($homeCopy, 'guides.read') }} <svg class="icon"><use href="#icon-arrow-up-right"/></svg></a>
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
                            <h3>{{ data_get($homeCopy, 'appointment.hours') }}</h3>
                            <div class="working-hours-list">
                                @foreach ($clinic['hours_schedule'] as $schedule)
                                    <div><strong>{{ $schedule['days'] }}</strong><span>{{ $schedule['hours'] }}</span></div>
                                @endforeach
                            </div>
                        </div>
                        @if ($phoneLink)
                            <a class="appointment-emergency" href="tel:{{ $phoneLink }}">
                                <span class="emergency-icon"><svg class="icon"><use href="#icon-phone"/></svg></span>
                                <span><small>{{ data_get($homeCopy, 'appointment.reassurance') }}</small><strong>{{ data_get($homeCopy, 'appointment.emergency') }}</strong><small>{{ $clinic['phone'] }}</small></span>
                            </a>
                        @endif
                    </aside>
                    <form class="appointment-form" action="{{ $clinic['email'] ? 'mailto:'.$clinic['email'].'?subject='.rawurlencode(data_get($homeCopy, 'appointment.email_subject_prefix').' - '.$clinic['name']) : '#contact' }}" method="get" @if (!$clinic['email'] && $whatsappLink) data-whatsapp-url="{{ $whatsappLink }}" data-whatsapp-appointment-intro="{{ data_get($homeCopy, 'appointment.whatsapp_appointment_intro') }}" data-whatsapp-contact-intro="{{ str_replace('{clinic}', $clinic['name'], data_get($homeCopy, 'appointment.whatsapp_contact_intro')) }}" data-clinic-name="{{ $clinic['name'] }}" data-label-first-name="{{ data_get($homeCopy, 'appointment.first_name') }}" data-label-last-name="{{ data_get($homeCopy, 'appointment.last_name') }}" data-label-full-name="{{ data_get($homeCopy, 'appointment.full_name') }}" data-label-phone="{{ data_get($homeCopy, 'appointment.phone') }}" data-label-email="{{ data_get($homeCopy, 'appointment.email') }}" data-label-clinic="{{ data_get($homeCopy, 'appointment.clinic') }}" data-label-concern="{{ data_get($homeCopy, 'appointment.concern') }}" data-label-message="{{ data_get($homeCopy, 'appointment.message') }}" @endif>
                        <p class="appointment-form-intro">{{ data_get($homeCopy, 'appointment.form_intro') }}</p>
                        <div class="form-grid">
                            <label>{{ data_get($homeCopy, 'appointment.first_name') }}<input name="first_name" autocomplete="given-name" placeholder="{{ data_get($homeCopy, 'appointment.first_name') }}" required></label>
                            <label>{{ data_get($homeCopy, 'appointment.last_name') }}<input name="last_name" autocomplete="family-name" placeholder="{{ data_get($homeCopy, 'appointment.last_name') }}" required></label>
                            <label>{{ data_get($homeCopy, 'appointment.email') }}<input name="email" type="email" autocomplete="email" placeholder="{{ data_get($homeCopy, 'appointment.email_placeholder') }}"></label>
                            <label>{{ data_get($homeCopy, 'appointment.phone') }}<input name="phone" type="tel" autocomplete="tel" placeholder="{{ data_get($homeCopy, 'appointment.phone_placeholder') }}" required></label>
                            <label>{{ data_get($homeCopy, 'appointment.clinic') }}
                                <select name="clinic" required>
                                    <option value="">{{ data_get($homeCopy, 'appointment.choose_clinic') }}</option>
                                    @foreach ($homepage['appointment']['available_clinics'] as $location)
                                        <option value="{{ $location }}">{{ $location }}</option>
                                    @endforeach
                                </select>
                            </label>
                            <label>{{ data_get($homeCopy, 'appointment.concern') }}
                                <select name="concern" required>
                                    <option value="">{{ data_get($homeCopy, 'appointment.choose_concern') }}</option>
                                    @foreach ($homepage['appointment']['available_services'] as $service)
                                        <option value="{{ $service }}">{{ $service }}</option>
                                    @endforeach
                                </select>
                            </label>
                        </div>
                        @if ($clinic['email'])
                            <label class="form-consent"><input type="checkbox" name="consent" value="yes" required> {{ data_get($homeCopy, 'appointment.consent') }}</label>
                            <button class="button button-primary form-submit" type="submit">{{ data_get($homeCopy, 'appointment.book') }} <svg class="icon"><use href="#icon-arrow-up-right"/></svg></button>
                            <small class="form-privacy">{{ data_get($homeCopy, 'appointment.email_privacy') }}</small>
                        @else
                            @if ($whatsappLink)
                                <button class="button button-primary form-submit" type="submit">{{ data_get($homeCopy, 'appointment.book') }} <svg class="icon"><use href="#icon-arrow-up-right"/></svg></button>
                                <p class="form-notice">{{ data_get($homeCopy, 'appointment.whatsapp_notice') }}</p>
                            @else
                                <button class="button button-primary form-submit" type="button" disabled>{{ data_get($homeCopy, 'appointment.disabled') }}</button>
                                <p class="form-notice">{{ data_get($homeCopy, 'appointment.not_configured') }}</p>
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
                    <p class="eyebrow"><span class="eyebrow-dot"></span>{{ data_get($homeCopy, 'location.eyebrow') }}</p>
                    <h2>{{ $homepage['location']['title'] }}</h2>
                    <p class="section-intro">{{ $homepage['location']['description'] }}</p>
                    </div>
                    <article class="location-card">
                        <span class="contact-card-icon"><svg class="icon"><use href="#icon-pin"/></svg></span>
                        <div><h3>{{ $clinic['name'] }}</h3><p>{{ $clinic['address'] }}</p></div>
                        <a class="text-link" href="{{ $mapLink }}" target="_blank" rel="noopener noreferrer">{{ data_get($homeCopy, 'location.directions') }} <svg class="icon"><use href="#icon-arrow-up-right"/></svg></a>
                        @if ($phoneLink)
                            <a class="location-phone" href="tel:{{ $phoneLink }}"><svg class="icon"><use href="#icon-phone"/></svg>{{ $clinic['phone'] }}</a>
                        @endif
                        <small class="location-hours">{{ $clinic['hours'] }}</small>
                    </article>
                </div>
                <iframe class="location-map" src="{{ $mapEmbedUrl }}" title="{{ data_get($homeCopy, 'location.map_title') }}" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>
            </div>
        </section>@endif

        <section class="instagram-section" id="instagram">
            <div class="container instagram-panel">
                <div class="instagram-copy">
                    <span class="instagram-mark" aria-hidden="true">◎</span>
                    <p class="eyebrow">{{ data_get($homeCopy, 'instagram.eyebrow') }}</p>
                    <h2>{{ data_get($homeCopy, 'instagram.title') }}</h2>
                    <div class="instagram-topics">@foreach (data_get($homeCopy, 'instagram.topics', []) as $topic)<span>{{ $topic }}</span>@endforeach</div>
                    <a class="button button-instagram" href="{{ $homepage['instagram']['url'] }}" target="_blank" rel="noopener noreferrer">{{ str_replace('{handle}', $homepage['instagram']['handle'], data_get($homeCopy, 'instagram.follow')) }} <svg class="icon"><use href="#icon-arrow-up-right"/></svg></a>
                </div>
                <div class="instagram-image-grid">
                    @foreach ($homepage['instagram_images'] as $image)
                        <a href="{{ $homepage['instagram']['url'] }}" target="_blank" rel="noopener noreferrer" aria-label="{{ data_get($homeCopy, 'instagram.view_aria') }}">
                            <img src="{{ asset($image['image']) }}" alt="{{ $image['alt'] }}" loading="lazy" width="384" height="256">
                        </a>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="footer-cta">
            <div class="container footer-cta-inner">
                <div><h2>{{ data_get($homeCopy, 'closing_cta.title') }}</h2><p>{{ data_get($homeCopy, 'closing_cta.description') }}</p></div>
                <div class="footer-cta-actions">
                    <a class="button button-light" href="#contact">{{ data_get($homeCopy, 'closing_cta.book') }} <svg class="icon"><use href="#icon-arrow-up-right"/></svg></a>
                    @if ($phoneLink)
                        <a class="button button-ghost" href="tel:{{ $phoneLink }}"><svg class="icon"><use href="#icon-phone"/></svg> {{ $clinic['phone'] }}</a>
                        <a class="button button-ghost" href="{{ $whatsappLink }}" target="_blank" rel="noopener noreferrer">{{ data_get($homeCopy, 'closing_cta.whatsapp') }}</a>
                    @endif
                </div>
            </div>
        </section>
    </main>

    @include('partials.site-footer')
</body>
</html>
