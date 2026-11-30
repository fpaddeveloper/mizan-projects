<?php

namespace App\Campaigns;

use App\Images\ImageSanitizer;
use App\Images\InvalidImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Stores campaign artwork on the public disk. Every upload is drawn again as a JPEG (no metadata survives)
 * and must have the shape the app shows it in, so nothing gets cropped on the phone.
 */
class CampaignImages
{
    public const POPUP = 'popup';

    public const BANNER = 'banner';

    // Width and height the app is designed for
    public const SIZES = [
        self::POPUP => [1080, 1350],
        self::BANNER => [1080, 450],
    ];

    // How far the shape may be off, e.g. 1080 x 452 still counts as 12:5
    private const RATIO_TOLERANCE = 0.02;

    // Narrower than this looks blurry on a phone
    private const MIN_WIDTH = 720;

    public function __construct(private ImageSanitizer $sanitizer) {}

    /**
     * @return string path on the public disk
     *
     * @throws InvalidImage
     */
    public function store(UploadedFile $file, string $kind): string
    {
        [$width, $height] = self::SIZES[$kind];
        $label = $kind === self::POPUP ? 'popup' : 'banner';

        $info = @getimagesize($file->getRealPath());
        if (! $info) {
            throw new InvalidImage("The $label must be a JPEG, PNG or WebP image.");
        }
        [$w, $h] = $info;
        $ratio = $width / $height;
        if ($h < 1 || abs($w / $h - $ratio) / $ratio > self::RATIO_TOLERANCE) {
            throw new InvalidImage(sprintf('The %s must be %s, like %d × %d. This one is %d × %d.',
                $label, $kind === self::POPUP ? '4:5' : '12:5', $width, $height, $w, $h));
        }
        if ($w < self::MIN_WIDTH) {
            throw new InvalidImage(sprintf('The %s is too small (%d px wide). Use %d × %d.', $label, $w, $width, $height));
        }

        [$clean] = $this->sanitizer->jpegs((string) file_get_contents($file->getRealPath()), [max($width, $height)], 85);

        $path = 'campaigns/'.Str::uuid().'.jpg';
        Storage::disk('public')->put($path, $clean->bytes);

        return $path;
    }

    public function delete(?string ...$paths): void
    {
        $paths = array_values(array_filter($paths));
        if ($paths !== []) {
            Storage::disk('public')->delete($paths);
        }
    }
}
