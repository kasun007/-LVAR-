<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Domain\Bag\Data\Shopper;
use App\Domain\Orders\Actions\RetryPayment;
use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The order confirmation (CHK-8). A guest reaches it through the order
 * number and its access token, never the number alone (DESIGN section 5).
 * The page reads the order from the database; it never decides that a
 * payment succeeded.
 */
final class OrderConfirmationController extends Controller
{
    public function show(string $number, string $token): Response
    {
        $order = $this->find($number, $token);
        $order->load(['items', 'payment']);

        return Inertia::render('orders/confirmation', [
            'order' => (new OrderResource($order))->resolve(),
            'retryUrl' => route('orders.retry', ['number' => $number, 'token' => $token], absolute: false),
        ]);
    }

    public function retry(string $number, string $token, Shopper $shopper, RetryPayment $retry): RedirectResponse
    {
        $retry->handle($this->find($number, $token), $shopper);

        return redirect()->route('checkout.show');
    }

    private function find(string $number, string $token): Order
    {
        $order = Order::query()->where('number', $number)->first();

        abort_unless($order instanceof Order && hash_equals($order->access_token, $token), 404);

        return $order;
    }
}
