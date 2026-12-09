<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePasswordIsSet
{
    /**
     * Block users who still have a pending first-time sign-in invite code until they set their own password.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->must_set_password && ! $request->routeIs('first-signin.*', 'logout')) {
            return redirect()
                ->route('first-signin.show', ['login' => $user->username])
                ->with('info', 'Please set your personal password before accessing TeamBoard.');
        }

        return $next($request);
    }
}

