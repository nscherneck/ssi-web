<?php

/*
 * Intervention Image (photo uploads, thumbnails and rotation).
 *
 * GD by default: its memory counts toward PHP's memory_limit, so a photo that is too big fails
 * with an error instead of using up the server's memory and getting the worker killed (which
 * shows as "upstream connect error ... connection termination"). App\Traits\ManagesImages
 * checks the pixel count first and sets the limit. IMAGE_DRIVER=imagick switches to Imagick.
 */

$driver = strtolower((string) env('IMAGE_DRIVER', 'gd'));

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
