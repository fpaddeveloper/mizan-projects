<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * A Google sign-up not approved yet can only see itself, fill in its profile and receive
 * notifications; everything else answers 403 with code signup_required.
 */
class EnforceSignup
{
    private const OPEN = ['api/me', 'api/me/*', 'api/signup', 'api/religions', 'api/devices', 'api/notifications', 'api/notifications/*'];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user?->isLocked() && ! $request->is(...self::OPEN)) {
            return response()->json([
                'code' => 'signup_required',
                'signup_status' => $user->signup_status->value,
                'message' => $user->signup_status->message(),
            ], 403);
        }

        return $next($request);
    }
}
