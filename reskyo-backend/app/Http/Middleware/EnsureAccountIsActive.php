<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Rejects tokens belonging to deactivated accounts, even if the token was
 * issued before the account was disabled (Chapter II 2.6.2).
 */
class EnsureAccountIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->is_active) {
            return response()->json([
                'message' => 'This account has been deactivated. Contact the CDRRMO.',
            ], 403);
        }

        return $next($request);
    }
}
