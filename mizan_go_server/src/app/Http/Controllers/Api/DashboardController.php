<?php

namespace App\Http\Controllers\Api;

use App\Activity\ActivityEvent;
use App\Dashboard\DashboardMaintenance;
use App\Dashboard\DashboardService;
use App\Dashboard\ReportPhotos;
use App\Dashboard\ReportReason;
use App\Http\Controllers\Controller;
use App\Images\InvalidImage;
use App\Models\ActivityLog;
use App\Models\DashboardReport;
use App\Models\DashboardView;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

/** Looker Studio dashboards for the app (URLs already filtered for the user's profile). */
class DashboardController extends Controller
{
    public function __construct(private DashboardService $dashboards) {}

    public function mine(Request $request): JsonResponse
    {
        return response()->json($this->dashboards->forUser($request->user()));
    }

    /** Category tiles above the list: icon and color keys from the app's Rive file, and how many dashboards each has. */
    public function categories(Request $request): JsonResponse
    {
        return response()->json($this->dashboards->categoriesForUser($request->user()));
    }

    public function url(Request $request, int $id): JsonResponse
    {
        $selections = $request->input('selections', []);
        $selections = is_array($selections) ? array_map('strval', $selections) : [];

        return response()->json($this->dashboards->urlForUser($request->user(), $id, $selections));
    }

    /** The app opened this dashboard; used for the admin's activity page and the morning reminder. */
    public function view(Request $request, int $id): Response
    {
        $dashboard = $this->dashboards->visibleTo($request->user(), $id);
        if ($dashboard === null) {
            abort(404);
        }

        DashboardView::create(['user_id' => $request->user()->id, 'dashboard_id' => $id, 'viewed_at' => now()]);
        ActivityLog::record(ActivityEvent::DashboardOpened, $request->user(), $request, [
            'channel' => 'mizan-mobile', 'dashboard_id' => $id, 'subject' => $dashboard->title,
        ]);

        return response()->noContent();
    }

    /**
     * A problem report, optionally with a screenshot (same limits and cleaning as a chat photo). Admins see it under
     * Dashboards > Reports, the dashboard's maintainers on their Home.
     */
    public function report(Request $request, int $id, ReportPhotos $photos, DashboardMaintenance $maintenance): JsonResponse
    {
        $dashboard = $this->dashboards->visibleTo($request->user(), $id);
        if ($dashboard === null) {
            abort(404);
        }

        $data = $request->validate([
            'reason' => ['required', Rule::enum(ReportReason::class)],
            'note' => ['nullable', 'string', 'max:500'],
            'selections' => ['nullable', 'array', 'max:20'],
            'selections.*' => ['nullable', 'string', 'max:100'],
            'image' => ['nullable', 'file', 'max:'.config('images.max_kb'), 'mimetypes:image/jpeg,image/png,image/webp'],
        ]);

        // Cleaned before anything is saved, so a bad file leaves no report behind
        try {
            $photo = $request->hasFile('image') ? $photos->prepare($request->file('image')) : null;
        } catch (InvalidImage $e) {
            throw ValidationException::withMessages(['image' => $e->getMessage()]);
        }

        try {
            $report = DB::transaction(function () use ($request, $dashboard, $data, $photo, $photos) {
                $report = DashboardReport::create([
                    'dashboard_id' => $dashboard->id,
                    'user_id' => $request->user()->id,
                    'reason' => $data['reason'],
                    'note' => isset($data['note']) ? trim($data['note']) ?: null : null,
                    'selections' => $data['selections'] ?? null,
                ]);
                if ($photo) {
                    $photos->store($report, $photo);
                }

                return $report;
            });
        } catch (Throwable $e) {
            if ($photo) {
                $photos->discard($photo);
            }
            throw $e;
        }

        $maintenance->reported($report);

        ActivityLog::record(ActivityEvent::DashboardReported, $request->user(), $request, [
            'channel' => 'mizan-mobile', 'dashboard_id' => $id, 'subject' => $dashboard->title,
            'details' => ['reason' => $report->reason instanceof \BackedEnum ? $report->reason->value : $report->reason],
        ]);

        return response()->json(['id' => $report->id, 'has_photo' => $photo !== null], 201);
    }
}
