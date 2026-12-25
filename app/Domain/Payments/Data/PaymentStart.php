<?php

declare(strict_types=1);

namespace App\Domain\Payments\Data;

/**
 * What the shopper does next to pay: post a form to the gateway, or
 * nothing at all for cash on delivery.
 */
final readonly class PaymentStart
{
    /**
     * @param  array<string, string>  $fields
     */
    public function __construct(
        public ?string $url,
        public array $fields = [],
    ) {}

    public static function none(): self
    {
        return new self(null);
    }

    public function needsRedirect(): bool
    {
        return $this->url !== null;
    }
}
