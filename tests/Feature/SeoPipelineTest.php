<?php

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SeoPipelineTest extends TestCase
{
    use RefreshDatabase;

    public function test_page_proposals_require_independent_review_before_public_copy_changes(): void
    {
        $organization = Organization::create(['name' => 'SEO Public Test', 'slug' => 'seo-public-test']);
        $permissions = collect(['seo.view', 'seo.manage', 'seo.propose'])->map(fn (string $key) => Permission::firstOrCreate(['key' => $key], ['description' => $key])->id);
        $authorRole = Role::create(['organization_id' => $organization->id, 'name' => 'SEO Executive', 'key' => 'seo-executive']);
        $reviewerRole = Role::create(['organization_id' => $organization->id, 'name' => 'Super Admin', 'key' => 'super-admin']);
        $authorRole->permissions()->attach($permissions);
        $reviewerRole->permissions()->attach($permissions);
        $author = User::factory()->create();
        $reviewer = User::factory()->create();
        $organization->users()->attach($author, ['role_id' => $authorRole->id, 'is_active' => true]);
        $organization->users()->attach($reviewer, ['role_id' => $reviewerRole->id, 'is_active' => true]);
        $doctorRole = Role::create(['organization_id' => $organization->id, 'name' => 'Doctor', 'key' => 'doctor']);
        $doctorRole->permissions()->attach($permissions->slice(0, 2));
        $doctor = User::factory()->create();
        $organization->users()->attach($doctor, ['role_id' => $doctorRole->id, 'is_active' => true]);
        $data = [
            'page_key' => 'home',
            'meta_title' => 'Synthetic reviewed home title',
            'meta_description' => 'Synthetic reviewed search description.',
            'public_heading' => 'Synthetic public homepage heading',
            'public_intro' => 'Synthetic public homepage introduction.',
            'rationale' => 'Synthetic owner-reviewed source.',
        ];

        $this->actingAs($doctor)->post(route('seo.proposals.store', $organization->slug), $data)->assertForbidden();

        $invalid = $data + ['_seo_dialog' => 'seo-proposal-create'];
        unset($invalid['public_intro']);
        $this->actingAs($author)->post(route('seo.proposals.store', $organization->slug), $invalid)->assertSessionHasErrors('public_intro');
        $this->get(route('seo.pipeline.index', $organization->slug))->assertOk()->assertSee('data-reopen')->assertSee($data['meta_title']);
        $this->actingAs($author)->post(route('seo.proposals.store', $organization->slug), $data)->assertRedirect();
        $proposal = DB::table('seo_page_proposals')->firstOrFail();
        $this->get('http://localhost/')->assertOk()->assertDontSee($data['public_heading']);
        $this->post(route('seo.proposals.submit', [$organization->slug, $proposal->id]))->assertRedirect();
        $this->post(route('seo.proposals.review', [$organization->slug, $proposal->id]), ['decision' => 'approve'])->assertForbidden();
        $this->get(route('home'))->assertDontSee($data['public_heading']);
        $this->actingAs($reviewer)->post(route('seo.proposals.review', [$organization->slug, $proposal->id]), ['decision' => 'approve'])->assertRedirect();
        $this->get(route('home'))->assertDontSee($data['public_heading']);
        $this->actingAs($author)->post(route('seo.proposals.publish', [$organization->slug, $proposal->id]))->assertForbidden();
        $this->actingAs($reviewer)->post(route('seo.proposals.publish', [$organization->slug, $proposal->id]))->assertRedirect();
        $this->get(route('home'))->assertOk()->assertSee($data['public_heading'])->assertSee($data['public_intro'])
            ->assertSee('<title>'.$data['meta_title'].'</title>', false)
            ->assertSee('name="description" content="'.$data['meta_description'].'"', false);
        $organization->update(['settings' => ['website_domains' => ['localhost']]]);
        Organization::create(['name' => 'Other SEO tenant', 'slug' => 'other-seo-tenant', 'settings' => ['website_domains' => ['other-seo.test']]]);
        $this->get('http://other-seo.test/')->assertOk()->assertDontSee($data['public_heading']);
        $this->assertDatabaseHas('security_audit_logs', ['action' => 'seo.proposal_published', 'subject_id' => (string) $proposal->id]);
        $this->post(route('seo.proposals.publish', [$organization->slug, $proposal->id]))->assertStatus(409);
        $this->actingAs($author)->put(route('seo.proposals.outcome', [$organization->slug, $proposal->id]), ['outcome_evidence' => 'Synthetic month-one observation from a local report.'])->assertRedirect();
        $this->assertDatabaseHas('seo_page_proposals', ['id' => $proposal->id, 'outcome_evidence' => 'Synthetic month-one observation from a local report.']);
        $this->actingAs($reviewer)->post(route('seo.proposals.revert', [$organization->slug, $proposal->id]))->assertRedirect();
        $this->get(route('home'))->assertOk()->assertDontSee($data['public_heading']);
        $this->assertDatabaseHas('security_audit_logs', ['action' => 'seo.proposal_reverted', 'subject_id' => (string) $proposal->id]);

        $data['page_key'] = 'about';
        $data['public_heading'] = 'Synthetic reviewed about heading';
        $this->actingAs($author)->post(route('seo.proposals.store', $organization->slug), $data)->assertRedirect();
        $aboutId = DB::table('seo_page_proposals')->where('page_key', 'about')->value('id');
        $this->post(route('seo.proposals.submit', [$organization->slug, $aboutId]))->assertRedirect();
        $this->actingAs($reviewer)->post(route('seo.proposals.review', [$organization->slug, $aboutId]), ['decision' => 'approve'])->assertRedirect();
        $this->post(route('seo.proposals.publish', [$organization->slug, $aboutId]))->assertRedirect();
        $this->get('http://localhost/about/')->assertOk()->assertSee($data['public_heading'])->assertSee($data['public_intro']);
    }

    public function test_competitor_signal_can_be_recorded_listed_and_reviewed(): void
    {
        $organization = Organization::create(['name' => 'SEO Test Org', 'slug' => 'seo-test-org']);
        $role = Role::create([
            'organization_id' => $organization->id,
            'name' => 'SEO Executive',
            'key' => 'seo-executive',
        ]);
        $permissions = collect(['seo.view', 'seo.manage'])->map(
            fn (string $key) => Permission::firstOrCreate(
                ['key' => $key],
                ['description' => 'Manage SEO work'],
            )->id,
        );
        $role->permissions()->attach($permissions);
        $user = User::factory()->create();
        $organization->users()->attach($user, ['role_id' => $role->id, 'is_active' => true]);

        $this->actingAs($user)->post(route('seo.pipeline.signal', $organization->slug), [
            'competitor' => 'Synthetic competitor',
            'signal' => 'Synthetic UAT signal',
            'evidence' => 'Synthetic evidence only.',
            'action' => 'Manual review only',
        ])->assertRedirect()->assertSessionHas('status', 'Competitor signal recorded for review.');

        $signal = DB::table('seo_competitor_signals')
            ->where('organization_id', $organization->id)
            ->firstOrFail();

        $this->get(route('seo.pipeline.index', [$organization->slug, 'tab' => 'signals']))
            ->assertOk()
            ->assertSee('Synthetic competitor')
            ->assertSee('Synthetic UAT signal')
            ->assertSee('Synthetic evidence only.');

        $this->put(route('seo.pipeline.review', [$organization->slug, $signal->id]), [
            'status' => 'reviewed',
            'action' => 'Manual review completed',
        ])->assertRedirect()->assertSessionHas('status', 'SEO signal status updated.');

        $this->assertDatabaseHas('seo_competitor_signals', [
            'id' => $signal->id,
            'organization_id' => $organization->id,
            'status' => 'reviewed',
            'action' => 'Manual review completed',
        ]);
        $this->assertDatabaseHas('security_audit_logs', [
            'organization_id' => $organization->id,
            'action' => 'seo.signal_recorded',
            'subject_id' => (string) $signal->id,
        ]);
        $this->assertDatabaseHas('security_audit_logs', [
            'organization_id' => $organization->id,
            'action' => 'seo.signal_reviewed',
            'subject_id' => (string) $signal->id,
        ]);
        $this->post(route('seo.pipeline.keyword', $organization->slug), ['keyword' => 'Synthetic keyword', 'notes' => 'Synthetic note'])->assertRedirect();
        $this->assertDatabaseHas('security_audit_logs', ['organization_id' => $organization->id, 'action' => 'seo.keyword_added']);
        $this->post(route('seo.pipeline.keyword', $organization->slug), ['keyword' => 'Synthetic keyword'])->assertSessionHasErrors('keyword');
        $keywordId = DB::table('seo_keywords')->where('organization_id', $organization->id)->value('id');
        $this->put(route('seo.pipeline.keyword.update', [$organization->slug, $keywordId]), ['status' => 'implemented', 'notes' => 'Synthetic work completed.'])->assertRedirect();
        $this->assertDatabaseHas('seo_keywords', ['id' => $keywordId, 'status' => 'implemented']);
        $this->assertDatabaseHas('security_audit_logs', ['organization_id' => $organization->id, 'action' => 'seo.keyword_updated', 'subject_id' => (string) $keywordId]);
    }
}
