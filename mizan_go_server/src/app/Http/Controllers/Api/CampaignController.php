<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Campaign;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Campaigns running now for the signed-in user: a popup when the app opens and banners on Home. */
class CampaignController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $campaigns = Campaign::live()
            ->orderByDesc('priority')
            ->orderByDesc('id')
            ->get()
            ->filter(fn (Campaign $c) => $c->audienceOf()->includes($user));

        return response()->json([
            'data' => $campaigns->values()->map(fn (Campaign $c) => [
                'id' => $c->id,
                'version' => $c->version,
                'priority' => $c->priority,
                'start_at' => $c->starts_at->toIso8601String(),
                'end_at' => $c->ends_at->toIso8601String(),
                'bg_color' => $c->bg_color,
                'alt_text' => $c->alt_text,
                'popup_url' => Campaign::imagePath($c->popup_path),
                'banner_url' => Campaign::imagePath($c->banner_path),
                'cta_label' => $c->cta_label,
                'target' => $c->target,
                'target_id' => $c->target_id !== null ? (int) $c->target_id : null,
                // Cleaned HTML with its {names} filled in for target "page"; the website for target "link"
                'body' => $c->target === 'page' ? $c->filledBody() : null,
                'link_url' => $c->target === 'link' ? $c->link_url : null,
            ]),
        ]);
    }
}
