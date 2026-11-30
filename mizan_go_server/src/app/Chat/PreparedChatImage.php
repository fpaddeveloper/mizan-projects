<?php

namespace App\Chat;

use App\Images\CleanImage;

/** A cleaned photo waiting to be saved with its message. */
final class PreparedChatImage
{
    public function __construct(
        public readonly string $id,
        public readonly string $path,
        public readonly string $thumbPath,
        public readonly CleanImage $full,
        public readonly CleanImage $thumb,
    ) {}
}
