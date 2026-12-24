@extends('layouts.site')

@php
    $phoneLink = $clinic['phone'] ? preg_replace('/[^0-9+]/', '', $clinic['phone']) : null;
    $whatsappLink = $phoneLink ? 'https://wa.me/'.preg_replace('/\D/', '', $clinic['phone']) : null;
    $homeUrl = route('home');
    $pageSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'WebPage',
        'name' => $page['seo']['title'],
        'description' => $page['seo']['description'],
        'url' => rtrim(url()->current(), '/').'/',
    ];
@endphp

@push('head')
    <script type="application/ld+json">@json($pageSchema)</script>
@endpush

@section('content')
    <section class="page-hero @if (in_array($pageType, ['about', 'service'], true)) page-hero-featured @endif @if (in_array($pageType, ['services', 'gallery', 'blog', 'contact'], true)) page-reference-hero-section @endif">
        <div class="container page-hero-inner">
            <nav class="page-breadcrumb" aria-label="Breadcrumb">
                <a href="{{ $homeUrl }}">Home</a>
                <span aria-hidden="true">/</span>
                @if ($pageType === 'service')
                    <a href="{{ route('services') }}">Services</a>
                    <span aria-hidden="true">/</span>
                @elseif ($pageType === 'location')
                    <a href="{{ route('locations') }}">Locations</a>
                    <span aria-hidden="true">/</span>
                @endif
                <span aria-current="page">{{ $page['hero_title'] ?? $page['title'] }}</span>
            </nav>
            @if (in_array($pageType, ['services', 'gallery', 'blog', 'contact'], true))
                <img class="reference-photo" src="{{ asset($page['hero_image'] ?? 'images/clinic-interior.webp') }}" alt="{{ $page['hero_image_alt'] ?? '' }}" fetchpriority="high">
                <div class="page-reference-hero">
                    <p class="eyebrow"><span class="eyebrow-dot"></span>{{ $page['hero_eyebrow'] }}</p>
                    <h1>{{ $page['hero_title'] ?? $page['title'] }}</h1>
                    <p class="page-reference-description">{{ $page['hero_description'] }}</p>
                    <div class="page-reference-rating">
                        <strong><span aria-hidden="true">G ★</span> {{ $homepage['stories']['review_score'] }}/5 <span>avg.</span></strong>
                        <span>{{ $homepage['stories']['review_count'] }} Google reviews from patients in Lucknow</span>
                    </div>
                    <div class="page-hero-actions">
                        @if ($pageType !== 'contact')
                            <a class="button button-primary" href="{{ route('contact') }}#appointment">Book Appointment <svg class="icon"><use href="#icon-arrow-up-right"/></svg></a>
                        @endif
                        @if ($phoneLink)
                            <a class="button button-outline" href="tel:{{ $phoneLink }}"><svg class="icon"><use href="#icon-phone"/></svg>Call {{ $clinic['phone'] }}</a>
                        @endif
                    </div>
                    <p class="page-reference-open">Open 7 days a week · MDS specialist-led care</p>
                </div>
            @else
                <div class="page-hero-grid">
                    <div class="page-hero-copy">
                        <p class="eyebrow"><span class="eyebrow-dot"></span>Endocare Dental · Lucknow</p>
                        <h1>{{ $page['hero_title'] ?? $page['title'] }}</h1>
                        <p>{{ $page['hero_description'] }}</p>
                        <div class="page-hero-actions">
                            <a class="button button-primary" href="{{ route('contact') }}#appointment">Book Appointment <svg class="icon"><use href="#icon-arrow-up-right"/></svg></a>
                            @if ($phoneLink)
                                <a class="button button-outline" href="tel:{{ $phoneLink }}"><svg class="icon"><use href="#icon-phone"/></svg>Call the clinic</a>
                            @endif
                        </div>
                    </div>
                    <div class="page-hero-visual">
                        <span class="dental-float page-dental-float" aria-hidden="true"><svg class="icon"><use href="#icon-tooth"/></svg></span>
                        <img src="{{ asset($page['hero_image'] ?? 'images/clinic-hero.webp') }}" alt="{{ $page['hero_image_alt'] ?? '' }}" width="768" height="512" fetchpriority="high">
                        <span class="page-hero-caption"><svg class="icon"><use href="#icon-shield"/></svg> Thoughtful, specialist-led dental care</span>
                    </div>
                </div>
            @endif
        </div>
    </section>

    @if ($pageType === 'about')
        <section class="page-intro section">
            <div class="container page-split">
                <div class="page-image-stack">
                    <img src="{{ asset($homepage['about']['image']) }}" alt="{{ $homepage['about']['image_alt'] }}" width="900" height="650" loading="lazy">
                    <span class="image-stack-badge"><strong>25+</strong><small>years of combined clinical experience</small></span>
                </div>
                <div class="page-copy">
                    <p class="eyebrow"><span class="eyebrow-dot"></span>About Endocare</p>
                    <h2>Best dental care in Lucknow</h2>
                    @foreach ($homepage['about']['paragraphs'] as $paragraph)
                        <p>{{ $paragraph }}</p>
                    @endforeach
                    <ul class="page-check-list">
                        @foreach ($homepage['trust_points'] as $point)
                            <li><span><svg class="icon"><use href="#icon-check"/></svg></span>{{ $point['title'] }}</li>
                        @endforeach
                    </ul>
                    <a class="text-link" href="{{ route('services') }}">Explore our services <svg class="icon"><use href="#icon-arrow"/></svg></a>
                </div>
            </div>
        </section>

        <section class="page-stats-strip" aria-label="Endocare in numbers">
            <div class="container page-stats-grid">
                <div><strong>25+</strong><span>years of combined experience</span></div>
                @foreach ($homepage['about']['facts'] as $fact)
                    <div><strong>{{ $fact['value'] }}</strong><span>{{ $fact['label'] }}</span></div>
                @endforeach
            </div>
        </section>

        <section class="page-commitment section">
            <div class="container page-split">
                <div class="page-copy">
                    <p class="eyebrow"><span class="eyebrow-dot"></span>{{ $homepage['commitment']['eyebrow'] }}</p>
                    <h2>{{ $homepage['commitment']['title_prefix'] }} <span>{{ $homepage['commitment']['title_highlight'] }}</span></h2>
                    <p>{{ $homepage['commitment']['description'] }}</p>
                    <div class="page-commitment-points">
                        @foreach ($homepage['commitment']['points'] as $point)
                            <article><h3>{{ $point['title'] }}</h3><p>{{ $point['description'] }}</p></article>
                        @endforeach
                    </div>
                </div>
                <div class="page-image-stack page-commitment-images">
                    @foreach ($homepage['commitment']['photos'] as $photo)
                        <img src="{{ asset($photo['image']) }}" alt="{{ $photo['alt'] }}" width="600" height="420" loading="lazy">
                    @endforeach
                    <span class="image-stack-badge"><strong>{{ $homepage['commitment']['experience'] }}</strong><small>{{ $homepage['commitment']['experience_label'] }}</small></span>
                </div>
            </div>
        </section>

        <section class="page-values section">
            <div class="container">
                <div class="page-section-heading">
                    <p class="eyebrow"><span class="eyebrow-dot"></span>What we stand for</p>
                    <h2>Care built around your comfort and choices</h2>
                    <p>Every appointment starts with listening, clear explanations and a plan shaped around your needs.</p>
                </div>
                <div class="page-value-grid">
                    @foreach ($homepage['trust_points'] as $point)
                        <article class="page-value-card">
                            <span class="page-value-icon"><svg class="icon"><use href="#{{ $point['icon'] }}"/></svg></span>
                            <h3>{{ $point['title'] }}</h3>
                            <p>{{ $point['description'] }}</p>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="page-team section">
            <div class="container">
                <div class="page-section-heading">
                    <p class="eyebrow"><span class="eyebrow-dot"></span>Our clinicians</p>
                    <h2>Meet our expert dentists</h2>
                    <p>Specialist clinicians who take time to understand your concerns and explain your treatment options.</p>
                </div>
                <div class="team-grid">
                    @foreach ($homepage['dentists'] as $dentist)
                        <article class="team-card">
                            <img src="{{ asset($dentist['image']) }}" alt="{{ $dentist['image_alt'] }}" width="600" height="600" loading="lazy">
                            <div>
                                <span class="team-department">{{ $dentist['department'] }}</span>
                                <h3>{{ $dentist['name'] }}</h3>
                                <p>{{ $dentist['qualification'] }}</p>
                                <small>{{ $dentist['focus'] }}</small>
                            </div>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="page-reviews section">
            <div class="container">
                <div class="page-section-heading">
                    <p class="eyebrow"><span class="eyebrow-dot"></span>Patient experiences</p>
                    <h2>Real stories of exceptional care</h2>
                    <p>Every visit is different. We value the trust patients place in our team.</p>
                </div>
                <div class="page-review-grid">
                    @foreach ($homepage['reviews'] as $review)
                        <article class="review-card">
                            <div class="review-stars" aria-label="{{ $review['rating'] }} out of 5 stars">★★★★★</div>
                            <p>{{ $review['summary'] }}</p>
                            <span class="page-review-source">Patient feedback</span>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="faq-section section">
            <div class="container">
                <div class="page-section-heading">
                    <p class="eyebrow"><span class="eyebrow-dot"></span>Questions and answers</p>
                    <h2>Everything you need to know about dental care</h2>
                </div>
                <div class="faq-list page-faq-list">
                    @foreach (array_slice($homepage['faqs'], 0, 5) as $faq)
                        <details class="faq-item">
                            <summary>{{ $faq['question'] }}<span class="faq-toggle"></span></summary>
                            <div class="faq-answer"><p>{{ $faq['answer'] }}</p></div>
                        </details>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="page-cta-band">
            <div class="container page-cta-inner">
                <div><p class="eyebrow eyebrow-light">Your next step</p><h2>Ready to take care of your smile?</h2><p>Talk with our team about a visit that suits you.</p></div>
                <a class="button button-light" href="{{ route('contact') }}#appointment">Book an appointment <svg class="icon"><use href="#icon-arrow-up-right"/></svg></a>
            </div>
        </section>
        @include('partials.book-appointment')
    @elseif ($pageType === 'services')
        <section class="page-services section">
            <div class="container">
                <div class="page-section-heading page-services-heading">
                    <h2>Our services</h2>
                </div>
                <div class="page-service-grid">
                    @foreach ($services as $slug => $service)
                        <article class="page-service-card">
                            <a class="page-service-image" href="{{ route('service.show', ['slug' => $slug]) }}">
                                <img src="{{ asset($service['image']) }}" alt="{{ $service['image_alt'] }}" width="600" height="400" loading="lazy">
                            </a>
                            <div class="page-service-content">
                                <span class="service-index">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                                <h2><a href="{{ route('service.show', ['slug' => $slug]) }}">{{ $service['nav_title'] }}</a></h2>
                                <p>{{ $service['hero_description'] }}</p>
                                <div class="page-service-card-footer">
                                    <strong>{{ $service['price'] }}</strong>
                                    <a class="card-link" href="{{ route('service.show', ['slug' => $slug]) }}">View treatment <svg class="icon"><use href="#icon-arrow"/></svg></a>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="page-values section">
            <div class="container">
                <div class="page-section-heading">
                    <p class="eyebrow"><span class="eyebrow-dot"></span>Why choose Endocare</p>
                    <h2>Specialist care with clear guidance</h2>
                </div>
                <div class="page-value-grid page-value-grid-four">
                    <article class="page-value-card"><span class="page-value-icon"><svg class="icon"><use href="#icon-shield"/></svg></span><h3>Specialist-led care</h3><p>Meet clinicians with focused training across restorative and surgical dental care.</p></article>
                    <article class="page-value-card"><span class="page-value-icon"><svg class="icon"><use href="#icon-spark"/></svg></span><h3>Modern facilities</h3><p>Access contemporary equipment and a considered approach to diagnosis and treatment.</p></article>
                    <article class="page-value-card"><span class="page-value-icon"><svg class="icon"><use href="#icon-heart"/></svg></span><h3>Patient-first visits</h3><p>Discuss your questions and preferences before deciding how to move forward.</p></article>
                    <article class="page-value-card"><span class="page-value-icon"><svg class="icon"><use href="#icon-check"/></svg></span><h3>Clear next steps</h3><p>Understand the recommended plan, expected visits and fees before treatment.</p></article>
                </div>
            </div>
        </section>

        <section class="faq-section section">
            <div class="container">
                <div class="page-section-heading">
                    <p class="eyebrow"><span class="eyebrow-dot"></span>Questions and answers</p>
                    <h2>Everything you need to know about dental care in Lucknow</h2>
                </div>
                <div class="faq-list page-faq-list">
                    @foreach (array_slice($homepage['faqs'], 0, 6) as $faq)
                        <details class="faq-item">
                            <summary>{{ $faq['question'] }}<span class="faq-toggle"></span></summary>
                            <div class="faq-answer"><p>{{ $faq['answer'] }}</p></div>
                        </details>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="page-cta-band">
            <div class="container page-cta-inner">
                <div><p class="eyebrow eyebrow-light">Personal guidance</p><h2>Not sure where to start?</h2><p>Tell us what is concerning you and our team can help arrange the right appointment.</p></div>
                <a class="button button-light" href="{{ route('contact') }}#appointment">Talk to our team <svg class="icon"><use href="#icon-arrow-up-right"/></svg></a>
            </div>
        </section>
    @elseif ($pageType === 'service')
        <section class="page-intro section">
            <div class="container page-split">
                <div class="page-image-stack">
                    <img src="{{ asset($page['image']) }}" alt="{{ $page['image_alt'] }}" width="900" height="650" loading="lazy">
                    <span class="image-stack-badge"><strong>{{ $page['price'] }}</strong><small>Indicative starting fee · final plan after examination</small></span>
                </div>
                <div class="page-copy">
                    <p class="eyebrow"><span class="eyebrow-dot"></span>{{ $page['nav_title'] }}</p>
                    <h2>{{ $page['intro_title'] ?? $page['title'].' for complete dental care' }}</h2>
                    <p>{{ $page['intro'] }}</p>
                    <p>Your dentist will review your symptoms, medical history and examination findings before recommending a treatment plan.</p>
                    <a class="button button-primary" href="{{ route('contact') }}#appointment">Request a consultation <svg class="icon"><use href="#icon-arrow-up-right"/></svg></a>
                </div>
            </div>
        </section>

        @if (!empty($page['includes']))
            <section class="service-includes section">
                <div class="container service-includes-grid">
                    <div class="page-section-heading">
                        <p class="eyebrow"><span class="eyebrow-dot"></span>What your visit can include</p>
                        <h2>Simple steps that protect your smile.</h2>
                        <p>We tailor preventive care to your age, dental history and risk factors. Your dentist will recommend only what is useful for you.</p>
                    </div>
                    <div class="service-includes-list">
                        @foreach ($page['includes'] as $include)
                            <div><span><svg class="icon"><use href="#icon-check"/></svg></span><strong>{{ $include }}</strong></div>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif

        <section class="page-symptoms section">
            <div class="container">
                <div class="page-section-heading">
                    <p class="eyebrow"><span class="eyebrow-dot"></span>When to seek advice</p>
                    <h2>{{ $page['conditions_title'] ?? 'When to speak with a dentist' }}</h2>
                    <p>These concerns can have different causes. A clinical assessment is the best way to understand what is happening and what care may help.</p>
                </div>
                <div class="page-symptom-grid">
                    @foreach ($page['situations'] as $situation)
                        <article class="page-symptom-card"><span><svg class="icon"><use href="#icon-tooth"/></svg></span><h3>{{ $situation }}</h3></article>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="page-process section">
            <div class="container page-process-grid">
                <div class="page-section-heading">
                    <p class="eyebrow eyebrow-light"><span class="eyebrow-dot"></span>Your appointment</p>
                    <h2>{{ $page['process_title'] ?? 'A clear plan, one step at a time' }}</h2>
                    <p>We explain findings and options before moving forward, so you can make an informed decision about your care.</p>
                    <a class="button button-light" href="{{ route('contact') }}#appointment">Book an assessment <svg class="icon"><use href="#icon-arrow-up-right"/></svg></a>
                </div>
                <ol class="page-process-list">
                    <li><span>01</span><div><h3>Listen and assess</h3><p>Discuss your concern, dental history and any symptoms with the clinician.</p></div></li>
                    <li><span>02</span><div><h3>Explain the options</h3><p>Review examination findings and any recommended tests or imaging.</p></div></li>
                    <li><span>03</span><div><h3>Agree on a plan</h3><p>Understand the proposed treatment, alternatives, fees and likely visits.</p></div></li>
                    <li><span>04</span><div><h3>Review and follow up</h3><p>Receive aftercare guidance and arrange a follow-up when needed.</p></div></li>
                </ol>
            </div>
        </section>

        <section class="page-treatment-info section">
            <div class="container page-treatment-grid">
                <div>
                    <p class="eyebrow"><span class="eyebrow-dot"></span>About the treatment</p>
                    <h2>{{ $page['definition_title'] ?? $page['title'].': what to know' }}</h2>
                    <p>{{ $page['intro'] }}</p>
                    <p>Every treatment plan is individual. Your dentist will explain the expected benefits, limitations, alternatives and aftercare based on your examination.</p>
                </div>
                <aside class="page-fee-card">
                    <span class="page-value-icon"><svg class="icon"><use href="#icon-calendar"/></svg></span>
                    <p class="eyebrow">Transparent Pricing</p>
                    <h3>{{ $page['price'] }}</h3>
                    <p>The final cost depends on your diagnosis and the treatment required. Contact the clinic for an assessment and a clear estimate.</p>
                    <a class="button button-primary" href="{{ route('contact') }}#appointment">Ask about this service <svg class="icon"><use href="#icon-arrow-up-right"/></svg></a>
                </aside>
            </div>
        </section>

        <section class="page-benefits-section section">
            <div class="container">
                <div class="page-section-heading">
                    <p class="eyebrow"><span class="eyebrow-dot"></span>Thoughtful dental care</p>
                    <h2>What you will gain</h2>
                    <p>A treatment decision should be informed, personal and based on a clinical assessment.</p>
                </div>
                <div class="page-value-grid page-value-grid-four">
                    <article class="page-value-card"><span class="page-value-icon"><svg class="icon"><use href="#icon-check"/></svg></span><h3>A careful assessment</h3><p>Your dentist reviews your concern and explains relevant findings.</p></article>
                    <article class="page-value-card"><span class="page-value-icon"><svg class="icon"><use href="#icon-spark"/></svg></span><h3>Options explained</h3><p>Understand suitable treatment choices, alternatives and limitations.</p></article>
                    <article class="page-value-card"><span class="page-value-icon"><svg class="icon"><use href="#icon-heart"/></svg></span><h3>Care planned with you</h3><p>Your preferences and health history are part of the discussion.</p></article>
                    <article class="page-value-card"><span class="page-value-icon"><svg class="icon"><use href="#icon-shield"/></svg></span><h3>Aftercare guidance</h3><p>Know what to expect after treatment and when to arrange a review.</p></article>
                </div>
            </div>
        </section>

        @if (count($homepage['stories']['videos']))
            <section class="page-patient-stories section">
                <div class="container">
                    <div class="page-section-heading">
                        <p class="eyebrow"><span class="eyebrow-dot"></span>Patient experiences</p>
                        <h2>Hear from our real patients</h2>
                    </div>
                    <div class="video-story-grid page-video-grid">
                        @foreach (array_slice($homepage['stories']['videos'], 0, 3) as $video)
                            <article class="video-story-card">
                                <div class="video-story-frame"><iframe src="https://www.youtube-nocookie.com/embed/{{ $video['video_id'] }}" title="{{ $video['title'] }} — {{ $video['treatment'] }}" loading="lazy" referrerpolicy="strict-origin-when-cross-origin" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" allowfullscreen></iframe></div>
                                <div class="video-story-copy"><strong>{{ $video['title'] }}</strong><small>{{ $video['treatment'] }}</small></div>
                            </article>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif

        <section class="faq-section section">
            <div class="container">
                <div class="page-section-heading">
                    <p class="eyebrow"><span class="eyebrow-dot"></span>Questions and answers</p>
                    <h2>About {{ strtolower($page['nav_title']) }}</h2>
                </div>
                <div class="faq-list page-faq-list">
                    @foreach ($page['faqs'] as $faq)
                        <details class="faq-item">
                            <summary>{{ $faq['question'] }}<span class="faq-toggle"></span></summary>
                            <div class="faq-answer"><p>{{ $faq['answer'] }}</p></div>
                        </details>
                    @endforeach
                </div>
            </div>
        </section>
    @elseif ($pageType === 'gallery')
        <section class="page-gallery-section section">
            <div class="container">
                <div class="page-section-heading">
                    <p class="eyebrow"><span class="eyebrow-dot"></span>Our Gallery</p>
                    <h2>Inside Endocare Dental</h2>
                    <p>A look at our treatments, technology and the smiles we care for. Filter by treatment to explore.</p>
                </div>
                <div class="page-gallery-filters" role="group" aria-label="Filter gallery by treatment">
                    @foreach (['All', 'Implants', 'Orthodontics', 'Teeth Whitening', 'Veneers'] as $category)
                        <button type="button" data-gallery-filter="{{ strtolower($category) }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}">{{ $category }}</button>
                    @endforeach
                </div>
                <div class="page-gallery-grid">
                    @foreach ($page['images'] as $image)
                        <figure class="page-gallery-card" data-gallery-item="{{ strtolower($image['category']) }}">
                            <a class="page-gallery-link" href="{{ asset($image['image']) }}" data-gallery-image data-gallery-alt="{{ $image['alt'] }}">
                                <img src="{{ asset($image['image']) }}" alt="{{ $image['alt'] }}" width="800" height="600" loading="lazy">
                                <span class="page-gallery-view">View larger</span>
                            </a>
                            <figcaption><span>{{ $image['category'] }}</span><strong>{{ $image['alt'] }}</strong></figcaption>
                        </figure>
                    @endforeach
                </div>
            </div>
        </section>
        <dialog class="page-gallery-lightbox" data-gallery-lightbox aria-label="Gallery image">
            <form method="dialog"><button class="page-gallery-close" aria-label="Close image">×</button></form>
            <img src="" alt="" data-gallery-lightbox-image>
            <p data-gallery-lightbox-caption></p>
        </dialog>
    @elseif ($pageType === 'locations' || $pageType === 'location')
        <section class="location-section page-location-section section">
            <div class="container">
                <div class="page-section-heading">
                    <p class="eyebrow"><span class="eyebrow-dot"></span>Visit Endocare</p>
                    <h2>{{ $clinic['name'] }}</h2>
                    <p>Our clinic is located on Faizabad Road, with easy access from Chinhat and nearby areas.</p>
                </div>
                <div class="page-location-grid">
                    <div class="page-location-details">
                        <article class="page-location-card"><span class="page-value-icon"><svg class="icon"><use href="#icon-pin"/></svg></span><div><h3>Address</h3><p>{{ $clinic['address'] }}</p></div></article>
                        @if ($phoneLink)
                            <article class="page-location-card"><span class="page-value-icon"><svg class="icon"><use href="#icon-phone"/></svg></span><div><h3>Contact</h3><a href="tel:{{ $phoneLink }}">{{ $clinic['phone'] }}</a></div></article>
                        @endif
                        <article class="page-location-card"><span class="page-value-icon"><svg class="icon"><use href="#icon-clock"/></svg></span><div><h3>Opening hours</h3>@foreach ($clinic['hours_schedule'] as $schedule)<p><strong>{{ $schedule['days'] }}:</strong> {{ $schedule['hours'] }}</p>@endforeach</div></article>
                        <a class="button button-primary" href="{{ $homepage['location']['map_url'] ?: 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($clinic['address']) }}" target="_blank" rel="noopener noreferrer">Get directions <svg class="icon"><use href="#icon-arrow-up-right"/></svg></a>
                    </div>
                    <iframe class="location-map page-location-map" src="{{ $homepage['location']['map_embed_url'] }}" title="Map showing the clinic location" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>
                </div>
            </div>
        </section>
        @include('partials.book-appointment')
    @elseif ($pageType === 'blog')
        <section class="page-blog-section section">
            <div class="container">
                <div class="page-blog-layout">
                    <aside class="page-blog-sidebar" aria-label="Filter articles">
                        <p class="eyebrow"><span class="eyebrow-dot"></span>Filter by</p>
                        <label for="blog-search">Search articles</label>
                        <div class="page-blog-search">
                            <input id="blog-search" type="search" placeholder="Search articles" data-blog-search>
                            <button type="button" data-blog-search-button aria-label="Search articles"><svg class="icon"><use href="#icon-arrow"/></svg></button>
                        </div>
                        <h2>Category</h2>
                        <div class="page-blog-categories" role="group" aria-label="Article category">
                            <button type="button" data-blog-category="all" aria-pressed="true">All articles <span>{{ count($homepage['guides']) }}</span></button>
                            @foreach (collect($homepage['guides'])->pluck('category')->unique() as $category)
                                <button type="button" data-blog-category="{{ strtolower($category) }}" aria-pressed="false">{{ $category }} <span>{{ collect($homepage['guides'])->where('category', $category)->count() }}</span></button>
                            @endforeach
                        </div>
                        <div class="page-blog-question">
                            <p>Have a question about your teeth?</p>
                            <strong>4.9/5 <span>★</span></strong>
                            <small>{{ $homepage['stories']['review_count'] }} Google reviews from patients in Lucknow</small>
                            <a href="{{ route('contact') }}#appointment">Book Appointment</a>
                        </div>
                    </aside>
                    <div class="page-blog-results">
                        <div class="page-blog-heading">
                            <h2>Latest articles</h2>
                            <p>{{ count($homepage['guides']) }} articles</p>
                        </div>
                        <div class="page-blog-grid">
                    @foreach ($homepage['guides'] as $article)
                        <article class="guide-card page-blog-card" data-blog-card data-category="{{ strtolower($article['category']) }}" data-search-text="{{ strtolower($article['title'].' '.$article['description']) }}">
                            <a class="guide-image" href="{{ $article['url'] }}" target="_blank" rel="noopener noreferrer">
                                <img src="{{ asset($article['image']) }}" alt="{{ $article['image_alt'] }}" width="800" height="500" loading="lazy">
                            </a>
                            <div class="guide-content">
                                <p class="guide-category">{{ strtoupper($article['category']) }}</p>
                                <h2><a href="{{ $article['url'] }}" target="_blank" rel="noopener noreferrer">{{ $article['title'] }}</a></h2>
                                <p class="page-blog-meta">{{ $article['author'] ?? 'Endocare Dental' }} <span>{{ $article['published_at'] ?? '' }}</span></p>
                                <a class="card-link" href="{{ $article['url'] }}" target="_blank" rel="noopener noreferrer">Read <svg class="icon"><use href="#icon-arrow"/></svg></a>
                            </div>
                        </article>
                    @endforeach
                        </div>
                        <p class="page-blog-empty" data-blog-empty hidden>No articles match your search.</p>
                    </div>
                </div>
            </div>
        </section>
    @elseif ($pageType === 'contact')
        <section class="page-contact-section section" id="appointment">
            <div class="container">
                <div class="page-contact-grid">
                    <div class="page-contact-info">
                        <article class="page-location-card">
                            <span class="page-value-icon"><svg class="icon"><use href="#icon-pin"/></svg></span>
                            <div><h2>Address</h2><p>{{ $clinic['address'] }}</p><a href="{{ $homepage['location']['map_url'] ?: 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($clinic['address']) }}" target="_blank" rel="noopener noreferrer">Get directions <svg class="icon"><use href="#icon-arrow"/></svg></a></div>
                        </article>
                        @if ($phoneLink)
                            <article class="page-location-card">
                                <span class="page-value-icon"><svg class="icon"><use href="#icon-phone"/></svg></span>
                                <div><h2>Contact</h2><a href="tel:{{ $phoneLink }}">+91 {{ $clinic['phone'] }}</a>
                                    @if (!empty($page['secondary_phone']))
                                        <a href="tel:{{ preg_replace('/[^0-9+]/', '', $page['secondary_phone']) }}">+91 {{ $page['secondary_phone'] }}</a>
                                    @endif
                                    @if ($clinic['email'])<a href="mailto:{{ $clinic['email'] }}">{{ $clinic['email'] }}</a>@endif
                                    @if ($whatsappLink)<a href="{{ $whatsappLink }}" target="_blank" rel="noopener noreferrer">WhatsApp us <svg class="icon"><use href="#icon-arrow"/></svg></a>@endif
                                </div>
                            </article>
                        @endif
                        <article class="page-location-card">
                            <span class="page-value-icon"><svg class="icon"><use href="#icon-clock"/></svg></span>
                            <div><h2>Opening Hours</h2>@foreach ($clinic['hours_schedule'] as $schedule)<p>{{ $schedule['days'] }}: {{ $schedule['hours'] }}</p>@endforeach<a href="#contact-form">Send us a message <svg class="icon"><use href="#icon-arrow"/></svg></a></div>
                        </article>
                    </div>
                    @if(session('lead_received'))<div class="workspace-success lead-public-success" role="status">{{ session('lead_received') }}</div>@endif
                    @if($leadClinics->isNotEmpty())
                        <form id="contact-form" class="appointment-form page-contact-form page-contact-live-form" action="{{ route('leads.store') }}" method="post" aria-label="Contact form">
                            @csrf
                            <div class="page-contact-form-heading"><p class="eyebrow">Contact form</p><h2>Get in touch with us.</h2><p>Our clinic team will contact you about this enquiry.</p></div>
                            <div class="lead-honeypot" aria-hidden="true"><label>Leave this field empty<input name="company" tabindex="-1" autocomplete="off"></label></div>
                            <div class="form-grid">
                                <label class="form-full">Clinic<select name="clinic_id" required><option value="">Choose a clinic</option>@foreach($leadClinics as $leadClinic)<option value="{{ $leadClinic->id }}" @selected((string) old('clinic_id') === (string) $leadClinic->id)>{{ $leadClinic->name }}</option>@endforeach</select>@error('clinic_id')<span class="form-error">{{ $message }}</span>@enderror</label>
                                <label class="form-full">Full Name<input name="full_name" autocomplete="name" placeholder="Enter Your Name" value="{{ old('full_name') }}" required>@error('full_name')<span class="form-error">{{ $message }}</span>@enderror</label>
                                <label class="form-full">Your Email<input name="email" type="email" autocomplete="email" placeholder="Enter Your Email" value="{{ old('email') }}">@error('email')<span class="form-error">{{ $message }}</span>@enderror</label>
                                <label class="form-full">Phone Number<input name="phone" type="tel" autocomplete="tel" placeholder="Enter Your Number" value="{{ old('phone') }}" required>@error('phone')<span class="form-error">{{ $message }}</span>@enderror</label>
                                <label class="form-full">Message<textarea name="message" rows="4" placeholder="Write Message..." required>{{ old('message') }}</textarea>@error('message')<span class="form-error">{{ $message }}</span>@enderror</label>
                                <label class="lead-contact-consent form-full"><input type="checkbox" name="contact_consent" value="yes" @checked(old('contact_consent')) required><span>I agree to be contacted by this clinic about my enquiry. My details will not be used for unrelated marketing.</span></label>
                                @error('contact_consent')<p class="form-error form-full">{{ $message }}</p>@enderror
                            </div>
                            <button class="button form-submit" type="submit">Submit enquiry <svg class="icon"><use href="#icon-arrow-up-right"/></svg></button>
                        </form>
                    @else
                        <div id="contact-form" class="appointment-form page-contact-form page-contact-live-form"><div class="page-contact-form-heading"><p class="eyebrow">Contact form</p><h2>Get in touch with us.</h2><p>Online enquiries are not enabled for this website workspace yet. Please call or message the clinic directly.</p></div>@if($whatsappLink)<a class="button form-submit" href="{{ $whatsappLink }}" target="_blank" rel="noopener noreferrer">Message on WhatsApp</a>@endif</div>
                    @endif
                </div>
                <iframe class="location-map page-contact-map" src="{{ $homepage['location']['map_embed_url'] }}" title="Map showing the Endocare Dental clinic location" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>
            </div>
        </section>
        <section class="page-cta-band page-contact-cta">
            <div class="container page-cta-inner">
                <div><p class="eyebrow eyebrow-light">Ready to book your dental visit?</p><h2>Specialist-led care in Lucknow, open 7 days a week.</h2><p>Book online, call or message us on WhatsApp.</p></div>
                <div class="page-contact-cta-actions">
                    <a class="button button-light" href="{{ route('contact') }}#contact-form">Book Appointment <svg class="icon"><use href="#icon-arrow-up-right"/></svg></a>
                    @if ($phoneLink)<a class="button button-ghost" href="tel:{{ $phoneLink }}">{{ $clinic['phone'] }}</a>@endif
                    @if ($whatsappLink)<a class="button button-ghost" href="{{ $whatsappLink }}" target="_blank" rel="noopener noreferrer">WhatsApp</a>@endif
                </div>
            </div>
        </section>
    @endif
@endsection
