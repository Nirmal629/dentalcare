<?php

namespace Tests\Feature;

use Tests\TestCase;

class ContentPageTest extends TestCase
{
    public function test_technical_seo_endpoints_are_available(): void
    {
        $this->get('/robots.txt')->assertOk()->assertHeader('Content-Type', 'text/plain; charset=UTF-8')->assertSee('Sitemap:');
        $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8')->assertSee('<urlset', false)->assertSee(route('home'), false);
    }
    public function test_menu_pages_and_service_pages_render(): void
    {
        foreach ([
            '/about/',
            '/services/',
            '/gallery/',
            '/locations/',
            '/location/chinhat/',
            '/blog/',
            '/contact/',
        ] as $path) {
            $this->get($path)->assertOk();
        }

        foreach (array_keys(config('pages.services')) as $slug) {
            $page = config('pages.services.'.$slug);

            $this->assertFileExists(public_path($page['hero_image']));
            $this->get('/service/'.$slug.'/')
                ->assertOk()
                ->assertSee($page['hero_title'] ?? $page['title'])
                ->assertSee($page['hero_image']);
        }

        foreach (config('pages.gallery.images') as $image) {
            $this->assertFileExists(public_path($image['image']));
        }
    }

    public function test_unknown_service_and_location_pages_return_not_found(): void
    {
        $this->get('/service/not-a-service/')->assertNotFound();
        $this->get('/location/not-a-location/')->assertNotFound();
    }

    public function test_home_service_cards_and_booking_ctas_link_to_their_destinations(): void
    {
        $home = $this->get('/')
            ->assertOk()
            ->assertSee('Explore all services')
            ->assertSee('MEET YOUR SPECIALIST')
            ->assertSee('Contact the clinic')
            ->assertSee(route('patient.login'), false);

        foreach (config('homepage.services') as $service) {
            $home->assertSee(route('service.show', ['slug' => $service['slug']]), false);
        }

        $this->get('/contact/')
            ->assertOk()
            ->assertSee('id="appointment"', false);
    }

    public function test_gallery_blog_and_contact_match_their_page_features(): void
    {
        $this->get('/gallery/')
            ->assertOk()
            ->assertSee('Inside Endocare Dental')
            ->assertSee('data-gallery-filter="teeth whitening"', false);

        $this->get('/blog/')
            ->assertOk()
            ->assertSee('Latest articles')
            ->assertSee('data-blog-search', false);

        $this->get('/contact/')
            ->assertOk()
            ->assertSee('Get in touch with us.')
            ->assertSee('id="contact-form"', false);
    }
    public function test_homepage_and_blog_guides_use_local_article_routes(): void
    {
        $home = $this->get('/')->assertOk();
        $blog = $this->get('/blog/')->assertOk();

        foreach (config('homepage.guides') as $guide) {
            $url = route('blog.guides.show', ['slug' => $guide['slug']]);
            $home->assertSee($url, false);
            $blog->assertSee($url, false);

            $this->get('/blog/'.$guide['slug'].'/')
                ->assertOk()
                ->assertSee($guide['title'])
                ->assertDontSee('endocaredental.in');
        }
    }

}
