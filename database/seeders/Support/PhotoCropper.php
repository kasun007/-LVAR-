<?php

declare(strict_types=1);

namespace Database\Seeders\Support;

use GdImage;
use RuntimeException;

/**
 * Cuts a sample photograph to the shape the store shows: 3:4 for products
 * and 2:1 for collection headers. The focus point says where the garment
 * is, as fractions of the width and height, so the crop keeps it in frame.
 * A zoom below 1 gives a closer view, for detail images.
 */
final class PhotoCropper
{
    public const float PRODUCT = 3 / 4;

    public const float HEADER = 2 / 1;

    /**
     * @param  int  $minWidth  zoom no closer than this many pixels wide, so small photographs stay sharp
     * @return string path to a temporary JPEG
     */
    public function crop(string $path, float $aspect, float $focusX = 0.5, float $focusY = 0.5, float $zoom = 1.0, int $minWidth = 0): string
    {
        $source = @imagecreatefromjpeg($path);

        if (! $source instanceof GdImage) {
            throw new RuntimeException("Could not read the sample photograph {$path}.");
        }

        $width = imagesx($source);
        $height = imagesy($source);

        // The largest box of this shape that fits, then narrowed by the zoom,
        // but not below the minimum width.
        $fullWidth = min($width, $height * $aspect);
        $boxWidth = min($fullWidth, max($fullWidth * max(0.1, min(1.0, $zoom)), $minWidth));
        $boxHeight = $boxWidth / $aspect;

        // Centre on the focus point, but never past an edge.
        $left = (int) round(max(0, min($width - $boxWidth, $focusX * $width - $boxWidth / 2)));
        $top = (int) round(max(0, min($height - $boxHeight, $focusY * $height - $boxHeight / 2)));

        $outWidth = max(1, (int) round($boxWidth));
        $outHeight = max(1, (int) round($boxHeight));
        $out = imagecreatetruecolor($outWidth, $outHeight);
        imagecopyresampled($out, $source, 0, 0, $left, $top, $outWidth, $outHeight, (int) round($boxWidth), (int) round($boxHeight));

        $file = tempnam(sys_get_temp_dir(), 'photo');

        if ($file === false) {
            throw new RuntimeException('Could not create a temporary file.');
        }

        imagejpeg($out, $file, 86);

        return $file;
    }
}
