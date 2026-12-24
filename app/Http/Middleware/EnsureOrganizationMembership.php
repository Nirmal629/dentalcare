<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureOrganizationMembership
{
    public function handle(Request $request, Closure $next): Response
    {
        $organization = $request->route('organization');
        $user = $request->user();

        abort_unless($user && $organization && $user->hasActiveMembershipIn((int) $organization->id), 404);

        app()->instance('currentOrganization', $organization);

        return $next($request);
    }
}
