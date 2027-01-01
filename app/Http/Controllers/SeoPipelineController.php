<?php

namespace App\Http\Controllers;

use App\Models\Organization;
use App\Models\SecurityAuditLog;
use App\Models\SeoPageProposal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SeoPipelineController
{
    public function index(Organization $organization)
    {
        $tab = request()->query('tab', 'pages');
        if (! in_array($tab, ['pages', 'keywords', 'signals'], true)) {
            $tab = 'pages';
        }
        $member = request()->user()->activeOrganizations()->whereKey($organization->id)->firstOrFail();

        return view('organization.seo', [
            'organization' => $organization,
            'tab' => $tab,
            'proposals' => SeoPageProposal::where('organization_id', $organization->id)->with('author')->latest('updated_at')->paginate(20, ['*'], 'proposals')->withQueryString(),
            'keywords' => DB::table('seo_keywords')->where('organization_id', $organization->id)->latest()->paginate(20, ['*'], 'keywords')->withQueryString(),
            'signals' => DB::table('seo_competitor_signals')->where('organization_id', $organization->id)->latest()->paginate(20, ['*'], 'signals')->withQueryString(),
            'pageLabels' => SeoPageProposal::PAGE_LABELS,
            'canPropose' => request()->user()->hasPermissionInOrganization('seo.propose', $organization->id),
            'canReview' => ! $member->pivot->clinic_id && request()->user()->isOrganizationSuperAdmin($organization->id),
        ]);
    }

    public function keyword(Request $request, Organization $organization)
    {
        $request->merge(['keyword' => trim((string) $request->input('keyword'))]);
        $data = $request->validate(['keyword' => ['required', 'string', 'max:180', Rule::unique('seo_keywords', 'keyword')->where('organization_id', $organization->id)], 'page' => 'nullable|url|max:2048', 'notes' => 'nullable|string|max:2000']);
        DB::transaction(function () use ($request, $organization, $data) {
            $id = DB::table('seo_keywords')->insertGetId(['organization_id' => $organization->id, 'keyword' => $data['keyword'], 'page' => $data['page'] ?? null, 'notes' => $data['notes'] ?? null, 'created_by' => $request->user()->id, 'created_at' => now(), 'updated_at' => now()]);
            $this->audit($request, $organization, $id, 'seo.keyword_added', $data['keyword']);
        });

        return back()->with('status', 'Keyword added.');
    }

    public function signal(Request $request, Organization $organization)
    {
        $data = $request->validate(['competitor' => 'required|string|max:180', 'signal' => 'required|string|max:100', 'evidence' => 'required|string|max:4000', 'action' => 'nullable|string|max:200']);
        DB::transaction(function () use ($request, $organization, $data): void {
            $id = DB::table('seo_competitor_signals')->insertGetId($data + ['organization_id' => $organization->id, 'created_by' => $request->user()->id, 'created_at' => now(), 'updated_at' => now()]);
            $this->audit($request, $organization, $id, 'seo.signal_recorded', $data['competitor']);
        });

        return back()->with('status', 'Competitor signal recorded for review.');
    }

    public function updateKeyword(Request $request, Organization $organization, int $keyword)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['planned', 'in_progress', 'implemented', 'paused'])],
            'page' => ['nullable', 'url', 'max:2048'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
        DB::transaction(function () use ($request, $organization, $keyword, $data): void {
            $row = DB::table('seo_keywords')->where('organization_id', $organization->id)->where('id', $keyword)->lockForUpdate()->firstOrFail();
            DB::table('seo_keywords')->where('id', $row->id)->update($data + ['updated_at' => now()]);
            $this->audit($request, $organization, $keyword, 'seo.keyword_updated', $data['status']);
        });

        return back()->with('status', 'Keyword work updated.');
    }

    public function review(Request $request, Organization $organization, int $signal)
    {
        $data = $request->validate(['status' => 'required|in:new,reviewed,action_planned,closed', 'action' => 'nullable|string|max:200']);
        DB::transaction(function () use ($request, $organization, $signal, $data): void {
            $row = DB::table('seo_competitor_signals')->where('organization_id', $organization->id)->where('id', $signal)->lockForUpdate()->first();
            abort_unless($row, 404);
            DB::table('seo_competitor_signals')->where('organization_id', $organization->id)->where('id', $row->id)->update($data + ['updated_at' => now()]);
            $this->audit($request, $organization, $row->id, 'seo.signal_reviewed', $data['status']);
        });

        return back()->with('status', 'SEO signal status updated.');
    }

    private function audit(Request $request, Organization $organization, int $id, string $action, string $value): void
    {
        SecurityAuditLog::create(['organization_id' => $organization->id, 'actor_user_id' => $request->user()->id, 'action' => $action, 'subject_type' => str_starts_with($action, 'seo.keyword_') ? 'SeoKeyword' : 'SeoCompetitorSignal', 'subject_id' => (string) $id, 'metadata' => ['value' => $value], 'ip_address' => $request->ip()]);
    }
}
