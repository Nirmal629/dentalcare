<?php

namespace App\Http\Controllers;

use App\Models\Organization;
use App\Models\SecurityAuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class WebsiteAnalyticsController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'event_id' => 'required|uuid',
            'kind' => 'required|in:view,click',
            'consent' => 'accepted',
        ]);
        $tenant = Organization::forWebsite($request->getHost());
        abort_unless($tenant, 404);
        $now = now($tenant->settings['analytics_timezone'] ?? config('app.timezone'));
        $page = $request->query('page');
        abort_unless(is_string($page) && strlen($page) <= 160, 422);
        DB::table('website_events')->upsert([[
            'organization_id' => $tenant->id,
            'event_id' => $data['event_id'],
            'kind' => $data['kind'],
            'page' => $page,
            'day' => $now->toDateString(),
            'visitor' => hash_hmac('sha256', $tenant->id.'|'.$now->format('Y-m').'|'.$request->session()->getId(), config('app.key')),
        ]], ['organization_id', 'event_id'], ['event_id']);

        return response()->noContent();
    }

    public function update(Request $request)
    {
        $tenant = app('currentOrganization');
        abort_if($tenant->pivot->clinic_id, 403);
        $data = $request->validate(['drop_threshold' => 'required|integer|min:1|max:100', 'analytics_timezone' => 'required|timezone']);
        DB::transaction(function () use ($request, $tenant, $data) {
            $locked = Organization::whereKey($tenant->id)->lockForUpdate()->firstOrFail();
            $locked->update(['settings' => array_replace($locked->settings ?? [], $data)]);
            SecurityAuditLog::create([
                'organization_id' => $locked->id, 'actor_user_id' => $request->user()->id,
                'action' => 'analytics.updated', 'subject_type' => 'Organization', 'subject_id' => (string) $locked->id,
                'metadata' => $data, 'ip_address' => $request->ip(),
            ]);
        });

        return back()->with('analytics_saved', true);
    }
}
