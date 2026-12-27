<?php

namespace App\Http\Controllers;

use App\Models\CmsReview;
use App\Models\Organization;
use App\Models\SecurityAuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class OrganizationReviewController extends Controller
{
    private function reviews(Request $request, Organization $organization)
    {
        $membership = $organization->users()->whereKey($request->user()->id)->firstOrFail()->pivot;

        return CmsReview::where('organization_id', $organization->id)
            ->when($membership->clinic_id, fn ($query, $clinic) => $query->where('clinic_id', $clinic));
    }

    public function index(Request $request, Organization $organization)
    {
        $reviews = $this->reviews($request, $organization)->latest()->paginate(25);

        return view('organization.reviews', compact('organization', 'reviews'));
    }

    public function store(Request $request, Organization $organization)
    {
        $data = $request->validate([
            'clinic_id' => ['nullable', 'integer', Rule::exists('clinics', 'id')->where('organization_id', $organization->id)],
            'display_name' => 'required|string|max:160',
            'rating' => 'required|integer|min:1|max:5',
            'review_text' => 'required|string|max:4000',
            'source_label' => 'nullable|string|max:80',
            'source_url' => 'nullable|url:http,https|max:2048',
        ]);
        $membership = $organization->users()->whereKey($request->user()->id)->firstOrFail()->pivot;
        abort_unless(! $membership->clinic_id || (int) $membership->clinic_id === (int) ($data['clinic_id'] ?? 0), 404);
        CmsReview::create($data + ['organization_id' => $organization->id, 'updated_by' => $request->user()->id,
            'moderation_status' => 'approved', 'publication_status' => 'published']);

        return redirect()->route('organization.reviews.index', $organization->slug)->with('status', 'Review published.');
    }

    public function moderate(Request $request, Organization $organization, int $review)
    {
        $data = $request->validate([
            'moderation_status' => 'required|in:pending,approved,rejected',
            'publication_status' => 'required|in:draft,published,archived',
        ]);
        if ($data['publication_status'] === 'published' && $data['moderation_status'] !== 'approved') {
            throw ValidationException::withMessages(['publication_status' => 'Only approved reviews can be published.']);
        }
        DB::transaction(function () use ($request, $organization, $review, $data): void {
            $record = $this->reviews($request, $organization)->lockForUpdate()->findOrFail($review);
            $before = $record->only(['moderation_status', 'publication_status']);
            $record->update($data + ['updated_by' => $request->user()->id]);
            SecurityAuditLog::create([
                'organization_id' => $organization->id,
                'actor_user_id' => $request->user()->id,
                'action' => 'cms.review_moderated',
                'subject_type' => 'CmsReview',
                'subject_id' => (string) $record->id,
                'metadata' => ['before' => $before, 'after' => $data],
                'ip_address' => $request->ip(),
            ]);
        });

        return redirect()->route('organization.reviews.index', $organization->slug)->with('status', 'Review moderation updated.');
    }
}
