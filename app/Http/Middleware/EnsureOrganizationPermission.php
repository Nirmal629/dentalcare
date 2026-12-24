<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureOrganizationPermission
{
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        $organization = $request->route('organization');
        abort_unless($request->user()?->hasPermissionInOrganization($permission, (int) $organization?->id), 403);

        return $next($request);
    }
}
