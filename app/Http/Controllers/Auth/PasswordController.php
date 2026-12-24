<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class PasswordController extends Controller
{
    public function edit(): View
    {
        return view('auth.change-password');
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:12', 'confirmed', 'different:current_password'],
        ]);
        $request->user()->forceFill(['password' => Hash::make($data['password']), 'must_change_password' => false])->save();
        $request->session()->regenerate();

        $organization = $request->user()->activeOrganizations()->firstOrFail();
        $roleKey = \App\Models\Role::whereKey($organization->pivot->role_id)->value('key');
        $route = ['super-admin' => 'superadmin.dashboard', 'doctor' => 'doctor.dashboard', 'front-desk' => 'frontdesk.dashboard', 'lead-executive' => 'lead.dashboard', 'seo-executive' => 'seo.dashboard', 'chartered-accountant' => 'accountant.dashboard', 'patient' => 'patient.dashboard'][$roleKey] ?? 'organization.dashboard';
        return $route === 'organization.dashboard'
            ? redirect()->route($route, $organization->slug)->with('status', 'Password updated.')
            : redirect()->route($route)->with('status', 'Password updated.');
    }
}
