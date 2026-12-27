<?php

namespace App\Http\Controllers;

use App\Models\ClinicContent;
use App\Models\Organization;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CmsRevisionController extends Controller
{
    public function rollback(Request $request, Organization $organization, int $revision)
    {
        $record = DB::table('clinic_content_revisions')->join('clinic_content', 'clinic_content.id', '=', 'clinic_content_revisions.clinic_content_id')->where('clinic_content.organization_id', $organization->id)->where('clinic_content_revisions.id', $revision)->select('clinic_content.id', 'clinic_content_revisions.content as revision_content', 'clinic_content_revisions.status as revision_status')->firstOrFail();
        if (in_array(ClinicContent::findOrFail($record->id)->content_key, ['site.logo', 'site.favicon', 'site.icon_192', 'site.apple_touch_icon', 'site.shortcut_icon'], true)) {
            abort_unless($request->user()->isOrganizationSuperAdmin($organization->id), 403);
        } ClinicContent::whereKey($record->id)->update(['content' => $record->revision_content, 'status' => $record->revision_status, 'updated_by' => $request->user()->id, 'updated_at' => now()]);

        return back()->with('status', 'Content revision restored.');
    }

    public function publishTheme(Request $request, Organization $organization)
    {
        $themes = ClinicContent::where('organization_id', $organization->id)->where('content_key', 'like', 'theme.%')->where('status', 'draft')->get();
        abort_if($themes->isEmpty(), 422, 'No draft theme changes to publish.');
        DB::transaction(function () use ($themes, $request) {
            foreach ($themes as $theme) {
                $theme->update(['status' => 'published', 'updated_by' => $request->user()->id]);
                $theme->revisions()->create(['content' => $theme->content, 'status' => 'published', 'created_by' => $request->user()->id]);
            }
        });

        return back()->with('status','Draft theme published.');
    }
}
