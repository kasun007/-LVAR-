<?php

declare(strict_types=1);

namespace App\Providers;

use App\Domain\Bag\Data\Shopper;
use App\Domain\Catalogue\Actions\DeleteProductImage;
use App\Domain\Catalogue\Actions\SaveCollection;
use App\Domain\Catalogue\Actions\StoreProductImage;
use App\Domain\Orders\Queries\OrderSearchQuery;
use App\Domain\Payments\Actions\HandlePaymentNotification;
use App\Domain\Payments\Gateways\CashOnDeliveryGateway;
use App\Domain\Payments\Gateways\PayHere\PayHereGateway;
use App\Domain\Payments\Gateways\PayHere\PayHereNotificationReader;
use App\Domain\Payments\Gateways\PayHere\PayHereSignature;
use App\Domain\Payments\PaymentManager;
use App\Domain\Payments\PaymentMethods;
use App\Domain\Reports\Queries\OverviewQuery;
use App\Domain\Reports\Queries\SalesReportQuery;
use App\Domain\Settings\Actions\UpdateHomeImage;
use App\Domain\Shipping\Methods\ExpressDelivery;
use App\Domain\Shipping\Methods\StandardDelivery;
use App\Domain\Shipping\ShippingQuoter;
use App\Http\Middleware\IdentifyShopper;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\Request;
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

        // The shopper behind this request: their account, or the guest
        // token IdentifyShopper put on the request.
        $this->app->scoped(Shopper::class, function ($app): Shopper {
            /** @var Request $request */
            $request = $app->make(Request::class);
            $token = $request->attributes->get(IdentifyShopper::ATTRIBUTE);
            $token = is_string($token) ? $token : null;
            $userId = $request->user()?->getAuthIdentifier();

            return is_int($userId) ? Shopper::user($userId, $token) : Shopper::guest((string) $token);
        });

        // Product photographs go to the disk named in config/store.php.
        $this->app->when([StoreProductImage::class, DeleteProductImage::class, SaveCollection::class, UpdateHomeImage::class])
            ->needs(Filesystem::class)
            ->give(fn (): Filesystem => Storage::disk((string) config('store.image_disk')));

        $this->app->singleton(PaymentMethods::class, fn (): PaymentMethods => new PaymentMethods(
            (array) config('payments.methods'),
        ));

        // Gateways are built only when a payment needs one.
        $this->app->singleton(PaymentManager::class, fn ($app): PaymentManager => new PaymentManager([
            PaymentMethods::CASH_ON_DELIVERY => fn (): CashOnDeliveryGateway => new CashOnDeliveryGateway,
            'payhere' => fn (): PayHereGateway => new PayHereGateway(
                signature: $app->make(PayHereSignature::class),
                reader: new PayHereNotificationReader($app->make(PayHereSignature::class)),
                checkoutUrl: (string) config('payments.payhere.checkout_url'),
                currency: (string) config('payments.payhere.currency'),
                returnUrl: url('/orders/{number}/{token}'),
                cancelUrl: url('/orders/{number}/{token}'),
                notifyUrl: route('payhere.notify'),
            ),
        ]));

        // Reports and order dates use Sri Lankan days (config/store.php).
        $this->app->when([SalesReportQuery::class, OverviewQuery::class, OrderSearchQuery::class])
            ->needs('$timezone')
            ->give(fn (): string => (string) config('store.timezone'));

        $this->app->when(HandlePaymentNotification::class)
            ->needs('$currency')
            ->give(fn (): string => (string) config('payments.payhere.currency'));

        $this->app->singleton(PayHereSignature::class, fn (): PayHereSignature => new PayHereSignature(
            merchantId: (string) config('payments.payhere.merchant_id'),
            merchantSecret: (string) config('payments.payhere.merchant_secret'),
        ));
    }
}
