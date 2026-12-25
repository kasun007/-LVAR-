<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Http\Requests\Storefront\AccountProfileRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/** PAGE-6: profile and order history. Customers see only their own orders. */
final class AccountController extends Controller
{
    public function index(#[CurrentUser] User $user): Response
    {
        $orders = $user->orders()->with('items')->latest('id')->get();

        return Inertia::render('storefront/account/index', [
            'profile' => ['name' => $user->name, 'email' => $user->email, 'phone' => $user->phone ?? ''],
            'orders' => $orders->map(fn (Order $order): array => [
                ...(new OrderResource($order))->resolve(),
                'url' => route('account.orders.show', $order->number, absolute: false),
            ])->all(),
        ]);
    }

    public function show(string $number): Response
    {
        $order = Order::query()->where('number', $number)->with(['items', 'events', 'payment'])->firstOrFail();

        // ADM-8: the customer sees the status the admin set.
        Gate::authorize('view', $order);

        return Inertia::render('storefront/account/order', [
            'order' => (new OrderResource($order))->resolve(),
        ]);
    }

    public function update(AccountProfileRequest $request, #[CurrentUser] User $user): RedirectResponse
    {
        $user->forceFill([
            'name' => trim($request->string('name')->toString()),
            'phone' => $request->phone(),
        ])->save();

        return back()->with('status', 'Your details are saved.');
    }
}
