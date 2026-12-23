<?php

declare(strict_types=1);

namespace Database\Seeders\Support;

/**
 * Draws stand-in photographs for the demonstration catalogue
 * (REQUIREMENTS section 10). Never used in production.
 */
interface PlaceholderRenderer
{
    /**
     * @param  list<PlaceholderRequest>  $requests
     * @return list<string> one temporary JPEG per request, in the same order
     */
    public function render(array $requests): array;
}
