<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Order;
use App\Models\OrderEvent;
use App\Models\OrderItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * An order as the shopper sees it (CHK-8, PAGE-6). The access token is
 * never sent.
 *
 * @mixin Order
 */
final class OrderResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $payment = $this->resource->relationLoaded('payment') ? $this->payment : null;

        return [
            'number' => $this->number,
            'status' => $this->status->value,
            'statusLabel' => $this->status->label(),
            'placedAt' => ($this->placed_at ?? $this->created_at)->setTimezone((string) config('store.timezone'))->format('j M Y'),
            'email' => $this->email,
            'name' => $this->name,
            'address' => array_values(array_filter([$this->line_1, $this->line_2, $this->city, $this->district])),
            'shippingMethod' => $this->shipping_method === 'express' ? 'Express delivery' : 'Standard delivery',
            'paymentMethod' => (string) (config("payments.methods.{$this->payment_method}.label") ?? $this->payment_method),
            'paymentStatus' => $payment?->status->value,
            'subtotalFormatted' => $this->subtotal()->format(),
            'shippingFormatted' => $this->shipping()->format(),
            'totalFormatted' => $this->total()->format(),
            'items' => $this->items->map(fn (OrderItem $item): array => [
                'id' => $item->id,
                'name' => $item->name,
                'colour' => $item->colour,
                'size' => $item->size,
                'quantity' => $item->quantity,
                'unitPriceFormatted' => $item->unitPrice()->format(),
                'totalFormatted' => $item->total()->format(),
            ])->values()->all(),
            'events' => $this->resource->relationLoaded('events')
                ? $this->events->map(fn (OrderEvent $event): array => [
                    'status' => $event->to_status->label(),
                    'at' => $event->created_at->setTimezone((string) config('store.timezone'))->format('j M Y, g:i a'),
                ])->values()->all()
                : [],
        ];
    }
}
