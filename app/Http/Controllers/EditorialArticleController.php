<?php

namespace App\Http\Controllers;

use App\Models\EditorialArticle;
use App\Models\Organization;
use App\Models\SecurityAuditLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class EditorialArticleController extends Controller
{
    public function index(Request $request, Organization $organization)
    {
        $membership = $organization->users()->whereKey($request->user()->id)
            ->wherePivot('is_active', true)->firstOrFail()->pivot;
        $articles = EditorialArticle::query()->where('organization_id', $organization->id)
            ->when($membership->clinic_id, fn ($query) => $query->where('clinic_id', $membership->clinic_id))
            ->with(['clinic', 'author', 'reviewer'])->latest('updated_at')->paginate(20);
        $clinics = $organization->clinics()->where('status', 'active')
            ->when($membership->clinic_id, fn ($query) => $query->whereKey($membership->clinic_id))
            ->orderBy('name')->get();

        return view('organization.editorial', compact('organization', 'articles', 'clinics'));
    }

    public function store(Request $request, Organization $organization): RedirectResponse
    {
        $data = $request->validate([
            'clinic_id' => ['required', 'integer'],
            'title' => ['required', 'string', 'max:160'],
            'summary' => ['required', 'string', 'max:400'],
            'body' => ['required', 'string', 'min:40', 'max:30000'],
        ]);
        $article = DB::transaction(function () use ($request, $organization, $data): EditorialArticle {
            Organization::whereKey($organization->id)->lockForUpdate()->firstOrFail();
            $membership = $organization->users()->whereKey($request->user()->id)
                ->wherePivot('is_active', true)->firstOrFail()->pivot;
            abort_unless($request->user()->hasPermissionInOrganization('editorial.draft', $organization->id), 403);
            abort_unless(! $membership->clinic_id || (int) $membership->clinic_id === (int) $data['clinic_id'], 404);
            $clinic = $organization->clinics()->where('status', 'active')->findOrFail($data['clinic_id']);
            $slug = Str::slug($data['title']).'-'.Str::lower(Str::random(8));
            $article = EditorialArticle::create([
                'organization_id' => $organization->id,
                'clinic_id' => $clinic->id,
                'created_by' => $request->user()->id,
                'title' => $data['title'],
                'slug' => $slug,
                'summary' => $data['summary'],
                'body' => $data['body'],
                'status' => 'draft',
            ]);
            $this->audit($organization, $request, $article, 'editorial.article_drafted');

            return $article;
        }, 3);

        return back()->with('status', 'Draft saved privately. Submit it for independent review before it can appear publicly.');
    }

    public function update(Request $request, Organization $organization, int $article): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'summary' => ['required', 'string', 'max:400'],
            'body' => ['required', 'string', 'min:40', 'max:30000'],
        ]);
        DB::transaction(function () use ($request, $organization, $article, $data): void {
            Organization::whereKey($organization->id)->lockForUpdate()->firstOrFail();
            $membership = $organization->users()->whereKey($request->user()->id)
                ->wherePivot('is_active', true)->firstOrFail()->pivot;
            abort_unless($request->user()->hasPermissionInOrganization('editorial.draft', $organization->id), 403);
            $record = EditorialArticle::query()->where('organization_id', $organization->id)
                ->when($membership->clinic_id, fn ($query) => $query->where('clinic_id', $membership->clinic_id))
                ->lockForUpdate()->findOrFail($article);
            abort_unless($record->created_by === $request->user()->id
                && in_array($record->status, ['draft', 'rejected'], true), 403);
            $record->forceFill([
                'title' => $data['title'],
                'slug' => Str::slug($data['title']).'-'.Str::lower(Str::random(8)),
                'summary' => $data['summary'],
                'body' => $data['body'],
                'status' => 'draft',
                'review_note' => null,
            ])->save();
            $this->audit($organization, $request, $record, 'editorial.article_updated');
        }, 3);

        return back()->with('status', 'Draft updated and remains private.');
    }

    public function submit(Request $request, Organization $organization, int $article): RedirectResponse
    {
        $this->transition($request, $organization, $article, 'editorial.draft', function (EditorialArticle $record): void {
            abort_unless($record->created_by === request()->user()->id
                && in_array($record->status, ['draft', 'rejected'], true), 409);
            $record->forceFill([
                'status' => 'pending_approval',
                'submitted_at' => now(),
                'review_note' => null,
            ])->save();
        }, 'editorial.article_submitted');

        return back()->with('status', 'Submitted for independent editorial review.');
    }

    public function approve(Request $request, Organization $organization, int $article): RedirectResponse
    {
        $this->transition($request, $organization, $article, 'editorial.review', function (EditorialArticle $record): void {
            abort_unless($record->status === 'pending_approval', 409);
            abort_if($record->created_by === request()->user()->id, 403, 'Authors cannot approve their own articles.');
            $record->forceFill([
                'status' => 'approved',
                'approved_by' => request()->user()->id,
                'approved_at' => now(),
            ])->save();
        }, 'editorial.article_approved');

        return back()->with('status', 'Article approved. It remains private until a reviewer publishes it.');
    }

    public function reject(Request $request, Organization $organization, int $article): RedirectResponse
    {
        $data = $request->validate(['review_note' => ['required', 'string', 'max:1000']]);
        $this->transition($request, $organization, $article, 'editorial.review', function (EditorialArticle $record) use ($data): void {
            abort_unless($record->status === 'pending_approval', 409);
            abort_if($record->created_by === request()->user()->id, 403, 'Authors cannot review their own articles.');
            $record->forceFill([
                'status' => 'rejected',
                'approved_by' => request()->user()->id,
                'approved_at' => null,
                'review_note' => $data['review_note'],
            ])->save();
        }, 'editorial.article_rejected');

        return back()->with('status', 'Article returned to its author with review notes.');
    }

    public function publish(Request $request, Organization $organization, int $article): RedirectResponse
    {
        $this->transition($request, $organization, $article, 'editorial.review', function (EditorialArticle $record): void {
            abort_unless($record->status === 'approved' && $record->approved_by === request()->user()->id, 409);
            $record->forceFill(['status' => 'published', 'published_at' => now()])->save();
        }, 'editorial.article_published');

        return back()->with('status', 'Approved article is now publicly available.');
    }

    private function transition(
        Request $request,
        Organization $organization,
        int $articleId,
        string $permission,
        callable $change,
        string $action,
    ): void {
        DB::transaction(function () use ($request, $organization, $articleId, $permission, $change, $action): void {
            Organization::whereKey($organization->id)->lockForUpdate()->firstOrFail();
            $membership = $organization->users()->whereKey($request->user()->id)
                ->wherePivot('is_active', true)->firstOrFail()->pivot;
            abort_unless($request->user()->hasPermissionInOrganization($permission, $organization->id), 403);
            $record = EditorialArticle::query()->where('organization_id', $organization->id)
                ->when($membership->clinic_id, fn ($query) => $query->where('clinic_id', $membership->clinic_id))
                ->lockForUpdate()->findOrFail($articleId);
            $change($record);
            $this->audit($organization, $request, $record, $action);
        }, 3);
    }

    private function audit(Organization $organization, Request $request, EditorialArticle $article, string $action): void
    {
        SecurityAuditLog::create([
            'organization_id' => $organization->id,
            'actor_user_id' => $request->user()->id,
            'action' => $action,
            'subject_type' => 'EditorialArticle',
            'subject_id' => (string) $article->id,
            'metadata' => ['clinic_id' => $article->clinic_id, 'status' => $article->status],
            'ip_address' => $request->ip(),
        ]);
    }
}
