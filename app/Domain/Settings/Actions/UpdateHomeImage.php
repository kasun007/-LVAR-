<?php

declare(strict_types=1);

namespace App\Domain\Settings\Actions;

use App\Domain\Catalogue\Images\ImageEncoder;
use App\Domain\Settings\SiteSettings;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * HOME-1: replaces the home campaign or story image. Checked, turned and
 * stripped of metadata like product photographs.
 */
final readonly class UpdateHomeImage
{
    public const array KEYS = ['home_hero', 'home_story'];

    public function __construct(
        private SiteSettings $settings,
        private ImageEncoder $encoder,
        private Filesystem $disk,
    ) {}

    public function handle(string $key, ?string $path, string $alt): void
    {
        if (! in_array($key, self::KEYS, true)) {
            throw new InvalidArgumentException("Unknown home image {$key}.");
        }

        $current = $this->settings->get($key) ?? [];
        $stored = is_string($current['path'] ?? null) ? $current['path'] : null;

        if ($path !== null) {
            $mime = $this->encoder->inspect($path);
            $picture = $this->encoder->load($path, $mime);
            $stored = 'site/'.Str::lower((string) Str::ulid()).'.'.ImageEncoder::TYPES[$mime];
            $this->disk->put($stored, $this->encoder->encode($picture, $mime));
        }

        $this->settings->put($key, ['path' => $stored, 'alt' => trim($alt)]);
    }
}
