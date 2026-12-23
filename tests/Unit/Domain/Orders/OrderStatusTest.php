<?php

declare(strict_types=1);

use App\Domain\Orders\Enums\OrderStatus;

it('ADM-8 allows only listed status changes', function (OrderStatus $from, OrderStatus $to): void {
    $allowed = [
        'payment_pending' => ['placed', 'cancelled'],
        'placed' => ['confirmed', 'cancelled'],
        'confirmed' => ['packed', 'cancelled'],
        'packed' => ['shipped', 'cancelled'],
        'shipped' => ['delivered', 'returned'],
        'delivered' => ['returned'],
        'cancelled' => [],
        'returned' => [],
    ];

    expect($from->canBecome($to))->toBe(in_array($to->value, $allowed[$from->value], true));
})->with(OrderStatus::cases())->with(OrderStatus::cases());

it('has exactly eight statuses, giving 64 pairs to check', function (): void {
    expect(OrderStatus::cases())->toHaveCount(8);
});

it('never lets a status become itself', function (OrderStatus $status): void {
    expect($status->canBecome($status))->toBeFalse();
})->with(OrderStatus::cases());

it('treats cancelled and returned as final', function (OrderStatus $status): void {
    expect($status->isFinal())->toBeTrue()
        ->and($status->next())->toBe([]);
})->with([OrderStatus::Cancelled, OrderStatus::Returned]);

it('ADM-8 names every status in plain words for customers and admins', function (OrderStatus $status, string $label): void {
    expect($status->label())->toBe($label);
})->with([
    [OrderStatus::PaymentPending, 'Payment pending'],
    [OrderStatus::Placed, 'Placed'],
    [OrderStatus::Confirmed, 'Confirmed'],
    [OrderStatus::Packed, 'Packed'],
    [OrderStatus::Shipped, 'Shipped'],
    [OrderStatus::Delivered, 'Delivered'],
    [OrderStatus::Cancelled, 'Cancelled'],
    [OrderStatus::Returned, 'Returned'],
]);

it('returns stock only when an order is cancelled', function (OrderStatus $status): void {
    expect($status->returnsStock())->toBe($status === OrderStatus::Cancelled);
})->with(OrderStatus::cases());
