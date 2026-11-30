<?php

namespace App\Images;

use finfo;
use GdImage;

/**
 * Turns an untrusted upload into fresh JPEGs.
 *
 * The file is checked (real type, size, dimensions) before it is decoded, then drawn again pixel by pixel.
 * Nothing else from the original survives: no metadata such as GPS location, no hidden script or payload.
 */
class ImageSanitizer
{
    private const TYPES = [
        IMAGETYPE_JPEG => 'image/jpeg',
        IMAGETYPE_PNG => 'image/png',
        IMAGETYPE_WEBP => 'image/webp',
    ];

    /**
     * One JPEG per entry of $sides (longest side in pixels; smaller images are not enlarged).
     *
     * @param  int[]  $sides
     * @return CleanImage[]
     *
     * @throws InvalidImage
     */
    public function jpegs(string $bytes, array $sides, int $quality = 82): array
    {
        $image = $this->decode($bytes);

        return array_map(fn (int $side) => $this->encode($image, $side, $quality), $sides);
    }

    private function decode(string $bytes): GdImage
    {
        if ($bytes === '') {
            throw new InvalidImage('The file is empty.');
        }
        if (strlen($bytes) > (int) config('images.max_kb') * 1024) {
            throw new InvalidImage('The photo is too large.');
        }

        // The content decides the type, never the name or what the phone claims
        $mime = (new finfo(FILEINFO_MIME_TYPE))->buffer($bytes);
        $info = @getimagesizefromstring($bytes);
        if (! $info || (self::TYPES[$info[2]] ?? null) === null || self::TYPES[$info[2]] !== $mime) {
            throw new InvalidImage('Only JPEG, PNG or WebP photos are allowed.');
        }

        [$width, $height] = $info;
        $maxSide = (int) config('images.max_side');
        if ($width < 1 || $height < 1 || $width > $maxSide || $height > $maxSide || $width * $height > (int) config('images.max_pixels')) {
            throw new InvalidImage('The photo dimensions are too large.');
        }

        $image = @imagecreatefromstring($bytes);
        if (! $image instanceof GdImage || imagesx($image) !== $width || imagesy($image) !== $height) {
            throw new InvalidImage('The photo could not be read.');
        }

        return $info[2] === IMAGETYPE_JPEG ? $this->upright($image, $bytes) : $image;
    }

    // Phones store the camera angle as a tag; it is dropped with the rest of the metadata, so apply it first
    private function upright(GdImage $image, string $bytes): GdImage
    {
        $stream = fopen('php://memory', 'r+b');
        fwrite($stream, $bytes);
        rewind($stream);
        $exif = @exif_read_data($stream);
        fclose($stream);

        $flip = function (int $mode) use ($image): GdImage {
            imageflip($image, $mode);

            return $image;
        };

        return match ((int) ($exif['Orientation'] ?? 1)) {
            2 => $flip(IMG_FLIP_HORIZONTAL),
            3 => imagerotate($image, 180, 0),
            4 => $flip(IMG_FLIP_VERTICAL),
            5 => imagerotate($flip(IMG_FLIP_VERTICAL), -90, 0),
            6 => imagerotate($image, -90, 0),
            7 => imagerotate($flip(IMG_FLIP_HORIZONTAL), -90, 0),
            8 => imagerotate($image, 90, 0),
            default => $image,
        };
    }

    private function encode(GdImage $source, int $side, int $quality): CleanImage
    {
        $width = imagesx($source);
        $height = imagesy($source);
        $scale = min(1, $side / max($width, $height));
        $w = max(1, (int) round($width * $scale));
        $h = max(1, (int) round($height * $scale));

        $out = imagecreatetruecolor($w, $h);
        // Transparent parts of a PNG become white instead of black
        imagefill($out, 0, 0, imagecolorallocate($out, 255, 255, 255));
        imagecopyresampled($out, $source, 0, 0, 0, 0, $w, $h, $width, $height);

        ob_start();
        imagejpeg($out, null, $quality);

        return new CleanImage((string) ob_get_clean(), $w, $h);
    }
}
