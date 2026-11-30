<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\LoginScreen\LoginScreen;
use Illuminate\Http\JsonResponse;

/** Themes and banners of the app's login screen; asked before sign-in, so no token. */
class LoginScreenController extends Controller
{
    public function show(LoginScreen $screen): JsonResponse
    {
        return response()->json(['data' => $screen->payload()]);
    }
}
