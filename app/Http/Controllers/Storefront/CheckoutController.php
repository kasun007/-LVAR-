<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Domain\Bag\Data\Shopper;
use App\Domain\Bag\Queries\BagContentsQuery;
use App\Domain\Orders\Actions\PlaceOrder;
use App\Domain\Orders\Exceptions\BagIsEmpty;
use App\Domain\Orders\Exceptions\BagNoLongerAvailable;
use App\Domain\Orders\Exceptions\InvalidDeliveryAddress;
use App\Domain\Orders\Exceptions\PriceChanged;
use App\Domain\Payments\PaymentManager;
use App\Domain\Payments\PaymentMethods;
use App\Domain\Shipping\Data\ShippingQuote;
use App\Domain\Shipping\Exceptions\ShippingUnavailable;
use App\Domain\Shipping\ShippingQuoter;
use App\Http\Controllers\Controller;
use App\Http\Requests\Storefront\CheckoutRequest;
use App\Models\City;
use App\Models\District;
use App\Models\Payment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** The single-page checkout (CHK-1 to CHK-7, picture 07). */
final class CheckoutController extends Controller
{
    public function show(
        Request $request,
        Shopper $shopper,
        BagContentsQuery $bag,
        ShippingQuoter $quoter,
        PaymentMethods $payments,
    ): Response|RedirectResponse {
        if ($shopper->isGuest() && ! config('store.guest_checkout')) {
            return redirect()->guest(route('login'));
        }

        $contents = $bag->handle($shopper);

        if ($contents->isEmpty()) {
            return redirect()->route('bag.show');
        }

        $districts = District::query()->with(['cities', 'shippingRates'])->orderBy('name')->get();
        $user = $request->user();

        return Inertia::render('checkout/index', [
            // A new key per visit; pressing Place order twice sends the same one.
            'checkoutKey' => (string) Str::uuid(),
            'districts' => $districts->map(fn (District $district): array => [
                'id' => $district->id,
                'name' => $district->name,
                'cities' => $district->cities->map(fn (City $city): array => ['id' => $city->id, 'name' => $city->name])->values()->all(),
                // CHK-3: each method's price, for the district.
                'shipping' => array_map(fn (ShippingQuote $quote): array => [
                    'method' => $quote->method,
                    'label' => $quote->label,
                    'price' => $quote->price->rupees,
                    'priceFormatted' => $quote->price->format(),
                    'estimate' => $quote->estimate(),
                ], $quoter->available($district, $contents->totals->subtotal)),
            ])->values()->all(),
            'paymentMethods' => $payments->all(),
            'customer' => [
                'name' => $user->name ?? '',
                'email' => $user->email ?? '',
                'phone' => $user->phone ?? '',
            ],
        ]);
    }

    public function store(CheckoutRequest $request, Shopper $shopper, PlaceOrder $place, PaymentManager $payments): Response|RedirectResponse
    {
        try {
            $order = $place->handle($request->toData($shopper));
        } catch (BagIsEmpty) {
            return redirect()->route('bag.show');
        } catch (PriceChanged $exception) {
            throw ValidationException::withMessages(['total' => $exception->getMessage()]);
        } catch (BagNoLongerAvailable $exception) {
            throw ValidationException::withMessages(['bag' => $exception->getMessage()]);
        } catch (InvalidDeliveryAddress $exception) {
            throw ValidationException::withMessages(['city_id' => $exception->getMessage()]);
        } catch (ShippingUnavailable $exception) {
            throw ValidationException::withMessages(['shipping_method' => $exception->getMessage()]);
        }

        /** @var Payment $payment */
        $payment = $order->payment()->firstOrFail();
        $start = $payments->gateway($payment->gateway)->start($order, $payment);

        if ($start->needsRedirect()) {
            // Card details are entered on PayHere's page, never here (CHK-6).
            return Inertia::render('checkout/redirect', [
                'url' => $start->url,
                'fields' => $start->fields,
                'number' => $order->number,
            ]);
        }

        return redirect()->to($order->confirmationUrl());
    }
}
