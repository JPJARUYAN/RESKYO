<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureCdrrmoPersonnel
{
    /**
     * Restrict the admin dashboard to logged-in CDRRMO personnel.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user?->isCdrrmoPersonnel() || ! $user->is_active) {
            abort(403, 'The admin dashboard is restricted to active CDRRMO personnel.');
        }

        return $next($request);
    }
}
