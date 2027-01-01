<?php

namespace Tests\Feature;

use App\Models\EditorialArticle;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class EditorialArticleTest extends TestCase
{
    use RefreshDatabase;

    public function test_doctor_drafts_require_independent_review_before_publication(): void
    {
        Artisan::call('db:seed');
        $organization = Organization::where('slug', 'demo-endocare')->firstOrFail();
        $doctor = User::where('email', 'doctor@demo.test')->firstOrFail();
        $reviewer = User::where('email', 'superadmin@demo.test')->firstOrFail();
        $clinic = $organization->clinics()->where('slug', 'central-clinic')->firstOrFail();
        $draftUrl = route('organization.editorial.store', $organization->slug);
        $articleData = [
            'clinic_id' => $clinic->id,
            'title' => 'Synthetic Oral Health Article',
            'summary' => 'A reviewed educational summary for the synthetic clinic test.',
            'body' => "This synthetic article contains only test material and introduces no treatment advice.\n\n<script>alert('unsafe')</script>",
        ];

        $index = $this->actingAs($doctor)->get(route('organization.editorial.index', $organization->slug));
        $index->assertOk()->assertSee('Articles')->assertSee('data-editorial-open="editorial-create-dialog"', false);
        $this->assertLessThan(strpos($index->getContent(), 'id="editorial-create-dialog"'), strpos($index->getContent(), '<h2>Articles</h2>'));
        $this->post($draftUrl, $articleData)->assertRedirect()->assertSessionHas('status');
        $article = EditorialArticle::firstOrFail();
        $this->get(route('organization.editorial.index', $organization->slug))->assertOk()
            ->assertSee('data-editorial-open="editorial-edit-'.$article->id.'"', false)
            ->assertSee('id="editorial-edit-'.$article->id.'"', false);
        $this->assertSame('draft', $article->status);
        $this->assertDatabaseHas('security_audit_logs', ['action' => 'editorial.article_drafted']);
        $publicUrl = route('blog.guides.show', $article->slug);
        $this->get($publicUrl)->assertNotFound();
        $this->get(route('blog'))->assertDontSee($article->title);

        $this->post(route('organization.editorial.submit', [$organization->slug, $article->id]))->assertRedirect();
        $this->assertSame('pending_approval', $article->fresh()->status);
        $this->post(route('organization.editorial.approve', [$organization->slug, $article->id]))->assertForbidden();
        $this->flushSession();
        $approval = $this->actingAs($reviewer)->post(route('organization.editorial.approve', [$organization->slug, $article->id]));
        $approval->assertRedirect();
        $this->assertSame('approved', $article->fresh()->status);
        $this->get($publicUrl)->assertNotFound();

        $this->post(route('organization.editorial.publish', [$organization->slug, $article->id]))->assertRedirect();
        $article->refresh();
        $this->assertSame('published', $article->status);
        $this->assertNotNull($article->published_at);
        $this->get($publicUrl)->assertOk()->assertSee($article->title)->assertSee($article->summary)
            ->assertSee('&lt;script&gt;', false)->assertDontSee('<script>alert', false)
            ->assertSee('<title>'.$article->title.'</title>', false)
            ->assertSee('name="description" content="'.$article->summary.'"', false);
        $this->get(route('blog'))->assertOk()->assertSee($article->title)
            ->assertSee('data-blog-category="clinician-reviewed"', false)
            ->assertSee('data-category="clinician-reviewed"', false);
        $this->assertDatabaseHas('security_audit_logs', ['action' => 'editorial.article_submitted']);
        $this->assertDatabaseHas('security_audit_logs', ['action' => 'editorial.article_approved']);
        $this->assertDatabaseHas('security_audit_logs', ['action' => 'editorial.article_published']);
    }

    public function test_invalid_editorial_dialog_submission_reopens_with_entered_values(): void
    {
        Artisan::call('db:seed');
        $organization = Organization::where('slug', 'demo-endocare')->firstOrFail();
        $doctor = User::where('email', 'doctor@demo.test')->firstOrFail();
        $clinic = $organization->clinics()->where('slug', 'central-clinic')->firstOrFail();
        $this->actingAs($doctor)->post(route('organization.editorial.store', $organization->slug), [
            '_editorial_dialog' => 'editorial-create-dialog',
            'clinic_id' => $clinic->id,
            'title' => 'Retained draft title',
            'summary' => 'Retained summary',
            'body' => 'short',
        ])->assertSessionHasErrors('body');
        $this->get(route('organization.editorial.index', $organization->slug))->assertOk()
            ->assertSee('id="editorial-create-dialog"', false)
            ->assertSee('data-reopen', false)
            ->assertSee('value="Retained draft title"', false);
    }

    public function test_rejected_drafts_can_be_revised_and_reviewed_but_roles_and_clinics_remain_scoped(): void
    {
        Artisan::call('db:seed');
        $organization = Organization::where('slug', 'demo-endocare')->firstOrFail();
        $doctor = User::where('email', 'doctor@demo.test')->firstOrFail();
        $reviewer = User::where('email', 'superadmin@demo.test')->firstOrFail();
        $frontDesk = User::where('email', 'frontdesk@demo.test')->firstOrFail();
        $clinic = $organization->clinics()->where('slug', 'central-clinic')->firstOrFail();
        $this->actingAs($doctor)->post(route('organization.editorial.store', $organization->slug), [
            'clinic_id' => $clinic->id, 'title' => 'Synthetic Revision', 'summary' => 'An initial test summary for article review.',
            'body' => 'This is a sufficiently long synthetic draft body that contains no actual clinic or treatment claims.',
        ])->assertRedirect()->assertSessionHas('status');
        $article = EditorialArticle::firstOrFail();
        $this->post(route('organization.editorial.submit', [$organization->slug, $article->id]))->assertRedirect();
        $this->flushSession();
        $this->actingAs($reviewer)->post(route('organization.editorial.reject', [$organization->slug, $article->id]), [
            'review_note' => 'Please clarify the source before publication.',
        ])->assertRedirect();
        $this->assertSame('rejected', $article->fresh()->status);
        $this->get(route('blog.guides.show', $article->slug))->assertNotFound();

        $this->flushSession();
        $this->actingAs($doctor)->put(route('organization.editorial.update', [$organization->slug, $article->id]), [
            'title' => 'Synthetic Revision Updated', 'summary' => 'A revised synthetic summary following reviewer feedback.',
            'body' => 'This revised synthetic draft is sufficiently long and remains educational placeholder text for testing.',
        ])->assertRedirect();
        $article->refresh();
        $this->assertSame('draft', $article->status);
        $this->post(route('organization.editorial.submit', [$organization->slug, $article->id]))->assertRedirect();
        $this->flushSession();
        $this->actingAs($reviewer)->post(route('organization.editorial.approve', [$organization->slug, $article->id]))->assertRedirect();
        $this->post(route('organization.editorial.publish', [$organization->slug, $article->id]))->assertRedirect();
        $this->get(route('blog.guides.show', $article->slug))->assertOk()->assertSee('Synthetic Revision Updated');

        $this->flushSession();
        $this->actingAs($frontDesk)->get(route('organization.editorial.index', $organization->slug))->assertForbidden();
        $this->post(route('organization.editorial.approve', [$organization->slug, $article->id]))->assertForbidden();
        $secondClinic = $organization->clinics()->create(['name' => 'Second synthetic clinic', 'slug' => 'second-synthetic']);
        $organization->users()->updateExistingPivot($doctor->id, ['clinic_id' => $secondClinic->id]);
        $this->flushSession();
        $this->actingAs($doctor)->get(route('organization.editorial.index', $organization->slug))
            ->assertOk()->assertDontSee($article->title);
        $this->post(route('organization.editorial.submit', [$organization->slug, $article->id]))->assertNotFound();
        $otherOrganization = Organization::create(['name' => 'Other editorial tenant', 'slug' => 'other-editorial-tenant']);
        $this->get(route('organization.editorial.index', $otherOrganization->slug))->assertNotFound();
        $this->assertDatabaseHas('security_audit_logs', ['action' => 'editorial.article_rejected']);
        $this->assertDatabaseHas('security_audit_logs', ['action' => 'editorial.article_updated']);
    }
}
