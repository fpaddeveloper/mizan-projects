<?php

namespace App\Http\Controllers;

use App\Legal\PrivacyPolicy;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** The privacy policy on the web, for the app stores and anyone without the app. ?lang=en for English. */
class PrivacyPageController extends Controller
{
    public function __invoke(Request $request): View
    {
        $lang = $request->query('lang') === 'en' ? 'en' : 'id';
        $policy = PrivacyPolicy::get();

        return view('privacy', [
            'lang' => $lang,
            'body' => PrivacyPolicy::in($lang, $policy),
            'updatedAt' => $policy['updated_at']?->timezone(config('push.timezone')),
        ]);
    }
}
