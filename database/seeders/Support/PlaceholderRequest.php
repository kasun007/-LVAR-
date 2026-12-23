<?php

declare(strict_types=1);

namespace Database\Seeders\Support;

/**
 * One stand-in picture to draw: a garment, a close view of its cloth, or a
 * wide drape for a collection header.
 */
final readonly class PlaceholderRequest
{
    /**
     * @param  'dress'|'shirt'|'top'|'trousers'|'skirt'|'bag'|'cloth'|'drape'  $garment
     * @param  'front'|'back'|'detail'  $view
     * @param  'beige'|'ivory'|'sand'|'charcoal'  $ground
     */
    public function __construct(
        public string $garment,
        public string $view,
        public string $tone,
        public string $ground,
        public int $width,
    ) {}

    /**
     * @param  'dress'|'shirt'|'top'|'trousers'|'skirt'|'bag'|'cloth'  $garment
     * @param  'front'|'back'|'detail'  $view
     */
    public static function product(string $garment, string $view, string $tone): self
    {
        // Front on beige and back on ivory, as on the reference product cards.
        return new self($garment, $view, $tone, $view === 'back' ? 'ivory' : 'beige', 1200);
    }

    /** @param  'beige'|'ivory'|'sand'|'charcoal'  $ground */
    public static function drape(string $tone, string $ground): self
    {
        return new self('drape', 'front', $tone, $ground, 2400);
    }

    /** Products are 3:4 portraits; drapes are 2:1 landscapes. */
    public function height(): int
    {
        return $this->garment === 'drape' ? intdiv($this->width, 2) : intdiv($this->width * 4, 3);
    }
}
