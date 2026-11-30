<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Push\Reminders;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** The daily reminders an iPhone books as local notifications for the next week. */
class ReminderController extends Controller
{
    public function index(Request $request, Reminders $reminders): JsonResponse
    {
        return response()->json(['data' => $reminders->forUser($request->user(), now())]);
    }
}
