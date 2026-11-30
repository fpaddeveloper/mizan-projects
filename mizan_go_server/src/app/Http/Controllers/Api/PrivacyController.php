<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Legal\PrivacyPolicy;
use Illuminate\Http\JsonResponse;

/** The privacy policy for the app; also before sign-in, so no token is needed. */
class PrivacyController extends Controller
{
    public function show(): JsonResponse
    {
        $policy = PrivacyPolicy::get();

        return response()->json([
            'en' => PrivacyPolicy::in('en', $policy),
            'id' => PrivacyPolicy::in('id', $policy),
            'updated_at' => $policy['updated_at']?->toIso8601String(),
            'url' => route('privacy.show'),
        ]);
    }
}
