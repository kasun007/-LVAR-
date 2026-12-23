<?php

declare(strict_types=1);

use App\Domain\Catalogue\Exceptions\InvalidProductImage;
use App\Domain\Catalogue\Images\ImageEncoder;
use Tests\Support\TestImages;

/** Which quarter of the picture is red: 'top-left', 'top-right', 'bottom-left' or 'bottom-right'. */
function redQuarter(GdImage $image): string
{
    $width = imagesx($image);
    $height = imagesy($image);

    foreach (['top-left' => [0.25, 0.25], 'top-right' => [0.75, 0.25], 'bottom-left' => [0.25, 0.75], 'bottom-right' => [0.75, 0.75]] as $name => [$x, $y]) {
        $red = (imagecolorat($image, (int) ($width * $x), (int) ($height * $y)) >> 16) & 0xFF;
        $green = (imagecolorat($image, (int) ($width * $x), (int) ($height * $y)) >> 8) & 0xFF;

        if ($red > 180 && $green < 80) {
            return $name;
        }
    }

    return 'none';
}

it('turns every EXIF orientation the right way up', function (int $orientation, array $size, string $quarter): void {
    $path = TestImages::jpeg(80, 40, orientation: $orientation, redCorner: true);

    $image = (new ImageEncoder)->load($path, 'image/jpeg');

    expect([imagesx($image), imagesy($image)])->toBe($size)
        ->and(redQuarter($image))->toBe($quarter);
})->with([
    'as taken' => [1, [80, 40], 'top-left'],
    'mirrored' => [2, [80, 40], 'top-right'],
    'upside down' => [3, [80, 40], 'bottom-right'],
    'flipped' => [4, [80, 40], 'bottom-left'],
    'transposed' => [5, [40, 80], 'top-left'],
    'turned clockwise' => [6, [40, 80], 'top-right'],
    'transversed' => [7, [40, 80], 'bottom-right'],
    'turned anticlockwise' => [8, [40, 80], 'bottom-left'],
]);

it('leaves a JPEG without EXIF as it is', function (): void {
    $image = (new ImageEncoder)->load(TestImages::jpeg(80, 40, redCorner: true), 'image/jpeg');

    expect(redQuarter($image))->toBe('top-left');
});

it('refuses an empty file', function (): void {
    (new ImageEncoder)->inspect(TestImages::text(''));
})->throws(InvalidProductImage::class, 'could not be read');

it('refuses a file that does not exist', function (): void {
    (new ImageEncoder)->inspect('/tmp/does-not-exist.jpg');
})->throws(InvalidProductImage::class, 'could not be read');

it('refuses a file whose bytes say image but cannot be decoded', function (): void {
    // A JPEG header followed by nothing usable.
    $path = TestImages::text("\xFF\xD8\xFF\xE0".str_repeat('x', 64));

    (new ImageEncoder)->load($path, 'image/jpeg');
})->throws(InvalidProductImage::class);

it('refuses bytes that are not a picture', function (): void {
    (new ImageEncoder)->decode('not a picture');
})->throws(InvalidProductImage::class);

it('reads the real type from the bytes, not the file name', function (): void {
    expect((new ImageEncoder)->inspect(TestImages::png(10, 10)))->toBe('image/png');
});

it('encodes in the original format', function (string $mime, string $magic): void {
    $encoder = new ImageEncoder;
    $picture = $encoder->decode((string) file_get_contents(TestImages::png(20, 20)));

    expect(str_starts_with($encoder->encode($picture, $mime), $magic))->toBeTrue();
})->with([
    'JPEG' => ['image/jpeg', "\xFF\xD8"],
    'PNG' => ['image/png', "\x89PNG"],
    'WebP' => ['image/webp', 'RIFF'],
]);

it('makes a WebP copy at the original width without scaling', function (): void {
    $encoder = new ImageEncoder;
    $picture = $encoder->decode((string) file_get_contents(TestImages::png(300, 400)));

    $copy = getimagesizefromstring($encoder->webpAtWidth($picture, 300));

    expect([$copy[0], $copy[1]])->toBe([300, 400]);
});

it('keeps the proportions when scaling', function (): void {
    $encoder = new ImageEncoder;
    $picture = $encoder->decode((string) file_get_contents(TestImages::png(1000, 1500)));

    $copy = getimagesizefromstring($encoder->webpAtWidth($picture, 480));

    expect([$copy[0], $copy[1]])->toBe([480, 720]);
});
