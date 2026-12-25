<?php

namespace App\Http\Controllers;

use App\Models\AppointmentRequest;
use App\Models\Clinic;
use App\Models\Organization;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PublicAppointmentRequestController extends Controller
{
    public function create(Organization $organization, Clinic $clinic): View
    {
        abort_unless($clinic->organization_id === $organization->id && $organization->status === 'active' && $clinic->status === 'active', 404);
        return view('appointments.request', ['organization' => $organization, 'clinic' => $clinic, 'services' => config('pages.services', [])]);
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
        if (($data['service_key'] ?? null) && ! array_key_exists($data['service_key'], config('pages.services', []))) {
            return back()->withErrors(['service_key' => 'Choose a service from the list.'])->withInput();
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
}
