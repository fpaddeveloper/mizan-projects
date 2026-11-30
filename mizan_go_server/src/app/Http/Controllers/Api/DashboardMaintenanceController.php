<?php

namespace App\Http\Controllers\Api;

use App\Dashboard\DashboardMaintenance;
use App\Dashboard\ReportPhotos;
use App\Http\Controllers\Controller;
use App\Models\Dashboard;
use App\Models\DashboardMaintenanceLog;
use App\Models\DashboardReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Throwable;

/**
 * The app's maintenance page: dashboards delegated to this user, which they take down and bring back with Finish, and
 * the reports users sent about them (every report, for the helpdesk).
 */
class DashboardMaintenanceController extends Controller
{
    public function __construct(private DashboardMaintenance $maintenance) {}

    /** No dashboards and not the helpdesk = nothing to do here (the app hides the maintenance card). */
    public function index(Request $request): JsonResponse
    {
        return response()->json($this->maintenance->forMaintainer($request->user()));
    }

    public function finish(Request $request, int $id): JsonResponse
    {
        $dashboard = $this->dashboard($request, $id);
        // opened = shown to users again; checked = waits for its other maintainers; null = it wasn't down
        $result = $this->maintenance->finish($dashboard, $request->user(), DashboardMaintenanceLog::SOURCE_APP);

        return response()->json(['result' => $result] + $this->maintenance->forMaintainer($request->user()));
    }

    public function finishAll(Request $request): JsonResponse
    {
        $count = $this->maintenance->finishAll($request->user());

        return response()->json(['finished' => $count] + $this->maintenance->forMaintainer($request->user()));
    }

    public function takedown(Request $request, int $id): JsonResponse
    {
        $data = $request->validate(['note' => ['nullable', 'string', 'max:300']]);
        $dashboard = $this->dashboard($request, $id);
        $this->maintenance->takedown($dashboard, $request->user(), DashboardMaintenanceLog::SOURCE_APP, $data['note'] ?? null);

        return response()->json($this->maintenance->forMaintainer($request->user()));
    }

    /** Takes the reported dashboard down; the report closes when it comes back. */
    public function takedownForReport(Request $request, int $id): JsonResponse
    {
        $data = $request->validate(['note' => ['nullable', 'string', 'max:300']]);
        $report = $this->report($request, $id);
        abort_unless($this->maintenance->canTakedownFor($report, $request->user()), 422, 'This dashboard has no maintainer to check it.');
        $this->maintenance->takedownForReport($report, $request->user(), $data['note'] ?? null);

        return response()->json($this->maintenance->forMaintainer($request->user()));
    }

    /** A follow-up for the reporter; can be sent many times. */
    public function replyToReport(Request $request, int $id): JsonResponse
    {
        $data = $request->validate(['body' => ['required', 'string', 'max:1000']]);
        $this->maintenance->replyToReport($this->report($request, $id), $request->user(), $data['body']);

        return response()->json($this->maintenance->forMaintainer($request->user()));
    }

    /** Closes the report, with an optional last word for the reporter. */
    public function finishReport(Request $request, int $id): JsonResponse
    {
        $data = $request->validate(['note' => ['nullable', 'string', 'max:1000']]);
        $this->maintenance->finishReport($this->report($request, $id), $request->user(), $data['note'] ?? null);

        return response()->json($this->maintenance->forMaintainer($request->user()));
    }

    /** The report's screenshot, served like the admin's: decrypted per request, never cached, each view recorded. */
    public function reportPhoto(Request $request, int $id, ReportPhotos $photos): Response
    {
        $photo = $this->report($request, $id)->photo ?? abort(404);
        try {
            $bytes = $photos->read($photo, false);
        } catch (Throwable $e) {
            report($e);
            abort(404);
        }
        $photos->recordView($photo, $request->user(), false, $request->ip());

        return response($bytes, 200, [
            'Content-Type' => 'image/jpeg',
            'Content-Length' => (string) strlen($bytes),
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function report(Request $request, int $id): DashboardReport
    {
        return $this->maintenance->findReportForHandler($request->user(), $id) ?? abort(404);
    }

    private function dashboard(Request $request, int $id): Dashboard
    {
        return $this->maintenance->findForMaintainer($request->user(), $id) ?? abort(404);
    }
}
