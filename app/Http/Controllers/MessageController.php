<?php

namespace App\Http\Controllers;

use App\Models\Clinic;
use App\Models\Organization;
use App\Services\IntegrationManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MessageController extends Controller
{
    public function index(Request $request, Organization $organization)
    {
        $membership = $organization->users()
            ->whereKey($request->user()->id)
            ->firstOrFail();
        $clinicId = $membership->pivot->clinic_id;
        $clinicPatientIds = DB::table('patients')
            ->select('id')
            ->where('organization_id', $organization->id)
            ->where('clinic_id', $clinicId);

        $preferences = DB::table('message_preferences')
            ->where('organization_id', $organization->id)
            ->when($clinicId, fn ($query) => $query->whereIn('patient_id', $clinicPatientIds))
            ->orderByDesc('id')
            ->paginate(50, ['*'], 'preferences_page');

        $templates = DB::table('message_templates')
            ->where('organization_id', $organization->id)
            ->orderBy('key')
            ->get();

        $deliveries = DB::table('message_outbox as outbox')
            ->join('message_preferences as preference', function ($join): void {
                $join->on('preference.id', '=', 'outbox.preference_id')
                    ->on('preference.organization_id', '=', 'outbox.organization_id');
            })
            ->where('outbox.organization_id', $organization->id)
            ->when($clinicId, fn ($query) => $query->whereIn('preference.patient_id', $clinicPatientIds))
            ->orderByDesc('outbox.id')
            ->paginate(50, [
                'outbox.*',
                'preference.name',
                'preference.destination',
            ], 'deliveries_page');

        return view('organization.messages', [
            'organization' => $organization,
            'prefs' => $preferences,
            'templates' => $templates,
            'deliveries' => $deliveries,
        ]);
    }

    public function template(Request $request, Organization $organization)
    {
        $validated = $request->validate([
            'key' => ['required', 'string', 'max:60', 'regex:/^[a-z0-9_-]+$/'],
            'subject' => ['required', 'string', 'max:200'],
            'body' => ['required', 'string', 'max:5000'],
        ]);

        DB::table('message_templates')->updateOrInsert(
            ['organization_id' => $organization->id, 'key' => $validated['key']],
            [
                'subject' => $validated['subject'],
                'body' => $validated['body'],
                'approved' => true,
                'updated_at' => now(),
                'created_at' => now(),
            ],
        );

        return back()->with('status', 'Approved template saved.');
    }

    public function queue(Request $request, Organization $organization, int $template, IntegrationManager $integrations)
    {
        $template = DB::table('message_templates')
            ->where('organization_id', $organization->id)
            ->where('id', $template)
            ->where('approved', true)
            ->first();

        abort_unless($template, 404);

        $membership = $organization->users()
            ->whereKey($request->user()->id)
            ->firstOrFail();
        $clinicId = $membership->pivot->clinic_id;
        $patientIds = DB::table('patients')
            ->select('id')
            ->where('organization_id', $organization->id)
            ->where('clinic_id', $clinicId);
        $recipients = DB::table('message_preferences')
            ->where('organization_id', $organization->id)
            ->whereNotNull('consented_at')
            ->whereNull('opted_out_at')
            ->when($clinicId, fn ($query) => $query->whereIn('patient_id', $patientIds));

        $queued = 0;
        $skipped = 0;
        $availability = [];

        $recipients->chunkById(500, function ($rows) use ($organization, $template, $integrations, &$queued, &$skipped, &$availability): void {
            $patientIds = collect($rows)->pluck('patient_id')->filter()->unique()->values();
            $patientClinics = $patientIds->isEmpty()
                ? collect()
                : DB::table('patients')
                    ->where('organization_id', $organization->id)
                    ->whereIn('id', $patientIds)
                    ->pluck('clinic_id', 'id');
            $clinics = $patientClinics->isEmpty()
                ? collect()
                : Clinic::query()
                    ->where('organization_id', $organization->id)
                    ->whereIn('id', $patientClinics->values()->unique())
                    ->get()
                    ->keyBy('id');

            foreach ($rows as $recipient) {
                $integrationKey = match ($recipient->channel) {
                    'email' => 'email',
                    'sms' => 'sms',
                    'whatsapp' => 'whatsapp',
                    default => null,
                };

                if (! $integrationKey || ($recipient->patient_id && ! $patientClinics->has($recipient->patient_id))) {
                    $skipped++;
                    continue;
                }

                $clinic = $recipient->patient_id
                    ? $clinics->get($patientClinics->get($recipient->patient_id))
                    : null;

                if ($recipient->patient_id && (! $clinic || $clinic->status !== 'active')) {
                    $skipped++;
                    continue;
                }

                $availabilityKey = $integrationKey.':'.($clinic?->id ?? 'organization');
                if (! array_key_exists($availabilityKey, $availability)) {
                    $availability[$availabilityKey] = $integrations->simulationEnabledFor($organization, $integrationKey, $clinic);
                }

                if (! $availability[$availabilityKey]) {
                    $skipped++;
                    continue;
                }

                $queued += DB::table('message_outbox')->insertOrIgnore([
                    'organization_id' => $organization->id,
                    'preference_id' => $recipient->id,
                    'template_id' => $template->id,
                    'status' => 'queued',
                    'queued_at' => now(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        });

        return back()->with('status', "{$queued} recipient(s) queued for simulated delivery; {$skipped} skipped. No external messages were sent.");
    }

    public function unsubscribe(string $token)
    {
        $updated = DB::table('message_preferences')
            ->where('unsubscribe_token', $token)
            ->whereNull('opted_out_at')
            ->update(['opted_out_at' => now(), 'updated_at' => now()]);

        abort_unless($updated, 404);

        return response('You have been unsubscribed.', 200);
    }
}
