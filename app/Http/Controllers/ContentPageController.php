<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;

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

    public function contact(): View
    {
        return $this->render('contact', config('pages.contact'));
    }

    private function render(string $type, mixed $content): View
    {
        abort_unless(is_array($content), 404);

        return view('pages.show', [
            'clinic' => config('clinic'),
            'homepage' => config('homepage'),
            'page' => $content,
            'pageType' => $type,
            'services' => config('pages.services', []),
        ]);
    }
}
