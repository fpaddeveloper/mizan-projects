<?php

namespace App\LoginScreen;

use App\Images\ImageSanitizer;
use App\Images\InvalidImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Illustrations of login templates and events on the public disk (the app
 * loads them before anyone signs in). Every upload is drawn again as a JPEG,
 * so no metadata survives. Banners come from campaigns.
 */
class LoginImages
{
    // Narrower than this looks blurry on a phone
    private const MIN_WIDTH = 720;

    // The hero is about as tall as it is wide (393 × 420 in the design); much wider or taller crops badly
    private const HERO_RATIOS = [0.6, 1.6];

    public function __construct(private ImageSanitizer $sanitizer) {}

    /**
     * @return string path on the public disk
     *
     * @throws InvalidImage
     */
    public function store(UploadedFile $file): string
    {
        $info = @getimagesize($file->getRealPath());
        if (! $info) {
            throw new InvalidImage('Use a JPEG, PNG or WebP image.');
        }
        [$w, $h] = $info;
        if ($h < 1 || $w < self::MIN_WIDTH) {
            throw new InvalidImage(sprintf('The image is too small (%d px wide). Use at least %d px.', $w, self::MIN_WIDTH));
        }

        [$min, $max] = self::HERO_RATIOS;
        if ($w / $h < $min || $w / $h > $max) {
            throw new InvalidImage(sprintf('The illustration should be about square, like 1080 × 1160. This one is %d × %d.', $w, $h));
        }

        [$clean] = $this->sanitizer->jpegs((string) file_get_contents($file->getRealPath()), [1200], 85);

        $path = 'login/'.Str::uuid().'.jpg';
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

    /** Path on this server, e.g. "/storage/login/x.jpg". The app puts its own server address in front. */
    public static function path(?string $path): ?string
    {
        return $path ? parse_url(Storage::disk('public')->url($path), PHP_URL_PATH) : null;
    }

    /** Full URL, for the admin. */
    public static function url(?string $path): ?string
    {
        return $path ? url(Storage::disk('public')->url($path)) : null;
    }
}
