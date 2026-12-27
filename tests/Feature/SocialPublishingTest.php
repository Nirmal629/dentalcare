<?php

namespace Tests\Feature;

use App\Models\Clinic;
use App\Models\IntegrationConfiguration;
use App\Models\IntegrationExecution;
use App\Models\Organization;
use App\Models\Permission;
use App\Models\Role;
use App\Models\SocialPost;
use App\Models\SocialPublicationTarget;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SocialPublishingTest extends TestCase
{
    use RefreshDatabase;

    public function test_reel_requires_a_separate_review_and_publishes_to_website_with_social_simulation(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        [$organization, $clinic, $creator, $reviewer] = $this->makePublishingTeam();

        $this->actingAs($creator)->post(route('organization.publishing.store', $organization->slug), [
            'clinic_id' => $clinic->id,
            'title' => 'Synthetic brushing guide',
            'caption' => 'Synthetic educational caption.',
            'accessibility_description' => 'A clinician demonstrates brushing technique.',
            'rights_confirmed' => '1',
            'video' => UploadedFile::fake()->create('synthetic.mp4', 120, 'video/mp4'),
        ])->assertRedirect(route('organization.publishing.index', $organization->slug));

        $post = SocialPost::firstOrFail();
        $this->assertSame('draft', $post->status);
        Storage::disk('local')->assertExists($post->video_path);
        $this->actingAs($creator)->get(route('organization.publishing.video', [$organization->slug, $post->id]))
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $this->actingAs($creator)->post(route('organization.publishing.submit', [$organization->slug, $post->id]))
            ->assertRedirect();
        $this->actingAs($creator)->post(route('organization.publishing.approve', [$organization->slug, $post->id]))
            ->assertForbidden();
        $this->actingAs($reviewer)->post(route('organization.publishing.approve', [$organization->slug, $post->id]))
            ->assertRedirect();
        $this->assertSame($reviewer->id, $post->fresh()->approved_by);

        $this->actingAs($reviewer)->post(route('organization.publishing.publish', [$organization->slug, $post->id]))
            ->assertRedirect();

        $post->refresh();
        $this->assertSame('published_simulated', $post->status);
        $this->assertCount(3, $post->targets);
        $this->assertSame('simulated', $post->targets->firstWhere('target', 'youtube')->status);
        $this->assertSame('simulated', $post->targets->firstWhere('target', 'instagram')->status);
        $websiteTarget = $post->targets->firstWhere('target', 'website');
        $this->assertSame('published', $websiteTarget->status);
        $this->assertFalse($websiteTarget->is_simulated);
        Storage::disk('public')->assertExists($websiteTarget->published_path);

        $executions = IntegrationExecution::where('organization_id', $organization->id)->get();
        $this->assertCount(2, $executions);
        $this->assertTrue($executions->every(fn (IntegrationExecution $execution) => $execution->is_simulated));
        $this->assertTrue($executions->every(fn (IntegrationExecution $execution) => $execution->response_metadata['external_request_made'] === false));
        $this->assertDatabaseHas('security_audit_logs', [
            'organization_id' => $organization->id,
            'action' => 'social_post.approved',
            'subject_id' => (string) $post->id,
        ]);

        $this->get(route('reels.show', $post->slug))->assertOk()->assertSee($post->title);
        $this->get(route('blog'))->assertOk()->assertSee($post->title);
    }

    public function test_publication_is_idempotent_and_a_failed_target_can_be_retried_once(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        [$organization, $clinic, $creator, $reviewer] = $this->makePublishingTeam('publishing-retry');
        IntegrationConfiguration::create([
            'organization_id' => $organization->id,
            'scope_key' => 'organization',
            'integration_key' => 'youtube',
            'mode' => 'simulation',
            'enabled' => true,
            'settings' => ['credentials' => [], 'simulation_scenario' => 'retry'],
        ]);
        $post = $this->createApprovedPost($organization, $clinic, $creator, $reviewer);

        $this->actingAs($reviewer)->post(route('organization.publishing.publish', [$organization->slug, $post->id]))
            ->assertRedirect();
        $target = $post->targets()->where('target', 'youtube')->firstOrFail();
        $this->assertSame('failed', $target->status);
        $this->assertSame(1, $target->attempt_count);
        $this->assertSame('partially_published', $post->fresh()->status);
        $this->assertDatabaseCount('integration_executions', 2);

        $this->post(route('organization.publishing.publish', [$organization->slug, $post->id]))
            ->assertRedirect();
        $this->assertDatabaseCount('integration_executions', 2);
        $this->assertSame(1, $target->fresh()->attempt_count);

        $this->post(route('organization.publishing.retry', [$organization->slug, $post->id, 'youtube']))
            ->assertRedirect();
        $this->assertSame('simulated', $target->fresh()->status);
        $this->assertSame(2, $target->fresh()->attempt_count);
        $this->assertSame('published_simulated', $post->fresh()->status);
        $this->assertDatabaseCount('integration_executions', 3);

        $this->post(route('organization.publishing.retry', [$organization->slug, $post->id, 'youtube']))
            ->assertRedirect();
        $this->assertDatabaseCount('integration_executions', 3);
    }

    public function test_role_and_clinic_scope_are_enforced_and_disabled_targets_do_not_call_providers(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        [$organization, $clinic, $creator, $reviewer] = $this->makePublishingTeam('publishing-scope');
        $post = $this->createApprovedPost($organization, $clinic, $creator, $reviewer);
        IntegrationConfiguration::create([
            'organization_id' => $organization->id,
            'scope_key' => 'organization',
            'integration_key' => 'youtube',
            'mode' => 'disabled',
            'enabled' => false,
            'settings' => ['credentials' => []],
        ]);

        $frontDeskRole = Role::create([
            'organization_id' => $organization->id,
            'name' => 'Front Desk',
            'key' => 'front-desk',
        ]);
        $frontDesk = User::factory()->create();
        $organization->users()->attach($frontDesk, [
            'role_id' => $frontDeskRole->id,
            'clinic_id' => $clinic->id,
            'is_active' => true,
        ]);
        $this->actingAs($frontDesk)->get(route('organization.publishing.index', $organization->slug))->assertForbidden();
        $this->post(route('organization.publishing.publish', [$organization->slug, $post->id]))->assertForbidden();

        $this->actingAs($reviewer)->post(route('organization.publishing.publish', [$organization->slug, $post->id]))
            ->assertRedirect();
        $target = $post->targets()->where('target', 'youtube')->firstOrFail();
        $this->assertSame('disabled', $target->status);
        $this->assertFalse($target->is_simulated);
        $this->assertDatabaseCount('integration_executions', 1);
        $this->assertDatabaseHas('integration_executions', [
            'organization_id' => $organization->id,
            'integration_key' => 'instagram',
            'is_simulated' => true,
        ]);
    }

    public function test_unpublished_reels_are_not_public_and_foreign_clinic_posts_are_not_visible(): void
    {
        Storage::fake('local');
        [$organization, $clinic, $creator, $reviewer] = $this->makePublishingTeam('publishing-private');
        $post = $this->createApprovedPost($organization, $clinic, $creator, $reviewer);
        $this->get(route('reels.show', $post->slug))->assertNotFound();

        $secondClinic = $organization->clinics()->create([
            'name' => 'Other Clinic',
            'slug' => 'other',
            'status' => 'active',
        ]);
        $clinicScopedRole = Role::create([
            'organization_id' => $organization->id,
            'name' => 'Clinic Content Manager',
            'key' => 'clinic-content-manager',
        ]);
        $clinicScopedRole->permissions()->attach(Permission::where('key', 'clinics.manage')->firstOrFail());
        $clinicScopedUser = User::factory()->create();
        $organization->users()->attach($clinicScopedUser, [
            'role_id' => $clinicScopedRole->id,
            'clinic_id' => $secondClinic->id,
            'is_active' => true,
        ]);
        $this->actingAs($clinicScopedUser)->get(route('organization.publishing.video', [$organization->slug, $post->id]))
            ->assertNotFound();
    }

    private function createApprovedPost(
        Organization $organization,
        Clinic $clinic,
        User $creator,
        User $reviewer,
    ): SocialPost {
        $this->actingAs($creator)->post(route('organization.publishing.store', $organization->slug), [
            'clinic_id' => $clinic->id,
            'title' => 'Synthetic care information',
            'caption' => 'Non-patient synthetic content.',
            'accessibility_description' => 'A clinician explains general oral care.',
            'rights_confirmed' => '1',
            'video' => UploadedFile::fake()->create('synthetic.mp4', 120, 'video/mp4'),
        ])->assertRedirect();

        $post = SocialPost::where('organization_id', $organization->id)->latest('id')->firstOrFail();
        $this->actingAs($creator)->post(route('organization.publishing.submit', [$organization->slug, $post->id]))
            ->assertRedirect();
        $this->actingAs($reviewer)->post(route('organization.publishing.approve', [$organization->slug, $post->id]))
            ->assertRedirect();

        return $post->fresh();
    }

    private function makePublishingTeam(string $slug = 'publishing-clinic'): array
    {
        $organization = Organization::create([
            'name' => 'Synthetic Publishing Clinic',
            'slug' => $slug,
            'status' => 'active',
            'settings' => ['website_domains' => ['localhost']],
        ]);
        $clinic = $organization->clinics()->create([
            'name' => 'Synthetic Central Clinic',
            'slug' => 'central',
            'status' => 'active',
        ]);
        $permission = Permission::firstOrCreate(
            ['key' => 'clinics.manage'],
            ['description' => 'Manage clinic content'],
        );
        $role = Role::create([
            'organization_id' => $organization->id,
            'name' => 'Content Manager',
            'key' => 'content-manager',
        ]);
        $role->permissions()->attach($permission);
        $creator = User::factory()->create();
        $reviewer = User::factory()->create();
        foreach ([$creator, $reviewer] as $user) {
            $organization->users()->attach($user, [
                'role_id' => $role->id,
                'is_active' => true,
            ]);
        }

        return [$organization, $clinic, $creator, $reviewer];
    }
}
