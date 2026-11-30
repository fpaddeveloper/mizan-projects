<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Texts\AppTexts;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The app's texts set in the admin, per language; also before sign-in, so no token is needed.
 * With ?version= of what the app has, only {"version", "unchanged": true} comes back when nothing changed.
 */
class AppTextsController extends Controller
{
    public function show(Request $request, AppTexts $texts): JsonResponse
    {
        $all = $texts->forApp();
        if ($request->query('version') === $all['version']) {
            return response()->json(['version' => $all['version'], 'unchanged' => true]);
        }

        return response()->json($all);
    }
}
