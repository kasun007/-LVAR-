<?php

declare(strict_types=1);

namespace App\Domain\Bag\Data;

use InvalidArgumentException;

/**
 * Who the bag and wishlist belong to: an account, or a visitor known by the
 * guest token in their cookie (DESIGN section 5).
 */
final readonly class Shopper
{
    public function __construct(
        public ?int $userId,
        public ?string $guestToken,
    ) {
        if ($userId === null && ($guestToken === null || $guestToken === '')) {
            throw new InvalidArgumentException('A shopper needs an account or a guest token.');
        }
    }

    public static function user(int $userId, ?string $guestToken = null): self
    {
        return new self($userId, $guestToken);
    }

    public static function guest(string $guestToken): self
    {
        return new self(null, $guestToken);
    }

    public function isGuest(): bool
    {
        return $this->userId === null;
    }
}
