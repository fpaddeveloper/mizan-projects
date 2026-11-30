<?php

namespace App\Dashboard;

use App\Images\CleanImage;
use App\Images\ImageSanitizer;
use App\Images\InvalidImage;
use App\Models\DashboardReport;
use App\Models\DashboardReportPhoto;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Screenshots sent with dashboard reports, handled like chat photos: limited and redrawn by the server on upload,
 * stored encrypted on a private disk, and read back only by admins, with each view recorded.
 */
class ReportPhotos
{
    public function __construct(private ImageSanitizer $sanitizer) {}

    /**
     * Cleans the upload before anything is written.
     *
     * @return array{id: string, path: string, thumb_path: string, full: CleanImage, thumb: CleanImage}
     *
     * @throws InvalidImage
     */
    public function prepare(UploadedFile $file): array
    {
        [$full, $thumb] = $this->sanitizer->jpegs($file->get(), [
            (int) config('chat.image_side'),
            (int) config('chat.image_thumb_side'),
        ]);
        $id = (string) Str::uuid();
        $path = substr($id, 0, 2).'/'.$id;

        return ['id' => $id, 'path' => $path, 'thumb_path' => $path.'.thumb', 'full' => $full, 'thumb' => $thumb];
    }

    /** Writes both sizes and links them to the report. Call inside the report's transaction. */
    public function store(DashboardReport $report, array $photo): DashboardReportPhoto
    {
        $disk = Storage::disk('reports');
        $disk->put($photo['path'], Crypt::encryptString($photo['full']->bytes));
        $disk->put($photo['thumb_path'], Crypt::encryptString($photo['thumb']->bytes));

        return DashboardReportPhoto::create([
            'id' => $photo['id'],
            'report_id' => $report->id,
            'path' => $photo['path'],
            'thumb_path' => $photo['thumb_path'],
            'width' => $photo['full']->width,
            'height' => $photo['full']->height,
            'size' => strlen($photo['full']->bytes),
        ]);
    }

    /** Removes files written for a report that was not saved. */
    public function discard(array $photo): void
    {
        Storage::disk('reports')->delete([$photo['path'], $photo['thumb_path']]);
    }

    /** JPEG bytes. Throws if the file is missing or cannot be decrypted. */
    public function read(DashboardReportPhoto $photo, bool $thumb): string
    {
        return Crypt::decryptString(Storage::disk('reports')->get($thumb ? $photo->thumb_path : $photo->path));
    }

    /** Audit row; the same admin opening the same screenshot again within a few minutes counts once. */
    public function recordView(DashboardReportPhoto $photo, User $user, bool $thumb, ?string $ip): void
    {
        $variant = $thumb ? 'thumb' : 'full';
        if (! Cache::add("report-photo-view:{$photo->id}:{$user->id}:{$variant}", true, now()->addMinutes(5))) {
            return;
        }

        DB::table('dashboard_report_photo_views')->insert([
            'photo_id' => $photo->id,
            'user_id' => $user->id,
            'variant' => $variant,
            'ip' => $ip,
            'viewed_at' => now(),
        ]);
    }
}
