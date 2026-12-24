<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureWorkspaceRole
{
    public function handle(Request $request, Closure $next, string $roleKey): Response
    {
        $organization = $request->route('organization');
        $membership = $request->user()?->activeOrganizations()
            ->when($organization instanceof \App\Models\Organization, fn ($query) => $query->whereKey($organization->id))
            ->first();
        abort_unless($membership, 403);
        $role = \App\Models\Role::whereKey($membership->pivot->role_id)->where("organization_id", $membership->id)->first();
        abort_unless($role && in_array($role->key, explode('|', $roleKey), true), 403);
        app()->instance('currentOrganization', $membership);

        return $next($request);
    }
}
