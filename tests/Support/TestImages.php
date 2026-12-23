<?php

declare(strict_types=1);

namespace Tests\Support;

use RuntimeException;

/**
 * Real image files for tests, made with GD. JPEGs can carry a hand-built
 * EXIF block, to prove metadata is stripped and orientation applied.
 */
final class TestImages
{
    /**
     * @param  bool  $redCorner  paint the top-left quarter red, to see where it ends up
     */
    public static function jpeg(int $width, int $height, ?int $orientation = null, string $marker = '', bool $redCorner = false): string
    {
        $image = imagecreatetruecolor($width, $height);
        imagefill($image, 0, 0, (int) imagecolorallocate($image, 200, 185, 163));

        if ($redCorner) {
            imagefilledrectangle($image, 0, 0, intdiv($width, 2) - 1, intdiv($height, 2) - 1, (int) imagecolorallocate($image, 220, 0, 0));
        }

        ob_start();
        imagejpeg($image, null, 90);
        $bytes = (string) ob_get_clean();

        if ($orientation !== null || $marker !== '') {
            // Insert an APP1 EXIF segment straight after the start-of-image marker.
            $bytes = substr($bytes, 0, 2).self::exifSegment($orientation ?? 1, $marker).substr($bytes, 2);
        }

        return self::write($bytes, 'jpg');
    }

    public static function png(int $width, int $height): string
    {
        $image = imagecreatetruecolor($width, $height);

        ob_start();
        imagepng($image);

        return self::write((string) ob_get_clean(), 'png');
    }

    public static function gif(int $width, int $height): string
    {
        $image = imagecreatetruecolor($width, $height);

        ob_start();
        imagegif($image);

        return self::write((string) ob_get_clean(), 'gif');
    }

    public static function text(string $contents = 'not an image'): string
    {
        return self::write($contents, 'jpg');
    }

    public static function ofSize(int $bytes): string
    {
        return self::write(str_repeat("\0", $bytes), 'jpg');
    }

    /**
     * A little-endian TIFF block with one tag, Orientation (0x0112), followed
     * by the marker bytes that a careless pipeline would keep.
     */
    private static function exifSegment(int $orientation, string $marker): string
    {
        $tiff = 'II'.pack('v', 42).pack('V', 8)  // header, IFD0 at offset 8
            .pack('v', 1)                          // one entry
            .pack('vvVV', 0x0112, 3, 1, $orientation)
            .pack('V', 0)                          // no next IFD
            .$marker;

        $payload = "Exif\0\0".$tiff;

        return "\xFF\xE1".pack('n', strlen($payload) + 2).$payload;
    }

    private static function write(string $bytes, string $extension): string
    {
        $path = tempnam(sys_get_temp_dir(), 'img');

        if ($path === false) {
            throw new RuntimeException('Could not create a temporary file.');
        }

        $named = $path.'.'.$extension;
        rename($path, $named);
        file_put_contents($named, $bytes);

        return $named;
    }
}
