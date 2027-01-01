<?php

namespace App\Http\Controllers;

use App\Models\CmsReview;
use App\Models\Organization;
use App\Services\CmsResolver;
use App\Services\PublishedSeo;
use App\Services\WebsiteGuideResolver;
use Illuminate\Contracts\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        $siteOrganization = Organization::forWebsite(request()->getHost());
        $resolved = app(CmsResolver::class)->resolve($siteOrganization);
        $appointmentClinics = $siteOrganization?->clinics()->where('status', 'active')->orderBy('name')->get() ?? collect();
        $appointmentUrl = $appointmentClinics->count() === 1
            ? route('appointments.create', [$siteOrganization->slug, $appointmentClinics->first()->slug])
            : route('contact').'#appointment';
        $homepage = CmsResolver::merge(config('homepage', []), $resolved['site_data']['homepage'] ?? []);
        $homepage['guides'] = app(WebsiteGuideResolver::class)->resolve($homepage['guides'] ?? []);
        $pages = CmsResolver::merge(config('pages', []), $resolved['site_data']['pages'] ?? []);
        $clinic = CmsResolver::merge(config('clinic', []), $resolved['site_data']['clinic'] ?? []);
        $navigation = CmsResolver::merge(config('site.navigation', []), $resolved['site_data']['navigation'] ?? []);
        $siteCopy = CmsResolver::merge(config('sitecopy', []), $resolved['site_data']['copy'] ?? []);
        $cmsEmpty = (bool) $siteOrganization && ! isset($resolved['site_data']['homepage']);
        $reviews = $siteOrganization
            ? CmsReview::where('organization_id', $siteOrganization->id)
                ->where('moderation_status', 'approved')
                ->where('publication_status', 'published')
                ->orderBy('sort_order')
                ->latest('reviewed_on')
                ->limit(12)
                ->get()
            : collect();

        if (isset($resolved['content']['home.hero_title'])
            && $resolved['content']['home.hero_title'] !== data_get(config('homepage', []), 'hero.title')) {
            $homepage['hero']['display_title_first'] = $resolved['content']['home.hero_title'];
        }
        if (isset($resolved['content']['home.hero_description'])) {
            $homepage['hero']['description'] = $resolved['content']['home.hero_description'];
        }
        if ($seo = app(PublishedSeo::class)->forPage($siteOrganization, 'home')) {
            $homepage['seo']['title'] = $seo->meta_title;
            $homepage['seo']['description'] = $seo->meta_description;
            $homepage['hero']['display_title_first'] = $seo->public_heading;
            $homepage['hero']['display_title_second'] = '';
            $homepage['hero']['description'] = $seo->public_intro;
        }
        foreach ($navigation['primary'] ?? [] as &$item) {
            $legacyLabel = $resolved['content']['menu.'.$item['key'].'.label'] ?? $resolved['content']['menu.'.$item['key']] ?? null;
            if ($legacyLabel !== null) {
                $item['label'] = $legacyLabel;
            }
        }
        unset($item);
        if (isset($resolved['content']['footer.copyright'])) {
            $navigation['footer']['copyright'] = $resolved['content']['footer.copyright'];
        }

        return view('home', [
            'clinic' => $clinic,
            'homepage' => $homepage,
            'pages' => $pages,
            'navigation' => $navigation,
            'siteCopy' => $siteCopy,
            'branding' => $resolved['branding'],
            'appointmentUrl' => $appointmentUrl,
            'appointmentAvailable' => $appointmentClinics->isNotEmpty(),
            'theme' => $resolved['theme'],
            'cmsVisibility' => $resolved['visibility'] ?? [],
            'reviews' => $reviews,
            'acceptsVisitorReviews' => (bool) $siteOrganization,
            'cmsEmpty' => $cmsEmpty,
        ]);
    }
}
