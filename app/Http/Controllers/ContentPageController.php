<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use App\Models\Organization;
use Throwable;

class ContentPageController extends Controller
{
    public function about(): View
    {
        return $this->render('about', config('pages.about'));
    }

    public function services(): View
    {
        return $this->render('services', config('pages.services_page'));
    }

    public function service(string $slug): View
    {
        $service = config('pages.services.'.$slug);

        abort_unless(is_array($service), 404);

        return $this->render('service', $service);
    }

    public function gallery(): View
    {
        return $this->render('gallery', config('pages.gallery'));
    }

    public function locations(): View
    {
        return $this->render('locations', config('pages.locations_page'));
    }

    public function location(string $slug): View
    {
        $location = config('pages.locations.'.$slug);

        abort_unless(is_array($location), 404);

        return $this->render('location', $location);
    }

    public function blog(): View
    {
        return $this->render('blog', config('pages.blog_page'));
    }

    public function contact(Request $request): View
    {
        $leadClinics = collect();
        try {
            if (Schema::hasTable('organizations') && Schema::hasTable('clinics')) {
                $organizations = Organization::where('status', 'active')->with(['clinics' => fn ($query) => $query->where('status', 'active')->orderBy('name')])->get();
                $tenant = $organizations->first(fn (Organization $organization) => in_array($request->getHost(), data_get($organization->settings, 'website_domains', []), true));
                if (! $tenant && $organizations->count() === 1) $tenant = $organizations->first();
                $leadClinics = $tenant?->clinics ?? collect();
            }
        } catch (Throwable) {
            $leadClinics = collect();
        }

        return $this->render('contact', config('pages.contact'), ['leadClinics' => $leadClinics]);
    }

    private function render(string $type, mixed $content, array $extra = []): View
    {
        abort_unless(is_array($content), 404);

        return view('pages.show', array_merge([
            'clinic' => config('clinic'),
            'homepage' => config('homepage'),
            'page' => $content,
            'pageType' => $type,
            'services' => config('pages.services', []),
        ], $extra));
    }
}
