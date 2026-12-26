<?php

namespace App\Http\Controllers;

use App\Models\AppointmentRequest;
use App\Models\Clinic;
use App\Models\Organization;
use App\Models\ClinicClosure;
use App\Models\DoctorAvailability;
use App\Services\CmsResolver;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PublicAppointmentRequestController extends Controller
{
    public function create(Organization $organization, Clinic $clinic): View
    {
        abort_unless($clinic->organization_id === $organization->id && $organization->status === 'active' && $clinic->status === 'active', 404);
        $resolved = app(CmsResolver::class)->resolve($organization);
        $pages = CmsResolver::merge(config('pages', []), $resolved['site_data']['pages'] ?? []);
        return view('appointments.request', [
            'organization' => $organization,
            'clinic' => $clinic,
            'services' => $pages['services'] ?? [],
            'branding' => $resolved['branding'] ?? [],
        ]);
    }

    public function store(Request $request, Organization $organization, Clinic $clinic): RedirectResponse
    {
        abort_unless($clinic->organization_id === $organization->id && $organization->status === 'active' && $clinic->status === 'active', 404);
        $data = $request->validate([
            'patient_name' => ['required', 'string', 'max:160'],
            'patient_email' => ['nullable', 'email', 'max:255'],
            'patient_phone' => ['required', 'string', 'max:32', 'regex:/^[0-9+() .-]{7,32}$/'],
            'service_key' => ['nullable', 'string', 'max:100'],
            'preferred_date' => ['required', 'date', 'after_or_equal:today', 'before_or_equal:+6 months'],
            'preferred_time' => ['required', 'date_format:H:i'],
            'contact_consent' => ['accepted'],
        ]);
        $resolved = app(CmsResolver::class)->resolve($organization);
        $pages = CmsResolver::merge(config('pages', []), $resolved['site_data']['pages'] ?? []);
        if (($data['service_key'] ?? null) && ! array_key_exists($data['service_key'], $pages['services'] ?? [])) {
            return back()->withErrors(['service_key' => 'Choose a service from the list.'])->withInput();
        }
        if (ClinicClosure::where('organization_id',$organization->id)->where('clinic_id',$clinic->id)->whereDate('closed_on',$data['preferred_date'])->exists()) {
            return back()->withErrors(['preferred_date' => 'The clinic is closed on that date.'])->withInput();
        }
        $slotHeld = AppointmentRequest::query()
            ->where('organization_id', $organization->id)
            ->where('clinic_id', $clinic->id)
            ->whereDate('preferred_date', $data['preferred_date'])
            ->where('preferred_time', $data['preferred_time'])
            ->whereIn('status', ['pending', 'confirmed', 'present'])
            ->exists();
        if ($slotHeld) {
            return back()->withErrors(['preferred_time' => 'That time is already requested. Please choose another available time.'])->withInput();
        }

        $booking = AppointmentRequest::create([
            'organization_id' => $organization->id,
            'clinic_id' => $clinic->id,
            'reference' => 'AR-'.Str::upper(Str::random(12)),
            'patient_name' => $data['patient_name'],
            'patient_email' => $data['patient_email'] ?? null,
            'patient_phone' => $data['patient_phone'],
            'service_key' => $data['service_key'] ?? null,
            'preferred_date' => $data['preferred_date'],
            'preferred_time' => $data['preferred_time'],
            'status' => 'pending',
            'contact_consent_at' => now(),
        ]);

        return redirect()->route('appointments.requested', [$organization->slug, $clinic->slug, $booking->reference]);
    }

    public function requested(Organization $organization, Clinic $clinic, string $reference): View
    {
        abort_unless($clinic->organization_id === $organization->id, 404);
        $booking = AppointmentRequest::where('organization_id', $organization->id)->where('clinic_id', $clinic->id)->where('reference', $reference)->firstOrFail();
        return view('appointments.requested', compact('organization', 'clinic', 'booking'));
    }

    public function slots(Request $request, Organization $organization, Clinic $clinic)
    {
        abort_unless($clinic->organization_id === $organization->id && $organization->status === 'active' && $clinic->status === 'active', 404);
        $date = $request->validate(['date'=>['required','date','after_or_equal:today','before_or_equal:+6 months']])['date'];
        if (ClinicClosure::where('clinic_id',$clinic->id)->whereDate('closed_on',$date)->exists()) return response()->json(['slots'=>[]]);
        $windows = DoctorAvailability::where('organization_id',$organization->id)->where('clinic_id',$clinic->id)->where('weekday',CarbonImmutable::parse($date)->dayOfWeek)->where('is_active',true)->get();
        $held = AppointmentRequest::where('clinic_id',$clinic->id)->whereDate('preferred_date',$date)->whereIn('status',['pending','confirmed','present'])->pluck('preferred_time')->map(fn($time)=>substr($time,0,5))->all();
        $slots=[];
        foreach($windows as $window){$cursor=CarbonImmutable::parse($date.' '.substr($window->starts_at,0,5));$end=CarbonImmutable::parse($date.' '.substr($window->ends_at,0,5));while($cursor->addMinutes(30)->lte($end)){ $value=$cursor->format('H:i'); if(!in_array($value,$held,true))$slots[$value]=true; $cursor=$cursor->addMinutes(30); }}
        return response()->json(['slots'=>array_keys($slots)]);
    }
}
