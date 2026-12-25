<?php

declare(strict_types=1);

namespace App\Domain\Catalogue\Queries;

use App\Models\ShippingRate;
use Illuminate\Contracts\Cache\Repository as Cache;

/**
 * The standard delivery time shown beside Add to bag (PDP-6), such as
 * "Delivery in 2 to 4 working days". Read from the delivery rates, so it
 * changes when they do.
 */
final readonly class DeliveryEstimateQuery
{
    public const string CACHE_KEY = 'delivery-estimate';

    public function __construct(private Cache $cache) {}

    public function handle(): ?string
    {
        /** @var string|null */
        return $this->cache->remember(self::CACHE_KEY, now()->addHour(), function (): ?string {
            $range = ShippingRate::query()
                ->where('method', 'standard')
                ->selectRaw('min(min_days) as low, max(max_days) as high')
                ->first();

            $low = $range?->getAttribute('low');
            $high = $range?->getAttribute('high');

            if ($low === null || $high === null) {
                return null;
            }

            return match (true) {
                (int) $high <= 1 => 'Delivery next working day',
                (int) $low === (int) $high => "Delivery in {$high} working days",
                default => "Delivery in {$low} to {$high} working days",
            };
        });
    }
}
