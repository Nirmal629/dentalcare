<?php

namespace App\Http\Controllers;

use App\Models\Clinic;
use App\Models\Lead;
use App\Models\Organization;
use App\Models\Role;
use App\Models\SecurityAuditLog;
use App\Models\User;
use App\Notifications\WebsiteLeadReceived;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class PublicLeadController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'clinic_id' => ['required', 'integer'],
            'full_name' => ['required', 'string', 'max:160'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:32', 'regex:/^[0-9+() .-]{7,32}$/'],
            'message' => ['required', 'string', 'max:4000'],
            'contact_consent' => ['accepted'],
            'company' => ['nullable', 'size:0'],
        ]);
        $organization = $this->websiteOrganization($request);
        abort_unless($organization, 404);
        $clinic = Clinic::query()->whereKey($data['clinic_id'])->where('organization_id', $organization->id)->where('status', 'active')->firstOrFail();

        $lead = DB::transaction(function () use ($request, $organization, $clinic, $data): Lead {
            $lead = Lead::create([
                'organization_id' => $organization->id,
                'clinic_id' => $clinic->id,
                'reference' => 'LD-'.Str::upper(Str::random(12)),
                'full_name' => trim($data['full_name']),
                'email' => isset($data['email']) ? strtolower(trim($data['email'])) : null,
                'phone' => trim($data['phone']),
                'message' => trim($data['message']),
                'source' => 'website',
                'source_url' => $this->sourceUrl($request),
                'contact_consent_at' => now(),
                'status' => 'new',
            ]);
            SecurityAuditLog::create([
                'organization_id' => $organization->id,
                'actor_user_id' => null,
                'action' => 'lead.website_enquiry_received',
                'subject_type' => 'Lead',
                'subject_id' => (string) $lead->id,
                'metadata' => ['reference' => $lead->reference, 'source' => $lead->source],
                'ip_address' => $request->ip(),
            ]);

            DB::afterCommit(function () use ($organization, $lead): void {
                $recipients = User::query()
                    ->join('organization_user', 'organization_user.user_id', '=', 'users.id')
                    ->join('roles', 'roles.id', '=', 'organization_user.role_id')
                    ->where('organization_user.organization_id', $organization->id)
                    ->where('organization_user.is_active', true)
                    ->where('roles.organization_id', $organization->id)
                    ->whereIn('roles.key', ['lead-executive', 'super-admin'])
                    ->select('users.*')->get();
                Notification::send($recipients, new WebsiteLeadReceived($lead));
            });

            return $lead;
        });

        return redirect()->route('contact')->with('lead_received', 'Thank you. Your enquiry was sent to the selected clinic team. Reference '.$lead->reference.'.');
    }

    private function sourceUrl(Request $request): string
    {
        $referer = $request->headers->get('referer');
        $parts = $referer ? parse_url($referer) : false;
        if (is_array($parts) && isset($parts['host']) && strcasecmp($parts['host'], $request->getHost()) === 0) {
            parse_str($parts['query'] ?? '', $query);
            $tracking = collect($query)->only(['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content', 'gclid', 'fbclid'])
                ->filter(fn ($value) => is_string($value) || is_numeric($value))
                ->map(fn ($value) => Str::limit(trim((string) $value), 200, ''))
                ->all();
            $path = $parts['path'] ?? '/';
            return Str::limit($path.($tracking ? '?'.http_build_query($tracking) : ''), 2048, '');
        }

        return Str::limit($request->getPathInfo(), 2048, '');
    }

    private function websiteOrganization(Request $request): ?Organization
    {
        if (! Schema::hasTable('organizations')) return null;
        $organizations = Organization::where('status', 'active')->get();
        $tenant = $organizations->first(fn (Organization $organization) => in_array($request->getHost(), data_get($organization->settings, 'website_domains', []), true));
        return $tenant ?: ($organizations->count() === 1 ? $organizations->first() : null);
    }
}
