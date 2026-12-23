<?php

declare(strict_types=1);

namespace App\Domain\Catalogue\Images;

use App\Domain\Catalogue\Exceptions\InvalidProductImage;
use finfo;
use GdImage;

/**
 * Reads, turns and writes product photographs with GD (DESIGN section 5).
 * Every file is decoded and encoded again, which drops all metadata, such
 * as the camera's location, while keeping the picture.
 */
final class ImageEncoder
{
    public const int MAX_BYTES = 10 * 1024 * 1024;

    /** Accepted types and the extension each is stored under. */
    public const array TYPES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    /**
     * Check size and real type (from the bytes, not the file name).
     *
     * @return key-of<self::TYPES>
     */
    public function inspect(string $path): string
    {
        $size = @filesize($path);

        if ($size === false || $size === 0) {
            throw InvalidProductImage::unreadable();
        }

        if ($size > self::MAX_BYTES) {
            throw InvalidProductImage::tooLarge();
        }

        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($path);

        if (! is_string($mime) || ! array_key_exists($mime, self::TYPES)) {
            throw InvalidProductImage::unsupportedType();
        }

        return $mime;
    }

    /** Decode a file and turn it the way its EXIF orientation says. */
    public function load(string $path, string $mime): GdImage
    {
        $bytes = @file_get_contents($path);
        $image = $bytes === false ? false : @imagecreatefromstring($bytes);

        if (! $image instanceof GdImage) {
            throw InvalidProductImage::unreadable();
        }

        return $mime === 'image/jpeg' ? $this->orient($image, $path) : $image;
    }

    public function decode(string $bytes): GdImage
    {
        $image = @imagecreatefromstring($bytes);

        if (! $image instanceof GdImage) {
            throw InvalidProductImage::unreadable();
        }

        return $image;
    }

    /** Encode in the original format, without metadata. */
    public function encode(GdImage $image, string $mime): string
    {
        imagesavealpha($image, true);

        ob_start();

        match ($mime) {
            'image/png' => imagepng($image, null, 6),
            'image/webp' => imagewebp($image, null, 90),
            default => imagejpeg($image, null, 90),
        };

        return (string) ob_get_clean();
    }

    /** A WebP copy scaled to the given width, keeping the proportions. */
    public function webpAtWidth(GdImage $image, int $width): string
    {
        $scaled = $width === imagesx($image) ? $image : imagescale($image, $width, -1, IMG_BICUBIC);

        if (! $scaled instanceof GdImage) {
            throw InvalidProductImage::unreadable();
        }

        imagealphablending($scaled, false);
        imagesavealpha($scaled, true);

        ob_start();
        imagewebp($scaled, null, 82);

        return (string) ob_get_clean();
    }

    private function orient(GdImage $image, string $path): GdImage
    {
        $exif = @exif_read_data($path);
        $orientation = is_array($exif) && isset($exif['Orientation']) ? (int) $exif['Orientation'] : 1;

        // Mirror first where the orientation includes a flip, then rotate.
        if (in_array($orientation, [2, 5, 7], true)) {
            imageflip($image, IMG_FLIP_HORIZONTAL);
        }

        if ($orientation === 4) {
            imageflip($image, IMG_FLIP_VERTICAL);
        }

        // imagerotate() turns anticlockwise. After the mirror above,
        // 5 (transpose) needs a quarter turn anticlockwise and 7
        // (transverse) a quarter turn clockwise.
        $rotated = match ($orientation) {
            3 => imagerotate($image, 180, 0),
            6, 7 => imagerotate($image, 270, 0),
            5, 8 => imagerotate($image, 90, 0),
            default => $image,
        };

        return $rotated instanceof GdImage ? $rotated : $image;
    }
}
