<?php

namespace Tests\Feature;

use App\Models\ClinicContent;
use App\Models\Organization;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CmsContentTest extends TestCase
{
    use RefreshDatabase;

    public function test_cms_editor_cannot_change_organization_branding(): void
    {
        $organization = Organization::create(['name' => 'Logo tenant', 'slug' => 'logo-tenant']);
        $user = $this->editor($organization);
        $this->actingAs($user)->post(route('organization.content.save', $organization->slug), ['branding' => ['logo' => '']])->assertForbidden();
        $this->post(route('organization.content.save', $organization->slug), ['content_key' => 'site.logo', 'body' => '', 'status' => 'published'])->assertForbidden();
    }

    private function editor(Organization $organization, bool $superAdmin = false): User
    {
        $permission = Permission::firstOrCreate(
            ['key' => 'clinics.manage'],
            ['description' => 'Manage clinics'],
        );
        $role = Role::create([
            'organization_id' => $organization->id,
            'name' => 'CMS editor',
            'key' => $superAdmin ? 'super-admin' : 'cms-editor',
        ]);
        $role->permissions()->attach($permission);
        $user = User::factory()->create();
        $organization->users()->attach($user, ['role_id' => $role->id, 'is_active' => true]);

        return $user;
    }

    public function test_authorized_editor_saves_content_and_revision(): void
    {
        $organization = Organization::create(['name' => 'CMS org', 'slug' => 'cms-org']);
        $user = $this->editor($organization);

        $this->actingAs($user)->post(route('organization.content.save', $organization->slug), [
            'content_key' => 'home.hero_title',
            'title' => 'Welcome',
            'body' => '',
            'status' => 'published',
        ])->assertRedirect();

        $this->assertDatabaseHas('clinic_content', [
            'organization_id' => $organization->id,
            'content_key' => 'home.hero_title',
        ]);
        $this->assertDatabaseHas('clinic_content_revisions', [
            'status' => 'published',
            'created_by' => $user->id,
        ]);
    }

    public function test_cms_save_returns_to_the_selected_section_without_using_a_stale_referer(): void
    {
        $organization = Organization::create(['name' => 'CMS org', 'slug' => 'cms-org']);
        $user = $this->editor($organization);

        $this->actingAs($user)->from('/this-page-does-not-exist')->post(
            route('organization.content.save', $organization->slug),
            [
                'content_key' => 'home.hero_title',
                'title' => 'Welcome',
                'body' => '',
                'status' => 'published',
                'cms_section' => 'home',
            ],
        )->assertRedirect(route('organization.content.index', $organization->slug).'?section=home')
            ->assertSessionHas('status', 'Website changes saved and published.');
    }

    public function test_editor_cannot_write_another_organization(): void
    {
        $organization = Organization::create(['name' => 'CMS org', 'slug' => 'cms-org']);
        $other = Organization::create(['name' => 'Other', 'slug' => 'other']);
        $user = $this->editor($organization);

        $this->actingAs($user)->post(route('organization.content.save', $other->slug), [
            'content_key' => 'home.hero_title',
            'title' => 'Nope',
            'status' => 'published',
        ])->assertNotFound();
    }

    public function test_media_upload_works_without_gd_and_is_scoped(): void
    {
        Storage::fake('public');
        $organization = Organization::create(['name' => 'CMS org', 'slug' => 'cms-org']);
        $other = Organization::create(['name' => 'Other', 'slug' => 'other']);
        $user = $this->editor($organization);
        $file = UploadedFile::fake()->create('hero.png', 100, 'image/png');

        $this->actingAs($user)->post(route('organization.content.media.upload', $organization->slug), [
            'media' => $file,
            'alt_text' => 'Clinic hero',
        ])->assertRedirect();

        $this->assertDatabaseHas('cms_media', [
            'organization_id' => $organization->id,
            'alt_text' => 'Clinic hero',
        ]);
        $this->actingAs($user)->post(route('organization.content.media.upload', $other->slug), [
            'media' => $file,
            'alt_text' => 'Nope',
        ])->assertNotFound();
    }

    public function test_editor_saves_typed_website_data_and_rejects_unsafe_urls(): void
    {
        $organization = Organization::create(['name' => 'CMS org', 'slug' => 'cms-org']);
        $user = $this->editor($organization);
        $homepage = config('homepage');
        $homepage['seo']['title'] = 'Database-managed title';

        $this->actingAs($user)->post(route('organization.content.save', $organization->slug), [
            'content_key' => 'site.homepage',
            'body' => json_encode($homepage, JSON_THROW_ON_ERROR),
            'status' => 'published',
        ])->assertRedirect();

        $record = ClinicContent::where('organization_id', $organization->id)
            ->where('content_key', 'site.homepage')->firstOrFail();
        $this->assertSame('Database-managed title', $record->content['value']['seo']['title']);

        $homepage['reviews_url'] = 'javascript:alert(1)';
        $this->actingAs($user)->post(route('organization.content.save', $organization->slug), [
            'content_key' => 'site.homepage',
            'body' => json_encode($homepage, JSON_THROW_ON_ERROR),
            'status' => 'published',
        ])->assertSessionHasErrors('body');
    }

    public function test_editor_can_save_page_catalog_and_navigation_datasets(): void
    {
        $organization = Organization::create(['name' => 'CMS org', 'slug' => 'cms-org']);
        $user = $this->editor($organization);

        foreach ([
            'site.pages' => config('pages'),
            'site.navigation' => config('site.navigation'),
            'site.copy' => config('sitecopy'),
        ] as $key => $dataset) {
            $this->actingAs($user)->post(route('organization.content.save', $organization->slug), [
                'content_key' => $key,
                'body' => json_encode($dataset, JSON_THROW_ON_ERROR),
                'status' => 'published',
            ])->assertRedirect();
        }

        $this->assertDatabaseHas('clinic_content', [
            'organization_id' => $organization->id,
            'content_key' => 'site.pages',
            'status' => 'published',
        ]);
        $this->assertDatabaseHas('clinic_content', [
            'organization_id' => $organization->id,
            'content_key' => 'site.navigation',
            'status' => 'published',
        ]);
    }

    public function test_cms_dashboard_exposes_human_readable_forms_and_media_pickers(): void
    {
        $organization = Organization::create(['name' => 'CMS org', 'slug' => 'cms-org']);
        $user = $this->editor($organization);

        $this->actingAs($user)->get(route('organization.content.index', $organization->slug))
            ->assertOk()
            ->assertSee('Homepage')
            ->assertSee('Website text')
            ->assertSee('site.homepage')
            ->assertSee('site.pages')
            ->assertSee('site.navigation')
            ->assertSee('site.copy')
            ->assertSee('role="tablist"', false)
            ->assertSee('role="tabpanel"', false)
            ->assertSee('data-cms-repeater', false)
            ->assertSee('data-media-select', false)
            ->assertSee('Save and publish homepage')
            ->assertDontSee('dataset (JSON)');
    }

    public function test_editor_saves_form_dataset_values_with_repeatable_rows(): void
    {
        $organization = Organization::create(['name' => 'CMS org', 'slug' => 'cms-org']);
        $user = $this->editor($organization);
        $homepage = config('homepage');
        $homepage['hero']['display_title_first'] = 'Form-managed title';
        unset($homepage['services'][0]);
        $homepage['services'][1]['title'] = 'Updated service';
        $homepage['services'][5]['title'] = 'Last service';

        $this->actingAs($user)->post(route('organization.content.save', $organization->slug), [
            'content_key' => 'site.homepage',
            'dataset_value' => $homepage,
            'status' => 'published',
        ])->assertRedirect();

        $saved = ClinicContent::where('organization_id', $organization->id)
            ->where('content_key', 'site.homepage')->firstOrFail();
        $this->assertSame('Form-managed title', $saved->content['value']['hero']['display_title_first']);
        $this->assertSame('Last service', $saved->content['value']['services'][4]['title']);
        $this->assertSame(1, $saved->revisions()->count());
    }

    public function test_branding_form_saves_media_and_theme_together_and_rejects_another_tenant_asset(): void
    {
        $organization = Organization::create(['name' => 'CMS org', 'slug' => 'cms-org']);
        $other = Organization::create(['name' => 'Other CMS org', 'slug' => 'other-cms-org']);
        $user = $this->editor($organization, true);
        $otherUser = User::factory()->create();
        $other->users()->attach($otherUser, ['role_id' => Role::create([
            'organization_id' => $other->id,
            'name' => 'Other editor',
            'key' => 'other-editor',
        ])->id, 'is_active' => true]);
        $path = 'cms/'.$organization->id.'/brand.png';
        $foreignPath = 'cms/'.$other->id.'/brand.png';
        foreach ([[$organization, $user, $path], [$other, $otherUser, $foreignPath]] as [$owner, $uploader, $assetPath]) {
            DB::table('cms_media')->insert([
                'organization_id' => $owner->id,
                'clinic_id' => null,
                'storage_path' => $assetPath,
                'mime_type' => 'image/png',
                'size_bytes' => 100,
                'alt_text' => 'Brand image',
                'caption' => 'Brand',
                'uploaded_by' => $uploader->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $this->actingAs($user)->post(route('organization.content.save', $organization->slug), [
            'branding' => ['logo' => 'storage/'.$path, 'favicon' => '', 'icon_192' => '', 'apple_touch_icon' => '', 'shortcut_icon' => ''],
            'theme' => ['primary_color' => '#123456', 'accent_color' => '#abcdef'],
        ])->assertRedirect();

        $this->assertDatabaseHas('clinic_content', [
            'organization_id' => $organization->id,
            'content_key' => 'site.logo',
            'content' => json_encode(['title' => '', 'body' => 'storage/'.$path]),
        ]);
        $this->assertDatabaseHas('clinic_content', [
            'organization_id' => $organization->id,
            'content_key' => 'theme.primary_color',
        ]);
        $this->get(route('organization.dashboard', $organization->slug))->assertOk()->assertSee(asset('storage/'.$path), false);
        $this->actingAs($user)->post(route('organization.content.save', $organization->slug), [
            'branding' => ['logo' => 'storage/'.$foreignPath],
        ])->assertSessionHasErrors('branding.logo');
        $this->actingAs($user)->post(route('organization.content.save', $organization->slug), [
            'content_key' => 'site.logo',
            'body' => 'storage/'.$foreignPath,
            'status' => 'published',
        ])->assertSessionHasErrors('body');
        $this->actingAs($user)->post(route('organization.content.save', $organization->slug), [
            'content_key' => 'theme.primary_color',
            'body' => 'red; background-image:url(javascript:alert(1))',
            'status' => 'published',
        ])->assertSessionHasErrors('body');
    }

    public function test_backfill_imports_legacy_website_images_into_organization_media(): void
    {
        Storage::fake('public');
        $organization = Organization::create(['name' => 'CMS org', 'slug' => 'cms-org']);
        $user = $this->editor($organization);

        $this->assertSame(0, Artisan::call('cms:backfill-static', ['organization' => $organization->slug]));

        $image = DB::table('cms_media')
            ->where('organization_id', $organization->id)
            ->where('storage_path', 'like', 'cms/'.$organization->id.'/website/%clinic-hero.webp')
            ->first();
        $this->assertNotNull($image);
        $this->assertSame($user->id, $image->uploaded_by);

        $homepage = ClinicContent::where('organization_id', $organization->id)
            ->where('content_key', 'site.homepage')->firstOrFail()->content['value'];
        $this->assertSame('storage/'.$image->storage_path, $homepage['hero']['image']);

        $logo = ClinicContent::where('organization_id', $organization->id)
            ->where('content_key', 'site.logo')->firstOrFail()->content['body'];
        $this->assertStringStartsWith('storage/cms/'.$organization->id.'/website/', $logo);
        $this->assertDatabaseHas('cms_media', [
            'organization_id' => $organization->id,
            'storage_path' => substr($logo, strlen('storage/')),
        ]);
    }

    public function test_media_used_by_website_content_cannot_be_deleted(): void
    {
        Storage::fake('public');
        $organization = Organization::create(['name' => 'CMS org', 'slug' => 'cms-org']);
        $user = $this->editor($organization);
        $path = 'cms/'.$organization->id.'/brand.png';
        Storage::disk('public')->put($path, 'image');
        $mediaId = DB::table('cms_media')->insertGetId([
            'organization_id' => $organization->id,
            'clinic_id' => null,
            'storage_path' => $path,
            'mime_type' => 'image/png',
            'size_bytes' => 5,
            'alt_text' => 'Logo',
            'uploaded_by' => $user->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        ClinicContent::create([
            'organization_id' => $organization->id,
            'content_key' => 'site.logo',
            'content' => ['body' => 'storage/'.$path],
            'status' => 'published',
        ]);

        $response = $this->actingAs($user)->delete(route('organization.content.media.delete', [$organization->slug, $mediaId]));
        $this->assertSame(409, $response->status(), $response->getContent());
        Storage::disk('public')->assertExists($path);
    }

    public function test_public_website_does_not_fall_back_to_bundled_logo_or_favicon(): void
    {
        Organization::create([
            'name' => 'CMS org',
            'slug' => 'cms-org',
            'status' => 'active',
            'settings' => ['website_domains' => ['cms.test']],
        ]);

        $this->get('http://cms.test/')->assertOk()
            ->assertDontSee('images/endocare-logo.svg')
            ->assertDontSee('favicon-32.png');
    }

    public function test_static_backfill_stores_full_datasets_without_overwriting_edits(): void
    {
        $organization = Organization::create(['name' => 'CMS org', 'slug' => 'cms-org']);
        ClinicContent::create([
            'organization_id' => $organization->id,
            'content_key' => 'site.homepage',
            'content' => ['value' => ['seo' => ['title' => 'Already edited']]],
            'status' => 'published',
        ]);
        ClinicContent::create([
            'organization_id' => $organization->id,
            'content_key' => 'site.copy',
            'content' => ['value' => ['home' => ['hero' => ['book' => 'Existing copy edit']]]],
            'status' => 'published',
        ]);

        $this->assertSame(0, Artisan::call('cms:backfill-static', ['organization' => $organization->slug]));

        $this->assertSame(
            'Already edited',
            ClinicContent::where('organization_id', $organization->id)
                ->where('content_key', 'site.homepage')->firstOrFail()->content['value']['seo']['title'],
        );
        $this->assertDatabaseHas('clinic_content', [
            'organization_id' => $organization->id,
            'content_key' => 'site.navigation',
            'status' => 'published',
        ]);
        $this->assertDatabaseHas('clinic_content', [
            'organization_id' => $organization->id,
            'content_key' => 'site.copy',
            'status' => 'published',
        ]);
        $copy = ClinicContent::where('organization_id', $organization->id)
            ->where('content_key', 'site.copy')->firstOrFail()->content['value'];
        $this->assertSame('Existing copy edit', $copy['home']['hero']['book']);
        $this->assertSame('Get in touch with us.', $copy['pages']['contact']['form_title']);
        $this->assertDatabaseHas('clinic_content', [
            'organization_id' => $organization->id,
            'content_key' => 'site.logo',
        ]);
    }

    public function test_public_homepage_renders_database_content_logo_and_menu(): void
    {
        $organization = Organization::create([
            'name' => 'CMS org',
            'slug' => 'cms-org',
            'status' => 'active',
            'settings' => ['website_domains' => ['cms.test']],
        ]);
        $organization->clinics()->create([
            'name' => 'CMS clinic',
            'slug' => 'cms-clinic',
            'status' => 'active',
        ]);
        $this->assertSame(0, Artisan::call('cms:backfill-static', ['organization' => $organization->slug]));

        $homepage = config('homepage');
        $homepage['hero']['display_title_first'] = 'From the database';
        ClinicContent::where('organization_id', $organization->id)
            ->where('content_key', 'site.homepage')
            ->update(['content' => json_encode(['value' => $homepage])]);

        $navigation = config('site.navigation');
        $navigation['primary'][0]['label'] = 'DB Home';
        ClinicContent::where('organization_id', $organization->id)
            ->where('content_key', 'site.navigation')
            ->update(['content' => json_encode(['value' => $navigation])]);

        ClinicContent::where('organization_id', $organization->id)
            ->where('content_key', 'site.logo')
            ->update(['content' => json_encode(['title' => '', 'body' => 'storage/cms/1/brand.svg'])]);

        $copy = config('sitecopy');
        $copy['home']['hero']['book'] = 'Database booking CTA';
        $copy['pages']['contact']['form_title'] = 'Database contact form heading';
        ClinicContent::where('organization_id', $organization->id)
            ->where('content_key', 'site.copy')
            ->update(['content' => json_encode(['value' => $copy])]);

        $this->get('http://cms.test/')->assertOk()
            ->assertSee('From the database')
            ->assertSee('DB Home')
            ->assertSee('Database booking CTA')
            ->assertSee('storage/cms/1/brand.svg');

        foreach ([
            '/about/',
            '/services/',
            '/service/root-canal-treatment/',
            '/gallery/',
            '/locations/',
            '/blog/',
            '/our-products/',
            '/contact/',
        ] as $path) {
            $this->get('http://cms.test'.$path)->assertOk();
        }
        $this->get('http://cms.test/contact/')->assertSee('Database contact form heading');
    }
}
