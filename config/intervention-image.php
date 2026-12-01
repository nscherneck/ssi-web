<?php

/*
 * Intervention Image (photo uploads, thumbnails and rotation).
 *
 * Imagick is used when the server has it: it keeps image pixels outside PHP's memory limit, so a
 * large phone photo can't hit "Allowed memory size exhausted". GD is the fallback.
 * IMAGE_DRIVER in .env can force one: "gd" or "imagick".
 */

$driver = strtolower((string) env('IMAGE_DRIVER', extension_loaded('imagick') ? 'imagick' : 'gd'));

return [
    'driver' => $driver === 'imagick'
        ? \Intervention\Image\Drivers\Imagick\Driver::class
        : \Intervention\Image\Drivers\Gd\Driver::class,

    'options' => [
        'autoOrientation' => true,
        'decodeAnimation' => false,
        'backgroundColor' => 'ffffff',
        'strip' => false,
    ],
];
