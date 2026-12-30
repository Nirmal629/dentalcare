@extends('layouts.site')

@php
    $pageCopy = $siteCopy['pages'];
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
            <nav class="page-breadcrumb" aria-label="{{ data_get($pageCopy, 'breadcrumb_aria', 'Breadcrumb') }}">
                <a href="{{ $homeUrl }}">{{ data_get($pageCopy, 'breadcrumb_home') }}</a>
                <span aria-hidden="true">/</span>
                @if ($pageType === 'service')
                    <a href="{{ route('services') }}">{{ data_get($pageCopy, 'breadcrumb_services') }}</a>
                    <span aria-hidden="true">/</span>
                @elseif ($pageType === 'location')
                    <a href="{{ route('locations') }}">{{ data_get($pageCopy, 'breadcrumb_locations') }}</a>
                    <span aria-hidden="true">/</span>
                @endif
                <span aria-current="page">{{ $page['hero_title'] ?? $page['title'] }}</span>
            </nav>
            @if (in_array($pageType, ['services', 'gallery', 'blog', 'contact'], true))
                @if (!empty($page['hero_image']))
                    <img class="reference-photo" src="{{ asset($page['hero_image']) }}" alt="{{ $page['hero_image_alt'] ?? '' }}" fetchpriority="high">
                @endif
                <div class="page-reference-hero">
                    <p class="eyebrow"><span class="eyebrow-dot"></span>{{ $page['hero_eyebrow'] }}</p>
                    <h1>{{ $page['hero_title'] ?? $page['title'] }}</h1>
                    <p class="page-reference-description">{{ $page['hero_description'] }}</p>
                    <div class="page-reference-rating">
                        <strong><span aria-hidden="true">G ★</span> {{ $homepage['stories']['review_score'] }}/5 <span>{{ data_get($pageCopy, 'hero_rating_average') }}</span></strong>
                        <span>{{ str_replace('{count}', $homepage['stories']['review_count'], data_get($pageCopy, 'google_reviews_from_patients')) }}</span>
                    </div>
                    <div class="page-hero-actions">
                        @if ($pageType !== 'contact')
                            <a class="button button-primary" href="{{ $appointmentUrl }}">{{ data_get($pageCopy, 'book_appointment') }} <svg class="icon"><use href="#icon-arrow-up-right"/></svg></a>
                        @endif
                        @if ($phoneLink)
                            <a class="button button-outline" href="tel:{{ $phoneLink }}"><svg class="icon"><use href="#icon-phone"/></svg>{{ str_replace('{phone}', $clinic['phone'], data_get($pageCopy, 'call')) }}</a>
                        @endif
                    </div>
                    <p class="page-reference-open">{{ data_get($pageCopy, 'open_days') }}</p>
                </div>
            @else
                <div class="page-hero-grid">
                    <div class="page-hero-copy">
                        <p class="eyebrow"><span class="eyebrow-dot"></span>{{ data_get($pageCopy, 'hero_brandline') }}</p>
                        <h1>{{ $page['hero_title'] ?? $page['title'] }}</h1>
                        <p>{{ $page['hero_description'] }}</p>
                        <div class="page-hero-actions">
                            <a class="button button-primary" href="{{ $appointmentUrl }}">{{ data_get($pageCopy, 'book_appointment') }} <svg class="icon"><use href="#icon-arrow-up-right"/></svg></a>
                            @if ($phoneLink)
                                <a class="button button-outline" href="tel:{{ $phoneLink }}"><svg class="icon"><use href="#icon-phone"/></svg>{{ data_get($pageCopy, 'call_clinic') }}</a>
                            @endif
                        </div>
                    </div>
                    <div class="page-hero-visual">
                        <span class="dental-float page-dental-float" aria-hidden="true"><svg class="icon"><use href="#icon-tooth"/></svg></span>
                        @if (!empty($page['hero_image']))
                            <img src="{{ asset($page['hero_image']) }}" alt="{{ $page['hero_image_alt'] ?? '' }}" width="768" height="512" fetchpriority="high">
                        @endif
                        <span class="page-hero-caption"><svg class="icon"><use href="#icon-shield"/></svg> {{ data_get($pageCopy, 'hero_caption') }}</span>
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
                    <span class="image-stack-badge"><strong>{{ data_get($pageCopy, 'about.experience_value') }}</strong><small>{{ data_get($pageCopy, 'about.experience') }}</small></span>
                </div>
                <div class="page-copy">
                    <p class="eyebrow"><span class="eyebrow-dot"></span>{{ data_get($pageCopy, 'about.eyebrow') }}</p>
                    <h2>{{ data_get($pageCopy, 'about.title') }}</h2>
                    @foreach ($homepage['about']['paragraphs'] as $paragraph)
                        <p>{{ $paragraph }}</p>
                    @endforeach
                    <ul class="page-check-list">
                        @foreach ($homepage['trust_points'] as $point)
                            <li><span><svg class="icon"><use href="#icon-check"/></svg></span>{{ $point['title'] }}</li>
                        @endforeach
                    </ul>
                    <a class="text-link" href="{{ route('services') }}">{{ data_get($pageCopy, 'about.services') }} <svg class="icon"><use href="#icon-arrow"/></svg></a>
                </div>
            </div>
        </section>

        <section class="page-stats-strip" aria-label="{{ data_get($pageCopy, 'about.stats_aria') }}">
            <div class="container page-stats-grid">
                <div><strong>{{ data_get($pageCopy, 'about.experience_value') }}</strong><span>{{ data_get($pageCopy, 'about.experience') }}</span></div>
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
                    <p class="eyebrow"><span class="eyebrow-dot"></span>{{ data_get($pageCopy, 'about.values_eyebrow') }}</p>
                    <h2>{{ data_get($pageCopy, 'about.values_title') }}</h2>
                    <p>{{ data_get($pageCopy, 'about.values_description') }}</p>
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
                    <p class="eyebrow"><span class="eyebrow-dot"></span>{{ data_get($pageCopy, 'about.team_eyebrow') }}</p>
                    <h2>{{ data_get($pageCopy, 'about.team_title') }}</h2>
                    <p>{{ data_get($pageCopy, 'about.team_description') }}</p>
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
                    <p class="eyebrow"><span class="eyebrow-dot"></span>{{ data_get($pageCopy, 'about.reviews_eyebrow') }}</p>
                    <h2>{{ data_get($pageCopy, 'about.reviews_title') }}</h2>
                    <p>{{ data_get($pageCopy, 'about.reviews_description') }}</p>
                </div>
                <div class="page-review-grid">
                    @foreach ($homepage['reviews'] as $review)
                        <article class="review-card">
                            <div class="review-stars" aria-label="{{ $review['rating'] }} {{ data_get($pageCopy, 'about.rating_aria_suffix') }}">★★★★★</div>
                            <p>{{ $review['summary'] }}</p>
                            <span class="page-review-source">{{ data_get($pageCopy, 'about.review_source') }}</span>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="faq-section section">
            <div class="container">
                <div class="page-section-heading">
                    <p class="eyebrow"><span class="eyebrow-dot"></span>{{ data_get($pageCopy, 'service.faq_eyebrow') }}</p>
                    <h2>{{ data_get($pageCopy, 'about.faq_title') }}</h2>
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
                <div><p class="eyebrow eyebrow-light">{{ data_get($pageCopy, 'about.cta_eyebrow') }}</p><h2>{{ data_get($pageCopy, 'about.cta_title') }}</h2><p>{{ data_get($pageCopy, 'about.cta_description') }}</p></div>
                <a class="button button-light" href="{{ $appointmentUrl }}">{{ data_get($siteCopy, 'shared.footer.book') }} <svg class="icon"><use href="#icon-arrow-up-right"/></svg></a>
            </div>
        </section>
        @include('partials.book-appointment')
    @elseif ($pageType === 'services')
        <section class="page-services section">
            <div class="container">
                <div class="page-section-heading page-services-heading">
                    <h2>{{ data_get($pageCopy, 'services.title') }}</h2>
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
                                    <a class="card-link" href="{{ route('service.show', ['slug' => $slug]) }}">{{ data_get($pageCopy, 'services.view_treatment') }} <svg class="icon"><use href="#icon-arrow"/></svg></a>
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
                    <p class="eyebrow"><span class="eyebrow-dot"></span>{{ data_get($pageCopy, 'services.why_eyebrow') }}</p>
                    <h2>{{ data_get($pageCopy, 'services.why_title') }}</h2>
                </div>
                <div class="page-value-grid page-value-grid-four">
                    @foreach (data_get($pageCopy, 'services.benefits', []) as $benefit)
                        <article class="page-value-card"><span class="page-value-icon"><svg class="icon"><use href="#{{ ['icon-shield', 'icon-spark', 'icon-heart', 'icon-check'][$loop->index] ?? 'icon-check' }}"/></svg></span><h3>{{ $benefit['title'] }}</h3><p>{{ $benefit['description'] }}</p></article>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="faq-section section">
            <div class="container">
                <div class="page-section-heading">
                    <p class="eyebrow"><span class="eyebrow-dot"></span>{{ data_get($pageCopy, 'about.faq_eyebrow') }}</p>
                    <h2>{{ data_get($pageCopy, 'services.faq_title') }}</h2>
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
                <div><p class="eyebrow eyebrow-light">{{ data_get($pageCopy, 'services.cta_eyebrow') }}</p><h2>{{ data_get($pageCopy, 'services.cta_title') }}</h2><p>{{ data_get($pageCopy, 'services.cta_description') }}</p></div>
                <a class="button button-light" href="{{ $appointmentUrl }}">{{ data_get($pageCopy, 'services.cta_button') }} <svg class="icon"><use href="#icon-arrow-up-right"/></svg></a>
            </div>
        </section>
    @elseif ($pageType === 'service')
        <section class="page-intro section">
            <div class="container page-split">
                <div class="page-image-stack">
                    <img src="{{ asset($page['image']) }}" alt="{{ $page['image_alt'] }}" width="900" height="650" loading="lazy">
                    <span class="image-stack-badge"><strong>{{ $page['price'] }}</strong><small>{{ data_get($pageCopy, 'service.price_note') }}</small></span>
                </div>
                <div class="page-copy">
                    <p class="eyebrow"><span class="eyebrow-dot"></span>{{ $page['nav_title'] }}</p>
                    <h2>{{ $page['intro_title'] ?? $page['title'].data_get($pageCopy, 'service.intro_default_suffix') }}</h2>
                    <p>{{ $page['intro'] }}</p>
                    <p>{{ data_get($pageCopy, 'service.assessment') }}</p>
                    <a class="button button-primary" href="{{ $appointmentUrl }}">{{ data_get($pageCopy, 'service.consultation') }} <svg class="icon"><use href="#icon-arrow-up-right"/></svg></a>
                </div>
            </div>
        </section>

        @if (!empty($page['includes']))
            <section class="service-includes section">
                <div class="container service-includes-grid">
                    <div class="page-section-heading">
                        <p class="eyebrow"><span class="eyebrow-dot"></span>{{ data_get($pageCopy, 'service.includes_eyebrow') }}</p>
                        <h2>{{ data_get($pageCopy, 'service.includes_title') }}</h2>
                        <p>{{ data_get($pageCopy, 'service.includes_description') }}</p>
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
                    <p class="eyebrow"><span class="eyebrow-dot"></span>{{ data_get($pageCopy, 'service.symptoms_eyebrow') }}</p>
                    <h2>{{ $page['conditions_title'] ?? data_get($pageCopy, 'service.symptoms_default_title') }}</h2>
                    <p>{{ data_get($pageCopy, 'service.symptoms_description') }}</p>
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
                    <p class="eyebrow eyebrow-light"><span class="eyebrow-dot"></span>{{ data_get($pageCopy, 'service.appointment_eyebrow') }}</p>
                    <h2>{{ $page['process_title'] ?? data_get($pageCopy, 'service.process_default_title') }}</h2>
                    <p>{{ data_get($pageCopy, 'service.process_description') }}</p>
                    <a class="button button-light" href="{{ $appointmentUrl }}">{{ data_get($pageCopy, 'service.assessment_cta') }} <svg class="icon"><use href="#icon-arrow-up-right"/></svg></a>
                </div>
                <ol class="page-process-list">
                    @foreach (data_get($pageCopy, 'service.process_steps', []) as $step)
                        <li><span>{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span><div><h3>{{ $step['title'] }}</h3><p>{{ $step['description'] }}</p></div></li>
                    @endforeach
                </ol>
            </div>
        </section>

        <section class="page-treatment-info section">
            <div class="container page-treatment-grid">
                <div>
                    <p class="eyebrow"><span class="eyebrow-dot"></span>{{ data_get($pageCopy, 'service.treatment_eyebrow') }}</p>
                    <h2>{{ $page['definition_title'] ?? $page['title'].data_get($pageCopy, 'service.definition_default_suffix') }}</h2>
                    <p>{{ $page['intro'] }}</p>
                    <p>{{ data_get($pageCopy, 'service.individual_plan') }}</p>
                </div>
                <aside class="page-fee-card">
                    <span class="page-value-icon"><svg class="icon"><use href="#icon-calendar"/></svg></span>
                    <p class="eyebrow">{{ data_get($pageCopy, 'service.pricing') }}</p>
                    <h3>{{ $page['price'] }}</h3>
                    <p>{{ data_get($pageCopy, 'service.fee_description') }}</p>
                    <a class="button button-primary" href="{{ $appointmentUrl }}">{{ data_get($pageCopy, 'service.fee_cta') }} <svg class="icon"><use href="#icon-arrow-up-right"/></svg></a>
                </aside>
            </div>
        </section>

        <section class="page-benefits-section section">
            <div class="container">
                <div class="page-section-heading">
                    <p class="eyebrow"><span class="eyebrow-dot"></span>{{ data_get($pageCopy, 'service.benefits_eyebrow') }}</p>
                    <h2>{{ data_get($pageCopy, 'service.benefits_title') }}</h2>
                    <p>{{ data_get($pageCopy, 'service.benefits_description') }}</p>
                </div>
                <div class="page-value-grid page-value-grid-four">
                    @foreach (data_get($pageCopy, 'service.benefits', []) as $benefit)
                        <article class="page-value-card"><span class="page-value-icon"><svg class="icon"><use href="#{{ ['icon-check', 'icon-spark', 'icon-heart', 'icon-shield'][$loop->index] ?? 'icon-check' }}"/></svg></span><h3>{{ $benefit['title'] }}</h3><p>{{ $benefit['description'] }}</p></article>
                    @endforeach
                </div>
            </div>
        </section>

        @if (count($homepage['stories']['videos']))
            <section class="page-patient-stories section">
                <div class="container">
                    <div class="page-section-heading">
                        <p class="eyebrow"><span class="eyebrow-dot"></span>{{ data_get($pageCopy, 'service.stories_eyebrow') }}</p>
                        <h2>{{ data_get($pageCopy, 'service.stories_title') }}</h2>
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
                    <p class="eyebrow"><span class="eyebrow-dot"></span>{{ data_get($pageCopy, 'service.faq_eyebrow') }}</p>
                    <h2>{{ data_get($pageCopy, 'service.faq_default_title_prefix') }} {{ strtolower($page['nav_title']) }}</h2>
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
                    <p class="eyebrow"><span class="eyebrow-dot"></span>{{ data_get($pageCopy, 'gallery.eyebrow') }}</p>
                    <h2>{{ data_get($pageCopy, 'gallery.title') }}</h2>
                    <p>{{ data_get($pageCopy, 'gallery.description') }}</p>
                </div>
                <div class="page-gallery-filters" role="group" aria-label="{{ data_get($pageCopy, 'gallery.filter_aria') }}">
                    @foreach (data_get($pageCopy, 'gallery.categories', []) as $category)
                        <button type="button" data-gallery-filter="{{ strtolower($category) }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}">{{ $category }}</button>
                    @endforeach
                </div>
                <div class="page-gallery-grid">
                    @foreach ($page['images'] as $image)
                        <figure class="page-gallery-card" data-gallery-item="{{ strtolower($image['category']) }}">
                            <a class="page-gallery-link" href="{{ asset($image['image']) }}" data-gallery-image data-gallery-alt="{{ $image['alt'] }}">
                                <img src="{{ asset($image['image']) }}" alt="{{ $image['alt'] }}" width="800" height="600" loading="lazy">
                                <span class="page-gallery-view">{{ data_get($pageCopy, 'gallery.view_larger') }}</span>
                            </a>
                            <figcaption><span>{{ $image['category'] }}</span><strong>{{ $image['alt'] }}</strong></figcaption>
                        </figure>
                    @endforeach
                </div>
            </div>
        </section>
        <dialog class="page-gallery-lightbox" data-gallery-lightbox aria-label="{{ data_get($pageCopy, 'gallery.dialog_aria') }}">
            <form method="dialog"><button class="page-gallery-close" aria-label="{{ data_get($pageCopy, 'gallery.close_image') }}">×</button></form>
            <img src="" alt="" data-gallery-lightbox-image>
            <p data-gallery-lightbox-caption></p>
        </dialog>
    @elseif ($pageType === 'locations' || $pageType === 'location')
        <section class="location-section page-location-section section">
            <div class="container">
                <div class="page-section-heading">
                    <p class="eyebrow"><span class="eyebrow-dot"></span>{{ data_get($pageCopy, 'locations.eyebrow') }}</p>
                    <h2>{{ $clinic['name'] }}</h2>
                    <p>{{ data_get($pageCopy, 'locations.description') }}</p>
                </div>
                <div class="page-location-grid">
                    <div class="page-location-details">
                        <article class="page-location-card"><span class="page-value-icon"><svg class="icon"><use href="#icon-pin"/></svg></span><div><h3>{{ data_get($pageCopy, 'locations.address') }}</h3><p>{{ $clinic['address'] }}</p></div></article>
                        @if ($phoneLink)
                            <article class="page-location-card"><span class="page-value-icon"><svg class="icon"><use href="#icon-phone"/></svg></span><div><h3>{{ data_get($pageCopy, 'locations.contact') }}</h3><a href="tel:{{ $phoneLink }}">{{ $clinic['phone'] }}</a></div></article>
                        @endif
                        <article class="page-location-card"><span class="page-value-icon"><svg class="icon"><use href="#icon-clock"/></svg></span><div><h3>{{ data_get($pageCopy, 'locations.hours') }}</h3>@foreach ($clinic['hours_schedule'] as $schedule)<p><strong>{{ $schedule['days'] }}:</strong> {{ $schedule['hours'] }}</p>@endforeach</div></article>
                        <a class="button button-primary" href="{{ $homepage['location']['map_url'] ?: 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($clinic['address']) }}" target="_blank" rel="noopener noreferrer">{{ data_get($pageCopy, 'locations.directions') }} <svg class="icon"><use href="#icon-arrow-up-right"/></svg></a>
                    </div>
                    <iframe class="location-map page-location-map" src="{{ $homepage['location']['map_embed_url'] }}" title="{{ data_get($pageCopy, 'locations.map_title') }}" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>
                </div>
            </div>
        </section>
        @include('partials.book-appointment')
    @elseif ($pageType === 'blog')
        <section class="page-blog-section section">
            <div class="container">
                <div class="page-blog-layout">
                    <aside class="page-blog-sidebar" aria-label="{{ data_get($pageCopy, 'blog.filters_aria') }}">
                        <p class="eyebrow"><span class="eyebrow-dot"></span>{{ data_get($pageCopy, 'blog.filter_by') }}</p>
                        <label for="blog-search">{{ data_get($pageCopy, 'blog.search_label') }}</label>
                        <div class="page-blog-search">
                            <input id="blog-search" type="search" placeholder="{{ data_get($pageCopy, 'blog.search_placeholder') }}" data-blog-search>
                            <button type="button" data-blog-search-button aria-label="{{ data_get($pageCopy, 'blog.search_aria') }}"><svg class="icon"><use href="#icon-arrow"/></svg></button>
                        </div>
                        <h2>{{ data_get($pageCopy, 'blog.category') }}</h2>
                        <div class="page-blog-categories" role="group" aria-label="{{ data_get($pageCopy, 'blog.category_aria') }}">
                            <button type="button" data-blog-category="all" aria-pressed="true">{{ data_get($pageCopy, 'blog.all_articles') }} <span>{{ count($homepage['guides']) + (isset($articles) ? $articles->count() : 0) }}</span></button>
                            @foreach (collect($homepage['guides'])->pluck('category')->unique() as $category)
                                <button type="button" data-blog-category="{{ strtolower($category) }}" aria-pressed="false">{{ $category }} <span>{{ collect($homepage['guides'])->where('category', $category)->count() }}</span></button>
                            @endforeach
                            @if (isset($articles) && $articles->isNotEmpty())
                                <button type="button" data-blog-category="clinician-reviewed" aria-pressed="false">Clinician-reviewed <span>{{ $articles->count() }}</span></button>
                            @endif
                        </div>
                        <div class="page-blog-question">
                            <p>{{ data_get($pageCopy, 'blog.question') }}</p>
                            <strong>4.9/5 <span>★</span></strong>
                            <small>{{ str_replace('{count}', $homepage['stories']['review_count'], data_get($pageCopy, 'google_reviews_from_patients')) }}</small>
                            <a href="{{ $appointmentUrl }}">{{ data_get($pageCopy, 'blog.book') }}</a>
                        </div>
                    </aside>
                    <div class="page-blog-results">
                        @if (isset($reel))
                            <article class="dashboard-card admin-section">
                                <p class="eyebrow">{{ $reel->clinic->name }}</p>
                                <h2>{{ $reel->title }}</h2>
                                <video controls preload="metadata" aria-label="{{ $reel->accessibility_description }}">
                                    <source src="{{ $reelVideoUrl }}" type="{{ $reel->video_mime_type }}">
                                </video>
                                <p>{{ $reel->accessibility_description }}</p>
                                <p>{{ $reel->caption }}</p>
                                <a href="{{ route('blog') }}">Back to stories</a>
                            </article>
                        @elseif (isset($reels) && $reels->isNotEmpty())
                            <section class="dashboard-card admin-section">
                                <h2>Clinic reels</h2>
                                <div class="page-blog-grid">
                                    @foreach ($reels as $reelPost)
                                        <article class="page-blog-card">
                                            <video controls preload="none" aria-label="{{ $reelPost->accessibility_description }}">
                                                <source src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($reelPost->websiteTarget->published_path) }}" type="{{ $reelPost->video_mime_type }}">
                                            </video>
                                            <h3><a href="{{ route('reels.show', $reelPost->slug) }}">{{ $reelPost->title }}</a></h3>
                                            <p>{{ $reelPost->caption }}</p>
                                            <small>{{ $reelPost->clinic->name }}</small>
                                        </article>
                                    @endforeach
                                </div>
                            </section>
                        @endif
                        @if (isset($editorialArticle))
                            <article class="page-blog-article">
                                <p class="guide-category">{{ $editorialArticle->clinic->name }}</p>
                                <h1>{{ $editorialArticle->title }}</h1>
                                <p class="page-blog-meta">Clinic editorial team <span>{{ $editorialArticle->published_at->format('d M Y') }}</span></p>
                                <p>{{ $editorialArticle->summary }}</p>
                                @foreach (preg_split('/\R\s*\R/', $editorialArticle->body) as $paragraph)
                                    <p>{{ $paragraph }}</p>
                                @endforeach
                                <a href="{{ route('blog') }}">Back to all articles</a>
                            </article>
                        @elseif (isset($guide))
                            <article class="page-blog-article">
                                <p class="guide-category">{{ $guide['category'] }}</p>
                                <h1>{{ $guide['title'] }}</h1>
                                <p class="page-blog-meta">{{ $guide['author'] ?? data_get($pageCopy, 'blog.author_fallback') }} <span>{{ $guide['published_at'] ?? '' }} · {{ $guide['read_time'] }}</span></p>
                                <img class="page-blog-article-image" src="{{ asset($guide['image']) }}" alt="{{ $guide['image_alt'] }}" width="900" height="600">
                                <p>{{ $guide['description'] }}</p>
                                @foreach (preg_split('/\R\s*\R/', $guide['body']) as $paragraph)
                                    <p>{{ $paragraph }}</p>
                                @endforeach
                                <a href="{{ route('blog') }}">Back to all articles</a>
                            </article>
                        @else
                        <div class="page-blog-heading">
                            <h2>{{ data_get($pageCopy, 'blog.latest') }}</h2>
                            <p>{{ str_replace('{count}', count($homepage['guides']) + (isset($articles) ? $articles->count() : 0), data_get($pageCopy, 'blog.article_count')) }}</p>
                        </div>
                        @if (isset($articles) && $articles->isNotEmpty())
                            <section class="page-blog-grid" aria-label="Clinician-reviewed articles">
                                @foreach ($articles as $publishedArticle)
                                    <article class="guide-card page-blog-card" data-blog-card data-category="clinician-reviewed" data-search-text="{{ strtolower($publishedArticle->title.' '.$publishedArticle->summary) }}">
                                        <div class="guide-content">
                                            <p class="guide-category">{{ $publishedArticle->clinic->name }}</p>
                                            <h2><a href="{{ route('blog.guides.show', $publishedArticle->slug) }}">{{ $publishedArticle->title }}</a></h2>
                                            <p>{{ $publishedArticle->summary }}</p>
                                            <p class="page-blog-meta">Clinic editorial team <span>{{ $publishedArticle->published_at->format('d M Y') }}</span></p>
                                        </div>
                                    </article>
                                @endforeach
                            </section>
                        @endif
                        <div class="page-blog-grid">
                    @foreach ($homepage['guides'] as $article)
                        <article class="guide-card page-blog-card" data-blog-card data-category="{{ strtolower($article['category']) }}" data-search-text="{{ strtolower($article['title'].' '.$article['description']) }}">
                            <a class="guide-image" href="{{ $article['url'] }}">
                                <img src="{{ asset($article['image']) }}" alt="{{ $article['image_alt'] }}" width="800" height="500" loading="lazy">
                            </a>
                            <div class="guide-content">
                                <p class="guide-category">{{ strtoupper($article['category']) }}</p>
                                <h2><a href="{{ $article['url'] }}">{{ $article['title'] }}</a></h2>
                                <p class="page-blog-meta">{{ $article['author'] ?? data_get($pageCopy, 'blog.author_fallback') }} <span>{{ $article['published_at'] ?? '' }}</span></p>
                                <a class="card-link" href="{{ $article['url'] }}">{{ data_get($pageCopy, 'blog.read') }} <svg class="icon"><use href="#icon-arrow"/></svg></a>
                            </div>
                        </article>
                    @endforeach
                        </div>
                        <p class="page-blog-empty" data-blog-empty hidden>{{ data_get($pageCopy, 'blog.empty') }}</p>
                        @endif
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
                            <div><h2>{{ data_get($pageCopy, 'contact.address') }}</h2><p>{{ $clinic['address'] }}</p><a href="{{ $homepage['location']['map_url'] ?: 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($clinic['address']) }}" target="_blank" rel="noopener noreferrer">{{ data_get($pageCopy, 'locations.directions') }} <svg class="icon"><use href="#icon-arrow"/></svg></a></div>
                        </article>
                        @if ($phoneLink)
                            <article class="page-location-card">
                                <span class="page-value-icon"><svg class="icon"><use href="#icon-phone"/></svg></span>
                                <div><h2>{{ data_get($pageCopy, 'contact.contact') }}</h2><a href="tel:{{ $phoneLink }}">{{ data_get($pageCopy, 'contact.phone_prefix') }} {{ $clinic['phone'] }}</a>
                                    @if (!empty($page['secondary_phone']))
                                        <a href="tel:{{ preg_replace('/[^0-9+]/', '', $page['secondary_phone']) }}">{{ data_get($pageCopy, 'contact.phone_prefix') }} {{ $page['secondary_phone'] }}</a>
                                    @endif
                                    @if ($clinic['email'])<a href="mailto:{{ $clinic['email'] }}">{{ $clinic['email'] }}</a>@endif
                                    @if ($whatsappLink)<a href="{{ $whatsappLink }}" target="_blank" rel="noopener noreferrer">{{ data_get($siteCopy, 'shared.header.whatsapp') }} <svg class="icon"><use href="#icon-arrow"/></svg></a>@endif
                                </div>
                            </article>
                        @endif
                        <article class="page-location-card">
                            <span class="page-value-icon"><svg class="icon"><use href="#icon-clock"/></svg></span>
                            <div><h2>{{ data_get($pageCopy, 'contact.hours') }}</h2>@foreach ($clinic['hours_schedule'] as $schedule)<p>{{ $schedule['days'] }}: {{ $schedule['hours'] }}</p>@endforeach<a href="#contact-form">{{ data_get($pageCopy, 'contact.send_message') }} <svg class="icon"><use href="#icon-arrow"/></svg></a></div>
                        </article>
                        @if ($appointmentClinics->isNotEmpty())
                            <article class="page-location-card">
                                <span class="page-value-icon"><svg class="icon"><use href="#icon-calendar"/></svg></span>
                                <div>
                                    <h2>{{ data_get($pageCopy, 'contact.online_booking_title') }}</h2>
                                    @foreach ($appointmentClinics as $bookingClinic)
                                        <a href="{{ route('appointments.create', [$appointmentOrganizationSlug, $bookingClinic->slug]) }}">
                                            {{ $bookingClinic->name }} · {{ data_get($pageCopy, 'contact.online_booking_cta') }}
                                        </a>
                                    @endforeach
                                </div>
                            </article>
                        @endif
                    </div>
                    @if(session('lead_received'))<div class="workspace-success lead-public-success" role="status">{{ session('lead_received') }}</div>@endif
                    @if($leadClinics->isNotEmpty())
                        <form id="contact-form" class="appointment-form page-contact-form page-contact-live-form" action="{{ route('leads.store') }}" method="post" aria-label="{{ data_get($pageCopy, 'contact.form_aria') }}">
                            @csrf
                            <div class="page-contact-form-heading"><p class="eyebrow">{{ data_get($pageCopy, 'contact.form_eyebrow') }}</p><h2>{{ data_get($pageCopy, 'contact.form_title') }}</h2><p>{{ data_get($pageCopy, 'contact.form_description') }}</p></div>
                            <div class="lead-honeypot" aria-hidden="true"><label>{{ data_get($pageCopy, 'contact.honeypot_label') }}<input name="company" tabindex="-1" autocomplete="off"></label></div>
                            <div class="form-grid">
                                <label class="form-full">{{ data_get($pageCopy, 'contact.clinic') }}<select name="clinic_id" required><option value="">{{ data_get($pageCopy, 'contact.choose_clinic') }}</option>@foreach($leadClinics as $leadClinic)<option value="{{ $leadClinic->id }}" @selected((string) old('clinic_id') === (string) $leadClinic->id)>{{ $leadClinic->name }}</option>@endforeach</select>@error('clinic_id')<span class="form-error">{{ $message }}</span>@enderror</label>
                                <label class="form-full">{{ data_get($pageCopy, 'contact.full_name') }}<input name="full_name" autocomplete="name" placeholder="{{ data_get($pageCopy, 'contact.name_placeholder') }}" value="{{ old('full_name') }}" required>@error('full_name')<span class="form-error">{{ $message }}</span>@enderror</label>
                                <label class="form-full">{{ data_get($pageCopy, 'contact.email') }}<input name="email" type="email" autocomplete="email" placeholder="{{ data_get($pageCopy, 'contact.email_placeholder') }}" value="{{ old('email') }}">@error('email')<span class="form-error">{{ $message }}</span>@enderror</label>
                                <label class="form-full">{{ data_get($pageCopy, 'contact.phone') }}<input name="phone" type="tel" autocomplete="tel" placeholder="{{ data_get($pageCopy, 'contact.phone_placeholder') }}" value="{{ old('phone') }}" required>@error('phone')<span class="form-error">{{ $message }}</span>@enderror</label>
                                <label class="form-full">{{ data_get($pageCopy, 'contact.message') }}<textarea name="message" rows="4" placeholder="{{ data_get($pageCopy, 'contact.message_placeholder') }}" required>{{ old('message') }}</textarea>@error('message')<span class="form-error">{{ $message }}</span>@enderror</label>
                                <label class="lead-contact-consent form-full"><input type="checkbox" name="contact_consent" value="yes" @checked(old('contact_consent')) required><span>{{ data_get($pageCopy, 'contact.consent') }}</span></label>
                                @error('contact_consent')<p class="form-error form-full">{{ $message }}</p>@enderror
                            </div>
                            <button class="button form-submit" type="submit">{{ data_get($pageCopy, 'contact.submit') }} <svg class="icon"><use href="#icon-arrow-up-right"/></svg></button>
                        </form>
                    @else
                        <div id="contact-form" class="appointment-form page-contact-form page-contact-live-form"><div class="page-contact-form-heading"><p class="eyebrow">{{ data_get($pageCopy, 'contact.form_eyebrow') }}</p><h2>{{ data_get($pageCopy, 'contact.form_title') }}</h2><p>{{ data_get($pageCopy, 'contact.offline_description') }}</p></div>@if($whatsappLink)<a class="button form-submit" href="{{ $whatsappLink }}" target="_blank" rel="noopener noreferrer">{{ data_get($pageCopy, 'contact.whatsapp') }}</a>@endif</div>
                    @endif
                </div>
                <iframe class="location-map page-contact-map" src="{{ $homepage['location']['map_embed_url'] }}" title="{{ data_get($pageCopy, 'contact.map_title') }}" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>
            </div>
        </section>
        <section class="page-cta-band page-contact-cta">
            <div class="container page-cta-inner">
                <div><p class="eyebrow eyebrow-light">{{ data_get($pageCopy, 'contact.cta_eyebrow') }}</p><h2>{{ data_get($pageCopy, 'contact.cta_title') }}</h2><p>{{ $appointmentAvailable ? data_get($pageCopy, 'contact.cta_description') : data_get($pageCopy, 'contact.offline_description') }}</p></div>
                <div class="page-contact-cta-actions">
                    @if ($appointmentAvailable)
                        <a class="button button-light" href="{{ $appointmentUrl }}">{{ data_get($pageCopy, 'contact.book') }} <svg class="icon"><use href="#icon-arrow-up-right"/></svg></a>
                    @endif
                    @if ($phoneLink)<a class="button button-ghost" href="tel:{{ $phoneLink }}">{{ $clinic['phone'] }}</a>@endif
                    @if ($whatsappLink)<a class="button button-ghost" href="{{ $whatsappLink }}" target="_blank" rel="noopener noreferrer">{{ data_get($pageCopy, 'contact.whatsapp_button') }}</a>@endif
                </div>
            </div>
        </section>
    @endif
@endsection
