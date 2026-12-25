<?php

declare(strict_types=1);

namespace App\Domain\Settings\Actions;

use App\Domain\Settings\SiteSettings;

/** NAV-6: change the announcement's text and link, or hide it. */
final readonly class UpdateAnnouncement
{
    public function __construct(private SiteSettings $settings) {}

    public function handle(string $text, ?string $href, bool $visible): void
    {
        $this->settings->put('announcement', [
            'text' => trim($text),
            'href' => $href === null || trim($href) === '' ? null : trim($href),
            'visible' => $visible,
        ]);
    }
}
