<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Chapter II 2.2.2.3 / 2.5.3.1: a volunteer responder cannot use responder
 * functions until the CDRRMO has approved their profile. CDRRMO field
 * responders use the same gate; their profiles are approved on creation.
 */
class EnsureApprovedResponder
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user?->isResponder()) {
            return $next($request);
        }

        $responder = $user->volunteerResponder;

        if (! $responder) {
            return response()->json([
                'message' => 'No responder profile for this account.',
            ], 403);
        }

        if (! $responder->is_approved) {
            return response()->json([
                'message' => 'Your responder account is pending CDRRMO approval.',
            ], 403);
        }

        return $next($request);
    }
}
