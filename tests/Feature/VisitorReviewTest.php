<?php

namespace Tests\Feature;

use App\Models\CmsReview;
use App\Models\Organization;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VisitorReviewTest extends TestCase
{
    use RefreshDatabase;

    private function organization(string $slug = 'review-clinic'): Organization
    {
        return Organization::create(['name' => 'Review clinic', 'slug' => $slug, 'status' => 'active',
            'settings' => ['website_domains' => [$slug === 'review-clinic' ? 'localhost' : $slug.'.test']]]);
    }

    private function submission(): array
    {
        return ['display_name' => 'Visitor Example', 'rating' => 3,
            'review_text' => 'The team explained the next steps clearly.', 'consent_confirmed' => '1'];
    }

    private function editor(Organization $organization, ?int $clinicId = null): User
    {
        $permission = Permission::firstOrCreate(['key' => 'clinics.manage'], ['description' => 'Manage clinics']);
        $role = Role::create(['organization_id' => $organization->id, 'name' => 'Review editor', 'key' => 'review-editor']);
        $role->permissions()->attach($permission);
        $user = User::factory()->create();
        $organization->users()->attach($user, ['role_id' => $role->id, 'is_active' => true, 'clinic_id' => $clinicId]);

        return $user;
    }

    private function submit(): CmsReview
    {
        $this->post('/reviews', $this->submission())->assertRedirect('/#visitor-review');

        return CmsReview::firstOrFail();
    }

    public function test_submission_is_private_and_cannot_override_organization_or_publication(): void
    {
        $org = $this->organization();
        $other = $this->organization('other');
        $this->get('/')->assertOk()->assertSee('Submit review for approval');
        $this->post('/reviews', $this->submission() + ['organization_id' => $other->id,
            'moderation_status' => 'approved', 'publication_status' => 'published', 'updated_by' => 999])
            ->assertRedirect('/#visitor-review')->assertSessionHas('review_status');
        $this->assertDatabaseHas('cms_reviews', ['organization_id' => $org->id, 'moderation_status' => 'pending',
            'publication_status' => 'draft', 'consent_confirmed' => true, 'updated_by' => null]);
        $this->get('/')->assertDontSee($this->submission()['review_text']);
    }

    public function test_validation_consent_and_honeypot_are_enforced(): void
    {
        $this->organization();
        $this->post('/reviews', ['display_name' => str_repeat('x', 161), 'rating' => 6, 'review_text' => 'short', 'website' => 'spam'])
            ->assertRedirect('/#visitor-review')
            ->assertSessionHasErrors(['display_name', 'rating', 'review_text', 'consent_confirmed', 'website']);
        $this->assertDatabaseCount('cms_reviews', 0);
    }

    public function test_duplicates_are_not_inserted_and_posts_are_rate_limited(): void
    {
        $this->organization();
        for ($i = 0; $i < 3; $i++) {
            $this->post('/reviews', $this->submission())->assertRedirect();
        }
        $this->assertDatabaseCount('cms_reviews', 1);
        $this->post('/reviews', $this->submission())->assertStatus(429);
    }

    public function test_unmapped_or_inactive_website_rejects_submissions(): void
    {
        $org = $this->organization('other');
        $this->post('/reviews', $this->submission())->assertNotFound();
        $org->update(['status' => 'inactive', 'settings' => ['website_domains' => ['localhost']]]);
        $this->post('/reviews', $this->submission())->assertNotFound();
        $this->assertDatabaseCount('cms_reviews', 0);
    }

    public function test_admin_can_publish_hide_reject_and_actions_are_audited(): void
    {
        $org = $this->organization();
        $review = $this->submit();
        $this->actingAs($this->editor($org));
        $this->get(route('organization.reviews.index', $org->slug))->assertOk()
            ->assertSee($review->review_text)->assertSee('Approve and publish')->assertSee('Reject');
        $url = route('organization.reviews.moderate', [$org->slug, $review->id]);
        $this->put($url, ['moderation_status' => 'approved', 'publication_status' => 'published'])->assertRedirect();
        $this->get('/')->assertSee($review->review_text)->assertSee('Visitor Example')->assertSee('3 out of 5 stars');
        $this->put($url, ['moderation_status' => 'approved', 'publication_status' => 'draft'])->assertRedirect();
        $this->get('/')->assertDontSee($review->review_text);
        $this->put($url, ['moderation_status' => 'rejected', 'publication_status' => 'archived'])->assertRedirect();
        $this->get('/')->assertDontSee($review->review_text);
        $this->assertDatabaseCount('security_audit_logs', 3);
        $this->assertDatabaseHas('security_audit_logs', ['action' => 'cms.review_moderated', 'subject_id' => (string) $review->id]);
    }

    public function test_unauthorized_and_cross_organization_moderation_are_denied(): void
    {
        $org = $this->organization();
        $review = $this->submit();
        $url = route('organization.reviews.moderate', [$org->slug, $review->id]);
        $data = ['moderation_status' => 'approved', 'publication_status' => 'published'];
        $this->put($url, $data)->assertRedirect(route('login'));
        $user = User::factory()->create();
        $this->actingAs($user)->put($url, $data)->assertNotFound();
        $other = $this->organization('other');
        $this->actingAs($this->editor($other))->put(route('organization.reviews.moderate', [$other->slug, $review->id]), $data)->assertNotFound();
        $this->get(route('organization.reviews.index', $other->slug))->assertDontSee($review->review_text);
        $this->assertSame('draft', $review->fresh()->publication_status);
    }

    public function test_invalid_publication_state_is_rejected_and_output_is_escaped(): void
    {
        $org = $this->organization();
        $review = $this->submit();
        $review->update(['review_text' => '<script>alert("test")</script>']);
        $this->actingAs($this->editor($org));
        $url = route('organization.reviews.moderate', [$org->slug, $review->id]);
        $this->put($url, ['moderation_status' => 'rejected', 'publication_status' => 'published'])->assertSessionHasErrors('publication_status');
        $this->put($url, ['moderation_status' => 'approved', 'publication_status' => 'published'])->assertRedirect();
        $this->get('/')->assertSee($review->review_text)->assertDontSee($review->review_text, false);
    }

    public function test_clinic_scoped_editor_cannot_access_website_wide_reviews(): void
    {
        $org = $this->organization();
        $review = $this->submit();
        $clinic = $org->clinics()->create(['name' => 'Test clinic', 'slug' => 'test-clinic', 'status' => 'active']);
        $this->actingAs($this->editor($org, $clinic->id));
        $this->get(route('organization.reviews.index', $org->slug))->assertOk()->assertDontSee($review->review_text);
        $this->put(route('organization.reviews.moderate', [$org->slug, $review->id]),
            ['moderation_status' => 'approved', 'publication_status' => 'published'])->assertNotFound();
    }

    public function test_members_without_permission_cannot_read_or_moderate_reviews(): void
    {
        $org = $this->organization();
        $review = $this->submit();
        $role = Role::create(['organization_id' => $org->id, 'name' => 'Reader', 'key' => 'reader']);
        $user = User::factory()->create();
        $org->users()->attach($user, ['role_id' => $role->id, 'is_active' => true]);
        $this->actingAs($user)->get(route('organization.reviews.index', $org->slug))->assertForbidden();
        $this->put(route('organization.reviews.moderate', [$org->slug, $review->id]),
            ['moderation_status' => 'approved', 'publication_status' => 'published'])->assertForbidden();
    }

    public function test_boundary_values_and_other_tenant_public_reviews(): void
    {
        $org = $this->organization();
        $this->post('/reviews', ['display_name' => str_repeat('x', 160), 'rating' => 1,
            'review_text' => str_repeat('r', 4000), 'consent_confirmed' => '1'])->assertRedirect();
        $this->assertDatabaseHas('cms_reviews', ['rating' => 1, 'moderation_status' => 'pending']);
        $this->post('/reviews', array_replace($this->submission(), ['consent_confirmed' => '0']))->assertSessionHasErrors('consent_confirmed');
        $other = $this->organization('other');
        CmsReview::create(['organization_id' => $other->id, 'display_name' => 'Other tenant visitor',
            'rating' => 5, 'review_text' => 'Other tenant private scope review',
            'moderation_status' => 'approved', 'publication_status' => 'published']);
        $this->get('/')->assertDontSee('Other tenant private scope review');
    }
}
