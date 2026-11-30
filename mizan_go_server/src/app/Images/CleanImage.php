<?php

namespace App\Images;

/** A JPEG drawn by the server from an upload. */
final class CleanImage
{
    public function __construct(
        public readonly string $bytes,
        public readonly int $width,
        public readonly int $height,
    ) {}
}
