<?php

declare(strict_types=1);

namespace App\Http\Resources\Admin;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Order */
final class OrderRowResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'number' => $this->number,
            'url' => route('admin.orders.show', $this->number, absolute: false),
            'date' => $this->created_at->setTimezone((string) config('store.timezone'))->format('j M Y'),
            'customer' => $this->name,
            'status' => $this->status->value,
            'statusLabel' => $this->status->label(),
            'total' => $this->total()->format(),
            'paymentMethod' => (string) (config("payments.methods.{$this->payment_method}.label") ?? $this->payment_method),
        ];
    }
}
