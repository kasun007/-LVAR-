<?php

declare(strict_types=1);

namespace Database\Seeders\Support;

use RuntimeException;

/**
 * Flat colour blocks, drawn with GD alone. Fast, and needs nothing but PHP,
 * so tests and CI use it.
 */
final class BlockPlaceholders implements PlaceholderRenderer
{
    /** The theme's grounds and charcoal ink. */
    private const array GROUNDS = [
        'beige' => [228, 220, 207],
        'ivory' => [244, 241, 234],
        'sand' => [200, 185, 163],
        'charcoal' => [44, 42, 40],
    ];

    public function render(array $requests): array
    {
        return array_map($this->draw(...), $requests);
    }

    private function draw(PlaceholderRequest $request): string
    {
        $width = $request->width;
        $height = $request->height();
        $image = imagecreatetruecolor(max(1, $width), max(1, $height));

        $channel = static fn (int $offset): int => max(0, min(255, (int) hexdec(substr($request->tone, $offset, 2))));
        $tone = (int) imagecolorallocate($image, $channel(1), $channel(3), $channel(5));
        [$r, $g, $b] = self::GROUNDS[$request->ground];
        $ground = (int) imagecolorallocate($image, $r, $g, $b);

        imagefill($image, 0, 0, $ground);

        if ($request->garment === 'drape' || $request->garment === 'cloth' || $request->view === 'detail') {
            imagefilledrectangle($image, 0, 0, $width, $height, $tone);
        } else {
            imagefilledrectangle($image, (int) ($width * 0.3), (int) ($height * 0.16), (int) ($width * 0.7), (int) ($height * 0.84), $tone);
        }

        $path = tempnam(sys_get_temp_dir(), 'placeholder');

        if ($path === false) {
            throw new RuntimeException('Could not create a temporary file.');
        }

        imagejpeg($image, $path, 85);

        return $path;
    }
}
