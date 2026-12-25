<?php

declare(strict_types=1);

namespace App\Domain\Settings;

use App\Models\SiteSetting;
use Illuminate\Contracts\Cache\Repository as Cache;

/**
 * Reads and writes the store-wide settings (NAV-6, HOME-1). Reads are
 * cached and the cache is cleared on every save (DESIGN section 11).
 * Anything not saved yet falls back to config/store.php.
 */
final readonly class SiteSettings
{
    private const string CACHE_KEY = 'site-settings';

    public function __construct(private Cache $cache) {}

    /** @return array{text: string, href: string|null}|null null when the bar is hidden */
    public function announcement(): ?array
    {
        $value = $this->get('announcement') ?? [
            'text' => config('store.announcement.text'),
            'href' => config('store.announcement.href'),
            'visible' => true,
        ];

        $text = $value['text'] ?? null;

        if (($value['visible'] ?? true) !== true || ! is_string($text) || trim($text) === '') {
            return null;
        }

        $href = $value['href'] ?? null;

        return [
            'text' => $text,
            'href' => is_string($href) && $href !== '' ? $href : null,
        ];
    }

    /** @return array{path: string|null, alt: string} */
    public function homeHero(): array
    {
        return $this->image('home_hero');
    }

    /** @return array{path: string|null, alt: string} */
    public function homeStory(): array
    {
        return $this->image('home_story');
    }

    /** @param  array<string, mixed>  $value */
    public function put(string $key, array $value): void
    {
        SiteSetting::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        $this->cache->forget(self::CACHE_KEY);
    }

    /** @return array<string, mixed>|null */
    public function get(string $key): ?array
    {
        return $this->all()[$key] ?? null;
    }

    /** @return array<string, array<string, mixed>> */
    private function all(): array
    {
        /** @var array<string, array<string, mixed>> */
        return $this->cache->rememberForever(self::CACHE_KEY, fn (): array => SiteSetting::query()
            ->pluck('value', 'key')
            ->all());
    }

    /** @return array{path: string|null, alt: string} */
    private function image(string $key): array
    {
        $value = $this->get($key) ?? [];
        $path = $value['path'] ?? null;
        $alt = $value['alt'] ?? '';

        return [
            'path' => is_string($path) && $path !== '' ? $path : null,
            'alt' => is_string($alt) ? $alt : '',
        ];
    }
}
