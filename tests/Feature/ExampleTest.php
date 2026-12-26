<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * A basic test example.
     */
    public function test_homepage_renders_configured_content_and_seo_metadata(): void
    {
        $response = $this->get('/');

        $response->assertOk()
            ->assertSee('<title>'.e(config('homepage.seo.title')).'</title>', false)
            ->assertSee('name="description"', false)
            ->assertSee('schema.org', false)
            ->assertSee(config('homepage.services.0.title'))
            ->assertDontSee('favicon-32.png')
            ->assertSee('Hear from our real patients')
            ->assertSee('patient-story-carousel')
            ->assertSee('Smile transformations')
            ->assertSee('comparison-range')
            ->assertSee('Meet our expert dentists')
            ->assertSee('Dr. Anupam Gupta')
            ->assertSee('Dental care tips and guides')
            ->assertSee('Our location')
            ->assertSee('Shop No. 20, Anora Kala')
            ->assertSee('Map showing the clinic location')
            ->assertSee('instagram-image-grid')
            ->assertSee('data-whatsapp-url="https://wa.me/7022076011"', false);
    }

    public function test_homepage_renders_without_a_database_connection(): void
    {
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => database_path('missing-cpanel-test/database.sqlite'),
            'session.driver' => 'file',
            'cache.default' => 'file',
            'queue.default' => 'sync',
        ]);

        $this->get('/')->assertOk();
    }
}
