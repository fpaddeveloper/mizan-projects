<?php

namespace App\Http\Controllers\Admin;

use App\Dashboard\ReportPhotos;
use App\Http\Controllers\Controller;
use App\Models\DashboardReportPhoto;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Throwable;

/** Report screenshots for admins, served like chat photos: decrypted per request, never cached, each view recorded. */
class ReportPhotoController extends Controller
{
    public function full(Request $request, DashboardReportPhoto $photo, ReportPhotos $photos): Response
    {
        return $this->serve($request, $photo, $photos, thumb: false);
    }

    public function thumb(Request $request, DashboardReportPhoto $photo, ReportPhotos $photos): Response
    {
        return $this->serve($request, $photo, $photos, thumb: true);
    }

    private function serve(Request $request, DashboardReportPhoto $photo, ReportPhotos $photos, bool $thumb): Response
    {
        try {
            $bytes = $photos->read($photo, $thumb);
        } catch (Throwable $e) {
            report($e);
            abort(404);
        }
        $photos->recordView($photo, $request->user(), $thumb, $request->ip());

        return response($bytes, 200, [
            'Content-Type' => 'image/jpeg',
            'Content-Length' => (string) strlen($bytes),
            'Content-Disposition' => 'inline; filename="report.jpg"',
            'Cache-Control' => 'private, no-store, max-age=0',
            'Pragma' => 'no-cache',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
            'Cross-Origin-Resource-Policy' => 'same-origin',
            'Referrer-Policy' => 'no-referrer',
        ]);
    }
}
