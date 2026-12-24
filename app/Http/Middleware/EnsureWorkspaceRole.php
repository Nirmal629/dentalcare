<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureWorkspaceRole
{
    public function handle(Request $request, Closure $next, string $roleKey): Response
    {
        $membership = $request->user()?->activeOrganizations()->first();
        abort_unless($membership, 403);
        $role = \App\Models\Role::whereKey($membership->pivot->role_id)->first();
        abort_unless($role && in_array($role->key, explode('|', $roleKey), true), 403);
        app()->instance('currentOrganization', $membership);

        return $next($request);
    }
}
