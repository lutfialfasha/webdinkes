<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireRole
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user('web');
        $internalRoles = array_keys(config('roles.internal', []));

        if (
            $user === null
            || ! in_array($user->role, $internalRoles, true)
            || ! in_array($user->role, $roles, true)
        ) {
            abort(403);
        }

        return $next($request);
    }
}
