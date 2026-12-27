<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreVisitorReviewRequest;
use App\Models\CmsReview;
use App\Models\Organization;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class PublicReviewController extends Controller
{
    public function store(StoreVisitorReviewRequest $request): RedirectResponse
    {
        $organization = Organization::forWebsite($request->getHost());
        abort_unless($organization, 404);
        $data = $request->safe()->only(['display_name', 'rating', 'review_text']);

        DB::transaction(function () use ($organization, $data): void {
            // Serialize submissions for this website so retried posts cannot create duplicates.
            Organization::whereKey($organization->id)->lockForUpdate()->firstOrFail();
            $duplicate = CmsReview::where('organization_id', $organization->id)
                ->where('display_name', $data['display_name'])
                ->where('rating', $data['rating'])
                ->where('review_text', $data['review_text'])->exists();
            if (! $duplicate) {
                CmsReview::create($data + [
                    'organization_id' => $organization->id,
                    'source_label' => 'Website visitor',
                    'reviewed_on' => today(),
                    'consent_confirmed' => true,
                    'moderation_status' => 'pending',
                    'publication_status' => 'draft',
                ]);
            }
        });

        return redirect()->to(rtrim(route('home'), '/').'/#visitor-review')->with('review_status', 'Thank you. Your review has been submitted for approval.');
    }
}
