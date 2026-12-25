<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Domain\Orders\Actions\TransitionOrder;
use App\Domain\Orders\Enums\OrderStatus;
use App\Domain\Orders\Exceptions\InvalidTransition;
use App\Domain\Orders\Queries\OrderSearchQuery;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\TransitionOrderRequest;
use App\Http\Resources\Admin\OrderRowResource;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** ADM-7, ADM-8: orders searched, filtered and moved along. */
final class OrderController extends Controller
{
    public function index(Request $request, OrderSearchQuery $search): Response
    {
        Gate::authorize('viewAny', Order::class);

        $status = OrderStatus::tryFrom($request->string('status')->toString());
        $from = $this->date($request->string('from')->toString());
        $to = $this->date($request->string('to')->toString());
        $orders = $search->handle($request->string('search')->toString(), $status, $from, $to);

        return Inertia::render('admin/orders/index', [
            'filters' => [
                'search' => $request->string('search')->toString(),
                'status' => $status?->value,
                'from' => $from?->format('Y-m-d'),
                'to' => $to?->format('Y-m-d'),
            ],
            'statuses' => array_map(fn (OrderStatus $status): array => ['value' => $status->value, 'label' => $status->label()], OrderStatus::cases()),
            'orders' => [
                'data' => OrderRowResource::collection(collect($orders->items()))->resolve(),
                'links' => ['previous' => $orders->previousPageUrl(), 'next' => $orders->nextPageUrl()],
                'total' => $orders->total(),
            ],
        ]);
    }

    public function show(string $number): Response
    {
        $order = Order::query()->where('number', $number)->with(['items', 'payment', 'events.user', 'user'])->firstOrFail();
        Gate::authorize('view', $order);

        return Inertia::render('admin/orders/show', [
            'order' => [
                ...(new OrderResource($order))->resolve(),
                'phone' => $order->phone,
                'customerUrl' => $order->user_id === null ? null : route('admin.customers.show', $order->user_id, absolute: false),
                'payment' => $order->payment === null ? null : [
                    'gateway' => $order->payment->gateway,
                    'status' => $order->payment->status->value,
                    'reference' => $order->payment->gateway_reference,
                ],
                'next' => array_map(fn (OrderStatus $status): array => ['value' => $status->value, 'label' => $status->label()], $order->status->next()),
                'history' => $order->events->map(fn ($event): array => [
                    'status' => $event->to_status->label(),
                    'by' => $event->user->name ?? 'Store',
                    'note' => $event->note,
                    'at' => $event->created_at->setTimezone((string) config('store.timezone'))->format('j M Y, g:i a'),
                ])->values()->all(),
            ],
        ]);
    }

    public function transition(TransitionOrderRequest $request, string $number, TransitionOrder $transition): RedirectResponse
    {
        $order = Order::query()->where('number', $number)->firstOrFail();
        Gate::authorize('update', Order::class);

        $to = OrderStatus::from($request->string('status')->toString());

        try {
            $transition->handle(
                $order,
                $to,
                (int) $request->user()?->getAuthIdentifier(),
                $request->filled('note') ? $request->string('note')->toString() : null,
                $request->boolean('restock'),
            );
        } catch (InvalidTransition $exception) {
            throw ValidationException::withMessages(['status' => $exception->getMessage()]);
        }

        return back()->with('status', "Order {$order->number} is now {$to->label()}.");
    }

    private function date(string $value): ?CarbonImmutable
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1 ? CarbonImmutable::createFromFormat('Y-m-d', $value) ?: null : null;
    }
}
