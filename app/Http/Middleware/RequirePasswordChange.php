<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequirePasswordChange
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $enrolled = $user->mfa_secret !== null;
        $passwordFirst = $user->must_change_password && ! $enrolled;
        if ($passwordFirst && ! $request->routeIs('password.change.*')) {
            return redirect()->route('password.change.edit');
        }

        if (! $passwordFirst && ! $request->routeIs('mfa.show', 'mfa.verify')
            && $request->session()->get('mfa_user') !== $user->id) {
            $required = $enrolled || ((app()->isProduction() || config('auth.staff_mfa'))
                && $user->activeOrganizations()->join('roles', 'roles.id', '=', 'organization_user.role_id')
                    ->where('roles.key', '!=', 'patient')->exists());
            if ($required) {
                if ($request->expectsJson()) abort(403, 'Two-factor verification required.');

                return redirect()->route('mfa.show');
            }
        }

        if ($user->must_change_password && ! $request->routeIs('password.change.*', 'mfa.show', 'mfa.verify')) {
            return redirect()->route('password.change.edit');
        }

        return $next($request);
    }
}