<?php

declare(strict_types=1);

use Database\Seeders\Support\BlockPlaceholders;
use Database\Seeders\Support\IllustratedPlaceholders;
use Database\Seeders\Support\PlaceholderRequest;

$requests = fn (): array => [
    PlaceholderRequest::product('dress', 'front', '#6b4a36'),
    PlaceholderRequest::product('shirt', 'back', '#6a6751'),
    PlaceholderRequest::product('cloth', 'detail', '#2b2927'),
    PlaceholderRequest::drape('#4a4039', 'charcoal'),
];

it('draws garments as 3:4 JPEGs and drapes as 2:1', function (string $renderer) use ($requests): void {
    if ($renderer === IllustratedPlaceholders::class && ! IllustratedPlaceholders::available()) {
        $this->markTestSkipped('Needs Node and @resvg/resvg-js, as in the dev image.');
    }

    $paths = (new $renderer)->render($requests());

    expect(array_map(fn (string $path): array => array_slice((array) getimagesize($path), 0, 3), $paths))->toBe([
        [1200, 1600, IMAGETYPE_JPEG],
        [1200, 1600, IMAGETYPE_JPEG],
        [1200, 1600, IMAGETYPE_JPEG],
        [2400, 1200, IMAGETYPE_JPEG],
    ]);

    array_map(unlink(...), $paths);
})->with([BlockPlaceholders::class, IllustratedPlaceholders::class]);

it('puts the front on beige and the back on ivory, like the product cards', function (): void {
    expect(PlaceholderRequest::product('dress', 'front', '#000000')->ground)->toBe('beige')
        ->and(PlaceholderRequest::product('dress', 'back', '#000000')->ground)->toBe('ivory');
});

it('draws a garment, not a flat block, when Node is available', function (): void {
    if (! IllustratedPlaceholders::available()) {
        $this->markTestSkipped('Needs Node and @resvg/resvg-js, as in the dev image.');
    }

    [$path] = (new IllustratedPlaceholders)->render([PlaceholderRequest::product('dress', 'front', '#6b4a36')]);
    $image = imagecreatefromjpeg($path);

    // The drape gives the garment many shades; a flat block would have one.
    $shades = [];
    for ($x = 400; $x <= 800; $x += 20) {
        $shades[imagecolorat($image, $x, 1000) >> 4] = true;
    }

    expect(count($shades))->toBeGreaterThan(4);
    unlink($path);
});
