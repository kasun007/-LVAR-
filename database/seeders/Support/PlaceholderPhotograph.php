<?php

declare(strict_types=1);

namespace Database\Seeders\Support;

use App\Domain\Catalogue\Enums\ImageView;
use RuntimeException;

/**
 * A neutral stand-in for a product photograph (REQUIREMENTS section 10):
 * a block in the garment's colour on the beige ground, marked as a
 * placeholder. Never for a live store.
 */
final class PlaceholderPhotograph
{
    private const int WIDTH = 1200;

    private const int HEIGHT = 1600;

    /** The theme's beige (#e4dccf) and charcoal (#2c2a28). */
    private const array GROUND = [228, 220, 207];

    private const array INK = [44, 42, 40];

    /** @return string path to a temporary JPEG */
    public static function make(string $hex, ImageView $view): string
    {
        $image = imagecreatetruecolor(self::WIDTH, self::HEIGHT);
        $channel = static fn (int $offset): int => max(0, min(255, (int) hexdec(substr($hex, $offset, 2))));
        $tone = (int) imagecolorallocate($image, $channel(1), $channel(3), $channel(5));
        $ground = (int) imagecolorallocate($image, ...self::GROUND);
        $ink = (int) imagecolorallocate($image, ...self::INK);

        imagefill($image, 0, 0, $ground);

        match ($view) {
            // The garment, centred, as on a plain studio wall.
            ImageView::Front => imagefilledrectangle($image, 360, 260, 840, 1340, $tone),
            // The back: the same block, a little narrower at the top.
            ImageView::Back => imagefilledpolygon($image, [400, 260, 800, 260, 860, 1340, 340, 1340], $tone),
            // A close view of the cloth fills the frame.
            ImageView::Detail => imagefilledrectangle($image, 0, 0, self::WIDTH, self::HEIGHT, $tone),
        };

        imagestring($image, 5, 40, self::HEIGHT - 60, 'PLACEHOLDER - '.strtoupper($view->value), $ink);

        $path = tempnam(sys_get_temp_dir(), 'placeholder');

        if ($path === false) {
            throw new RuntimeException('Could not create a temporary file.');
        }

        imagejpeg($image, $path, 85);

        return $path;
    }
}
