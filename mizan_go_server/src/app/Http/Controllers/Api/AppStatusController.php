<?php

namespace App\Http\Controllers\Api;

use App\AppGate\AppGate;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AppStatusController extends Controller
{
    /**
     * Asked by the app before sign-in and whenever it comes back to the front. No token needed;
     * with one, admins are let through during maintenance.
     */
    public function show(Request $request, AppGate $gate): JsonResponse
    {
        return response()->json($gate->status(
            $request->query('platform', $request->header('X-App-Platform')),
            $request->query('version', $request->header('X-App-Version')),
            $request->bearerToken() ? Auth::guard('api')->user() : null,
        ));
    }
}
