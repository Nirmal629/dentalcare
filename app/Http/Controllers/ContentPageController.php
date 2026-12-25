<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use App\Models\Organization;
use App\Models\ClinicContent;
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
                $leadClinics = Organization::forWebsite($request->getHost())?->clinics()->where("status", "active")->orderBy("name")->get() ?? collect();
            }
        } catch (Throwable) {
            $leadClinics = collect();
        }

        return $this->render('contact', config('pages.contact'), ['leadClinics' => $leadClinics]);
    }

    private function render(string $type, mixed $content, array $extra = []): View
    {
        abort_unless(is_array($content), 404);
        try {
            $organization = Organization::forWebsite(request()->getHost());
            if ($organization && Schema::hasTable('clinic_content')) {
                $blocks = ClinicContent::where('organization_id',$organization->id)->where('status','published')->whereIn('content_key',[$type.'.hero_title',$type.'.hero_description',$type.'.title',$type.'.description'])->get()->keyBy('content_key');
                foreach (['hero_title','hero_description','title','description'] as $field) { $block=$blocks->get($type.'.'.$field); if ($block && filled(data_get($block->content,'title'))) $content[$field]=data_get($block->content,'title'); if ($block && filled(data_get($block->content,'body'))) $content[$field]=data_get($block->content,'body'); }
            }
        } catch (Throwable) { }

        return view('pages.show', array_merge([
            'clinic' => config('clinic'),
            'homepage' => config('homepage'),
            'page' => $content,
            'pageType' => $type,
            'services' => config('pages.services', []),
        ], $extra));
    }
}

