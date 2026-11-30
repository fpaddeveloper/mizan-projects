<?php

// Limits for every photo people upload (chat, profile). Checked before the image is decoded.
return [
    // Largest file accepted, in kilobytes.
    'max_kb' => 10_240,

    // Most pixels (width x height). Stops tiny files that unpack into gigabytes in memory.
    'max_pixels' => 25_000_000,

    // Longest side, in pixels.
    'max_side' => 12_000,
];
