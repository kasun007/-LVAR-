<?php

declare(strict_types=1);

namespace App\Providers;

use App\Domain\Catalogue\Actions\StoreProductImage;
use App\Domain\Payments\Gateways\PayHere\PayHereSignature;
use App\Domain\Shipping\Methods\ExpressDelivery;
use App\Domain\Shipping\Methods\StandardDelivery;
use App\Domain\Shipping\ShippingQuoter;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\ServiceProvider;

/**
 * Builds the business rules from configuration, so app/Domain never reads
 * config or the environment itself.
 */
class DomainServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Delivery methods, in the order shoppers see them. Add a method here.
        $this->app->singleton(ShippingQuoter::class, fn (): ShippingQuoter => new ShippingQuoter([
            new StandardDelivery,
            new ExpressDelivery,
        ]));

        // Product photographs go to the disk named in config/store.php.
        $this->app->when(StoreProductImage::class)
            ->needs(Filesystem::class)
            ->give(fn (): Filesystem => Storage::disk((string) config('store.image_disk')));

        $this->app->singleton(PayHereSignature::class, fn (): PayHereSignature => new PayHereSignature(
            merchantId: (string) config('payments.payhere.merchant_id'),
            merchantSecret: (string) config('payments.payhere.merchant_secret'),
        ));
    }
}
