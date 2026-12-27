<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use App\Models\Organization;
use App\Services\CmsResolver;

class AuthenticatedSessionController extends Controller
{
    public function create(Request $request): View
    {
        $organization = Organization::forWebsite($request->getHost());
        $resolved = app(CmsResolver::class)->resolve($organization);

        return view('auth.login', [
            'isPatientPortal' => $request->routeIs('patient.login'),
            'branding' => $resolved['branding'] ?? [],
            'clinic' => CmsResolver::merge(config('clinic', []), $resolved['site_data']['clinic'] ?? []),
            'siteCopy' => CmsResolver::merge(config('sitecopy', []), $resolved['site_data']['copy'] ?? []),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
        ]);
        $key = strtolower($credentials['email']).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['email' => 'Too many sign-in attempts. Try again in '.RateLimiter::availableIn($key).' seconds.']);
        }

        if (! Auth::attempt($credentials, false)) {
            RateLimiter::hit($key, 60);
            throw ValidationException::withMessages(['email' => 'These credentials do not match our records.']);
        }

        $request->session()->forget(['mfa_user', 'mfa_pending']);
        $request->session()->regenerate();
        $request->session()->put('password_hash_'.Auth::getDefaultDriver(),
            Auth::guard()->hashPasswordForCookie($request->user()->getAuthPassword()));
        RateLimiter::clear($key);

        $membership = $request->user()->activeOrganizations()->first();
        if (! $membership) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            throw ValidationException::withMessages(['email' => 'Your account is not active for a clinic organization.']);
        }

        if ($request->user()->must_change_password) {
            return redirect()->route('password.change.edit');
        }
        return self::dashboard($request);
    }

    public static function dashboard(Request $request): RedirectResponse
    {
        $membership = $request->user()->activeOrganizations()->firstOrFail();
        $roleKey = \App\Models\Role::whereKey($membership->pivot->role_id)->value('key');
        $dashboard = [
            'super-admin' => 'superadmin.dashboard',
            'doctor' => 'doctor.dashboard',
            'front-desk' => 'frontdesk.dashboard',
            'lead-executive' => 'lead.dashboard',
            'seo-executive' => 'seo.dashboard',
            'chartered-accountant' => 'accountant.dashboard',
            'patient' => 'patient.dashboard',
        ][$roleKey] ?? null;

        return $dashboard ? redirect()->route($dashboard) : redirect()->route('organization.dashboard', $membership->slug);
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
