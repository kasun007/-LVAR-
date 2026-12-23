<?php

declare(strict_types=1);

use App\Domain\Catalogue\Enums\ImageView;
use App\Domain\Catalogue\Enums\ProductLabel;
use App\Domain\Catalogue\Enums\ProductStatus;
use App\Domain\Catalogue\Enums\Size;

it('CAT-2 names the labels as shoppers see them', function (ProductLabel $label, string $text): void {
    expect($label->label())->toBe($text);
})->with([
    [ProductLabel::NewArrival, 'New arrival'],
    [ProductLabel::Bestseller, 'Bestseller'],
]);

it('shows only published products in the store', function (ProductStatus $status): void {
    expect($status->isVisibleInStore())->toBe($status === ProductStatus::Published);
})->with(ProductStatus::cases());

it('names every status for admins', function (ProductStatus $status, string $text): void {
    expect($status->label())->toBe($text);
})->with([
    [ProductStatus::Draft, 'Draft'],
    [ProductStatus::Published, 'Published'],
    [ProductStatus::Archived, 'Archived'],
]);

it('PDP-3 offers clothing in XS to XL', function (): void {
    expect(Size::clothing())->toBe([Size::XS, Size::S, Size::M, Size::L, Size::XL]);
});

it('orders sizes smallest first, with One size last', function (): void {
    $sizes = Size::cases();
    usort($sizes, fn (Size $a, Size $b): int => $a->position() <=> $b->position());

    expect($sizes)->toBe([Size::XS, Size::S, Size::M, Size::L, Size::XL, Size::OneSize]);
});

it('writes sizes in SKUs without spaces', function (Size $size, string $code): void {
    expect($size->code())->toBe($code);
})->with([
    [Size::M, 'M'],
    [Size::XL, 'XL'],
    [Size::OneSize, 'ONE'],
]);

it('PDP-1 names each image view', function (ImageView $view, string $text): void {
    expect($view->label())->toBe($text);
})->with([
    [ImageView::Front, 'Front'],
    [ImageView::Back, 'Back'],
    [ImageView::Detail, 'Detail'],
]);
