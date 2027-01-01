<?php

namespace App\Http\Controllers;

use App\Models\EditorialArticle;
use App\Models\Organization;
use App\Models\SocialPost;
use App\Services\CmsResolver;
use App\Services\PublishedSeo;
use App\Services\WebsiteGuideResolver;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Throwable;

class ContentPageController extends Controller
{
    public function about(): View
    {
        return $this->render('about', $this->websitePages()['about'] ?? []);
    }

    public function services(): View
    {
        return $this->render('services', $this->websitePages()['services_page'] ?? []);
    }

    public function service(string $slug): View
    {
        $service = data_get($this->websitePages(), 'services.'.$slug);

        abort_unless(is_array($service), 404);

        return $this->render('service', $service);
    }

    public function gallery(): View
    {
        return $this->render('gallery', $this->websitePages()['gallery'] ?? []);
    }

    public function locations(): View
    {
        return $this->render('locations', $this->websitePages()['locations_page'] ?? []);
    }

    public function location(string $slug): View
    {
        $location = data_get($this->websitePages(), 'locations.'.$slug);

        abort_unless(is_array($location), 404);

        return $this->render('location', $location);
    }

    public function blog(): View
    {
        $organization = Organization::forWebsite(request()->getHost());
        $articles = $organization
            ? EditorialArticle::query()->where('organization_id', $organization->id)->where('status', 'published')
                ->with('clinic')->latest('published_at')->get()
            : collect();
        $reels = $organization && Schema::hasTable('social_posts') && Schema::hasTable('social_publication_targets')
            ? SocialPost::query()
                ->where('organization_id', $organization->id)
                ->whereHas('websiteTarget')
                ->with(['clinic', 'websiteTarget'])
                ->latest('published_at')
                ->get()
            : collect();

        return $this->render('blog', $this->websitePages()['blog_page'] ?? [], compact('articles', 'reels'));
    }

    public function guide(string $slug): View
    {
        $organization = Organization::forWebsite(request()->getHost());
        $editorialArticle = $organization
            ? EditorialArticle::query()->where('organization_id', $organization->id)->where('slug', $slug)
                ->where('status', 'published')->with('clinic')->first()
            : null;
        if ($editorialArticle) {
            return $this->render('blog', $this->websitePages()['blog_page'] ?? [], [
                'editorialArticle' => $editorialArticle,
                'reels' => collect(),
            ]);
        }

        $guide = collect($this->resolvedGuides($organization))->firstWhere('slug', $slug);
        abort_unless(is_array($guide), 404);

        return $this->render('blog', $this->websitePages()['blog_page'] ?? [], [
            'guide' => $guide,
            'reels' => collect(),
        ]);
    }

    public function reel(string $slug): View
    {
        $organization = Organization::forWebsite(request()->getHost());
        abort_unless($organization, 404);

        abort_unless(Schema::hasTable('social_posts') && Schema::hasTable('social_publication_targets'), 404);
        $reel = SocialPost::query()
            ->where('organization_id', $organization->id)
            ->where('slug', $slug)
            ->whereHas('websiteTarget')
            ->with(['clinic', 'websiteTarget'])
            ->firstOrFail();

        return $this->render('blog', $this->websitePages()['blog_page'] ?? [], [
            'reel' => $reel,
            'reelVideoUrl' => Storage::disk('public')->url($reel->websiteTarget->published_path),
            'reels' => collect(),
        ]);
    }

    public function contact(Request $request): View
    {
        $leadClinics = collect();
        try {
            if (Schema::hasTable('organizations') && Schema::hasTable('clinics')) {
                $leadClinics = Organization::forWebsite($request->getHost())?->clinics()->where('status', 'active')->orderBy('name')->get() ?? collect();
            }
        } catch (Throwable) {
            $leadClinics = collect();
        }

        return $this->render('contact', $this->websitePages()['contact'] ?? [], [
            'leadClinics' => $leadClinics,
            'appointmentClinics' => $leadClinics,
        ]);
    }

    private function websitePages(): array
    {
        $resolved = app(CmsResolver::class)->resolve(Organization::forWebsite(request()->getHost()));

        return CmsResolver::merge(config('pages', []), $resolved['site_data']['pages'] ?? []);
    }

    private function render(string $type, mixed $content, array $extra = []): View
    {
        abort_unless(is_array($content), 404);
        $siteOrganization = Organization::forWebsite(request()->getHost());
        $resolved = app(CmsResolver::class)->resolve($siteOrganization);
        $appointmentClinics = $extra['appointmentClinics']
            ?? ($siteOrganization?->clinics()->where('status', 'active')->orderBy('name')->get() ?? collect());
        $appointmentUrl = $appointmentClinics->count() === 1
            ? route('appointments.create', [$siteOrganization->slug, $appointmentClinics->first()->slug])
            : route('contact').'#appointment';
        $pages = CmsResolver::merge(config('pages', []), $resolved['site_data']['pages'] ?? []);
        $homepage = CmsResolver::merge(config('homepage', []), $resolved['site_data']['homepage'] ?? []);
        $homepage['guides'] = $this->resolvedGuides($siteOrganization, $homepage['guides'] ?? []);
        $clinic = CmsResolver::merge(config('clinic', []), $resolved['site_data']['clinic'] ?? []);
        $navigation = CmsResolver::merge(config('site.navigation', []), $resolved['site_data']['navigation'] ?? []);
        $siteCopy = CmsResolver::merge(config('sitecopy', []), $resolved['site_data']['copy'] ?? []);

        $contentPath = match ($type) {
            'service' => 'services.'.request()->route('slug'),
            'location' => 'locations.'.request()->route('slug'),
            'services' => 'services_page',
            'locations' => 'locations_page',
            'blog' => 'blog_page',
            default => $type,
        };
        $content = CmsResolver::merge($content, data_get($pages, $contentPath, []));
        if (isset($extra['editorialArticle'])) {
            $content['seo']['title'] = $extra['editorialArticle']->title;
            $content['seo']['description'] = $extra['editorialArticle']->summary;
        }

        foreach (['hero_title', 'hero_description', 'title', 'description', 'hero_image', 'hero_image_alt'] as $field) {
            if (isset($resolved['content'][$type.'.'.$field])) {
                $content[$field] = $resolved['content'][$type.'.'.$field];
            }
        }
        if ($type === 'service') {
            $slug = request()->route('slug');
            foreach (['title' => 'title', 'description' => 'hero_description'] as $legacyField => $pageField) {
                if (isset($resolved['content']['services.'.$slug.'.'.$legacyField])) {
                    $content[$pageField] = $resolved['content']['services.'.$slug.'.'.$legacyField];
                }
            }
        }
        foreach (['title', 'description'] as $field) {
            if (isset($resolved['content'][$type.'.seo.'.$field])) {
                $content['seo'][$field] = $resolved['content'][$type.'.seo.'.$field];
            }
        }
        if (! isset($extra['editorialArticle']) && ! isset($extra['guide']) && ! isset($extra['reel'])
            && ($seo = app(PublishedSeo::class)->forPage($siteOrganization, $type))) {
            $content['seo']['title'] = $seo->meta_title;
            $content['seo']['description'] = $seo->meta_description;
            $content['hero_title'] = $seo->public_heading;
            $content['hero_description'] = $seo->public_intro;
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

        return view('pages.show', array_merge([
            'clinic' => $clinic,
            'homepage' => $homepage,
            'page' => $content,
            'pageType' => $type,
            'pages' => $pages,
            'navigation' => $navigation,
            'siteCopy' => $siteCopy,
            'services' => $pages['services'] ?? [],
            'branding' => $resolved['branding'] ?? [],
            'appointmentUrl' => $appointmentUrl,
            'appointmentAvailable' => $appointmentClinics->isNotEmpty(),
            'appointmentClinics' => $appointmentClinics,
            'appointmentOrganizationSlug' => $siteOrganization?->slug,
            'theme' => $resolved['theme'] ?? [],
            'cmsVisibility' => $resolved['visibility'] ?? [],
        ], $extra));
    }

    private function resolvedGuides(?Organization $organization, ?array $guides = null): array
    {
        if ($guides === null) {
            $resolved = app(CmsResolver::class)->resolve($organization);
            $homepage = CmsResolver::merge(config('homepage', []), $resolved['site_data']['homepage'] ?? []);
            $guides = $homepage['guides'] ?? [];
        }

        return app(WebsiteGuideResolver::class)->resolve($guides);
    }
}
