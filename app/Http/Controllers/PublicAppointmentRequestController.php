<?php

namespace App\Http\Controllers;

use App\Models\AppointmentRequest;
use App\Models\Clinic;
use App\Models\Organization;
use App\Services\BookingSlots;
use App\Services\CmsResolver;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PublicAppointmentRequestController extends Controller
{
    public function create(Organization $organization, Clinic $clinic, BookingSlots $slots): View
    {
        abort_unless($clinic->organization_id === $organization->id && $organization->status === 'active' && $clinic->status === 'active', 404);
        $resolved = app(CmsResolver::class)->resolve($organization);
        $pages = CmsResolver::merge(config('pages', []), $resolved['site_data']['pages'] ?? []);
        return view('appointments.request', [
            'organization' => $organization,
            'clinic' => $clinic,
            'services' => $pages['services'] ?? [],
            'branding' => $resolved['branding'] ?? [],
            'dateBounds' => $slots->publicDateBounds($clinic),
            'doctors' => $organization->users()->join('roles', 'roles.id', '=', 'organization_user.role_id')
                ->where('roles.organization_id', $organization->id)->where('roles.key', 'doctor')
                ->where('organization_user.is_active', true)
                ->where(fn ($query) => $query->whereNull('organization_user.clinic_id')->orWhere('organization_user.clinic_id', $clinic->id))
                ->select('users.id', 'users.name')->orderBy('users.name')->get(),
        ]);
    }

    public function store(Request $request, Organization $organization, Clinic $clinic, BookingSlots $slots): RedirectResponse
    {
        abort_unless($clinic->organization_id === $organization->id && $organization->status === 'active' && $clinic->status === 'active', 404);
        [$minDate, $maxDate] = $slots->publicDateBounds($clinic);
        $data = $request->validate([
            'patient_name' => ['required', 'string', 'max:160'],
            'patient_email' => ['nullable', 'email', 'max:255'],
            'patient_phone' => ['required', 'string', 'max:32', 'regex:/^[0-9+() .-]{7,32}$/'],
            'service_key' => ['nullable', 'string', 'max:100'],
            'doctor_user_id' => ['required', 'integer'],
            'preferred_date' => ['required', 'date', 'after_or_equal:'.$minDate, 'before_or_equal:'.$maxDate],
            'preferred_time' => ['required', 'date_format:H:i'],
            'contact_consent' => ['accepted'],
        ]);
        $data['preferred_date'] = CarbonImmutable::parse($data['preferred_date'])->toDateString();
        $resolved = app(CmsResolver::class)->resolve($organization);
        $pages = CmsResolver::merge(config('pages', []), $resolved['site_data']['pages'] ?? []);
        if (($data['service_key'] ?? null) && ! array_key_exists($data['service_key'], $pages['services'] ?? [])) {
            return back()->withErrors(['service_key' => 'Choose a service from the list.'])->withInput();
        }
        $booking = DB::transaction(function () use ($organization, $clinic, $data, $slots) {
            Organization::whereKey($organization->id)->lockForUpdate()->firstOrFail();
            $lockedClinic = $organization->clinics()->lockForUpdate()->findOrFail($clinic->id);
            abort_unless($lockedClinic->status === 'active', 404);
            $this->validateDateBounds($data['preferred_date'], $lockedClinic, $slots, 'preferred_date');
            if (! in_array($data['preferred_time'], $slots->available($organization, $lockedClinic, $data['preferred_date'], (int) $data['doctor_user_id']), true)) {
                throw ValidationException::withMessages(['preferred_time' => 'That time is no longer available. Please choose an available time.']);
            }
            return AppointmentRequest::create([
                'organization_id' => $organization->id,
                'clinic_id' => $lockedClinic->id,
                'doctor_user_id' => $data['doctor_user_id'],
                'reference' => 'AR-'.Str::upper(Str::random(12)),
                'patient_name' => $data['patient_name'],
                'patient_email' => $data['patient_email'] ?? null,
                'patient_phone' => $data['patient_phone'],
                'service_key' => $data['service_key'] ?? null,
                'preferred_date' => $data['preferred_date'],
                'preferred_time' => $data['preferred_time'],
                'booking_duration_minutes' => $slots->duration($lockedClinic),
                'booking_timezone' => $slots->timezone($lockedClinic),
                'status' => 'pending',
                'contact_consent_at' => now(),
            ]);
        }, 3);

        return redirect()->route('appointments.requested', [$organization->slug, $clinic->slug, $booking->reference]);
    }

    public function requested(Organization $organization, Clinic $clinic, string $reference): View
    {
        abort_unless($clinic->organization_id === $organization->id, 404);
        $booking = AppointmentRequest::where('organization_id', $organization->id)->where('clinic_id', $clinic->id)->where('reference', $reference)->firstOrFail();
        return view('appointments.requested', compact('organization', 'clinic', 'booking'));
    }

    public function slots(Request $request, Organization $organization, Clinic $clinic, BookingSlots $slots)
    {
        abort_unless($clinic->organization_id === $organization->id && $organization->status === 'active' && $clinic->status === 'active', 404);
        $data = $request->validate(['date'=>['required','date'], 'doctor_user_id' => ['required', 'integer']]);
        $date = CarbonImmutable::parse($data['date'])->toDateString();
        $this->validateDateBounds($date, $clinic, $slots, 'date');
        return response()->json(['slots' => $slots->available($organization, $clinic, $date, (int) $data['doctor_user_id'])]);
    }

    private function validateDateBounds(string $date, Clinic $clinic, BookingSlots $slots, string $field): void
    {
        [$min, $max] = $slots->publicDateBounds($clinic);
        if ($date < $min || $date > $max) {
            throw ValidationException::withMessages([$field => "Choose a date between $min and $max."]);
        }
    }
}
