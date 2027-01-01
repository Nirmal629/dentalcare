<?php

namespace App\Http\Controllers;

use App\Models\Organization;
use App\Models\SecurityAuditLog;
use App\Models\SeoPageProposal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SeoPageProposalController extends Controller
{
    public function store(Request $request, Organization $organization): RedirectResponse
    {
        $data = $request->validate([
            'page_key' => ['required', Rule::in(array_keys(SeoPageProposal::PAGE_LABELS))],
            'meta_title' => ['required', 'string', 'max:160'],
            'meta_description' => ['required', 'string', 'max:300'],
            'public_heading' => ['required', 'string', 'max:180'],
            'public_intro' => ['required', 'string', 'max:1000'],
            'rationale' => ['nullable', 'string', 'max:2000'],
        ]);
        DB::transaction(function () use ($request, $organization, $data): void {
            Organization::whereKey($organization->id)->lockForUpdate()->firstOrFail();
            $proposal = SeoPageProposal::create($data + [
                'organization_id' => $organization->id,
                'created_by' => $request->user()->id,
                'status' => 'draft',
            ]);
            $this->audit($request, $proposal, 'seo.proposal_created');
        });

        return back()->with('status', 'Page proposal saved as a private draft.');
    }

    public function update(Request $request, Organization $organization, int $proposal): RedirectResponse
    {
        $data = $request->validate([
            'meta_title' => ['required', 'string', 'max:160'],
            'meta_description' => ['required', 'string', 'max:300'],
            'public_heading' => ['required', 'string', 'max:180'],
            'public_intro' => ['required', 'string', 'max:1000'],
            'rationale' => ['nullable', 'string', 'max:2000'],
        ]);
        $this->change($request, $organization, $proposal, function (SeoPageProposal $record) use ($request, $data): void {
            abort_unless($record->created_by === $request->user()->id && in_array($record->status, ['draft', 'rejected'], true), 403);
            $record->update($data + ['status' => 'draft', 'review_note' => null]);
        }, 'seo.proposal_updated');

        return back()->with('status', 'Private proposal updated.');
    }

    public function submit(Request $request, Organization $organization, int $proposal): RedirectResponse
    {
        $this->change($request, $organization, $proposal, function (SeoPageProposal $record) use ($request): void {
            abort_unless($record->created_by === $request->user()->id && in_array($record->status, ['draft', 'rejected'], true), 403);
            $record->update(['status' => 'pending_review', 'submitted_at' => now(), 'review_note' => null]);
        }, 'seo.proposal_submitted');

        return back()->with('status', 'Proposal submitted for independent review.');
    }

    public function review(Request $request, Organization $organization, int $proposal): RedirectResponse
    {
        $this->requireReviewer($request, $organization);
        $data = $request->validate(['decision' => ['required', Rule::in(['approve', 'reject'])], 'review_note' => ['nullable', 'string', 'max:2000']]);
        $this->change($request, $organization, $proposal, function (SeoPageProposal $record) use ($request, $data): void {
            abort_unless($record->status === 'pending_review', 409);
            abort_if($record->created_by === $request->user()->id, 403, 'Authors cannot review their own proposal.');
            if ($data['decision'] === 'reject') {
                abort_if(empty($data['review_note']), 422, 'A review note is required for rejection.');
            }
            $record->update([
                'status' => $data['decision'] === 'approve' ? 'approved' : 'rejected',
                'review_note' => $data['review_note'] ?? null,
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
            ]);
        }, $data['decision'] === 'approve' ? 'seo.proposal_approved' : 'seo.proposal_rejected');

        return back()->with('status', 'Proposal review recorded.');
    }

    public function publish(Request $request, Organization $organization, int $proposal): RedirectResponse
    {
        $this->requireReviewer($request, $organization);
        $this->change($request, $organization, $proposal, function (SeoPageProposal $record) use ($request, $organization): void {
            abort_unless($record->status === 'approved' && $record->reviewed_by === $request->user()->id, 409);
            SeoPageProposal::where('organization_id', $organization->id)->where('page_key', $record->page_key)
                ->where('status', 'published')->update(['status' => 'superseded', 'updated_at' => now()]);
            $record->update(['status' => 'published', 'published_by' => $request->user()->id, 'published_at' => now()]);
        }, 'seo.proposal_published');

        return back()->with('status', 'Approved page changes are now live on the public website.');
    }

    public function revert(Request $request, Organization $organization, int $proposal): RedirectResponse
    {
        $this->requireReviewer($request, $organization);
        $this->change($request, $organization, $proposal, function (SeoPageProposal $record) use ($organization): void {
            abort_unless($record->status === 'published', 409);
            $record->update(['status' => 'reverted']);
            $previous = SeoPageProposal::where('organization_id', $organization->id)->where('page_key', $record->page_key)
                ->where('status', 'superseded')->latest('published_at')->latest('id')->lockForUpdate()->first();
            $previous?->update(['status' => 'published']);
        }, 'seo.proposal_reverted');

        return back()->with('status', 'Page change reverted. The previous published version is restored when available.');
    }

    public function outcome(Request $request, Organization $organization, int $proposal): RedirectResponse
    {
        $data = $request->validate(['outcome_evidence' => ['required', 'string', 'max:4000']]);
        $this->change($request, $organization, $proposal, function (SeoPageProposal $record) use ($request, $data): void {
            abort_unless(in_array($record->status, ['published', 'superseded', 'reverted'], true), 409);
            $record->update(['outcome_evidence' => $data['outcome_evidence'], 'outcome_recorded_by' => $request->user()->id, 'outcome_recorded_at' => now()]);
        }, 'seo.proposal_outcome_recorded');

        return back()->with('status', 'Outcome evidence recorded.');
    }

    private function requireReviewer(Request $request, Organization $organization): void
    {
        $membership = $request->user()->activeOrganizations()->whereKey($organization->id)->firstOrFail();
        abort_unless($request->user()->isOrganizationSuperAdmin($organization->id) && ! $membership->pivot->clinic_id, 403);
    }

    private function change(Request $request, Organization $organization, int $id, callable $action, string $event): void
    {
        DB::transaction(function () use ($request, $organization, $id, $action, $event): void {
            Organization::whereKey($organization->id)->lockForUpdate()->firstOrFail();
            $record = SeoPageProposal::where('organization_id', $organization->id)->lockForUpdate()->findOrFail($id);
            $action($record);
            $this->audit($request, $record, $event);
        }, 3);
    }

    private function audit(Request $request, SeoPageProposal $record, string $action): void
    {
        SecurityAuditLog::create([
            'organization_id' => $record->organization_id,
            'actor_user_id' => $request->user()->id,
            'action' => $action,
            'subject_type' => 'SeoPageProposal',
            'subject_id' => (string) $record->id,
            'metadata' => ['page_key' => $record->page_key, 'status' => $record->status],
            'ip_address' => $request->ip(),
        ]);
    }
}
