<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    /**
     * Allow the request when the user's role slug matches one of the given roles.
     *
     * Usage: ->middleware('role:admin,editor')
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user || $user->role === null) {
            abort(403, 'You do not have permission to perform this action.');
        }

        if (in_array($user->role->slug, $roles, true)) {
            return $next($request);
        }

        abort(403, 'You do not have permission to perform this action.');
    }
}
