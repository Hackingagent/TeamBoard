<?php

namespace App\Http\Middleware;

use App\Models\ActivityLog;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    /**
     * Restrict access to authenticated users who possess at least one of the allowed role slugs.
     *
     * Usage: ->middleware('role:admin,hr')
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        $user->loadMissing('roles');

        if ($roles !== [] && ! $user->hasAnyRole($roles)) {
            ActivityLog::record(
                'security.access_denied',
                "{$user->name} ({$user->username}) attempted unauthorized access to {$request->method()} /{$request->path()} (required roles: ".implode(', ', $roles).').',
                $user,
                ['path' => $request->path(), 'required_roles' => $roles]
            );

            abort(403, 'You do not have the required role to perform this action.');
        }

        return $next($request);
    }
}

