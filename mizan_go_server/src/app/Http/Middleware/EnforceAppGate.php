<?php

namespace App\Http\Middleware;

use App\AppGate\AppGate;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Refuses API calls while the app is locked, so an app that is already open stops too.
 * The app sends X-App-Platform and X-App-Version on every call; without them only maintenance applies.
 */
class EnforceAppGate
{
    public function __construct(private AppGate $gate) {}

    public function handle(Request $request, Closure $next): Response
    {
        $status = $this->gate->status($request->header('X-App-Platform'), $request->header('X-App-Version'), $request->user());

        if (! $status['locked']) {
            return $next($request);
        }

        $code = $status['reason'];
        $http = $code === 'maintenance' ? 503 : 426;

        return response()->json([
            'type' => 'about:blank',
            'title' => Response::$statusTexts[$http],
            'status' => $http,
            'detail' => $code === 'maintenance'
                ? ($status['maintenance']['message'] ?: 'MIZAN is under maintenance. Please try again later.')
                : 'Please update MIZAN to keep using it.',
            'code' => $code,
            'app' => $status,
        ], $http, ['Content-Type' => 'application/problem+json']);
    }
}
