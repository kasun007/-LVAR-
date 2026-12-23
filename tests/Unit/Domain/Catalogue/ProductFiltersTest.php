<?php

declare(strict_types=1);

use App\Domain\Catalogue\Data\ProductFilters;
use App\Domain\Catalogue\Enums\ProductSort;

const CATEGORIES = ['dresses', 'tops', 'shirts', 'trousers', 'skirts', 'accessories'];

it('CAT-6 shows all products sorted by Featured by default', function (): void {
    $filters = ProductFilters::fromQuery([], CATEGORIES);

    expect($filters->category)->toBeNull()
        ->and($filters->sort)->toBe(ProductSort::Featured)
        ->and($filters->page)->toBe(1);
});

it('CAT-6 reads a known category from the address', function (): void {
    expect(ProductFilters::fromQuery(['category' => 'dresses'], CATEGORIES)->category)->toBe('dresses');
});

it('CAT-6 ignores an unknown category', function (mixed $category): void {
    expect(ProductFilters::fromQuery(['category' => $category], CATEGORIES)->category)->toBeNull();
})->with([
    'unknown' => 'jackets',
    'empty' => '',
    'array' => [['dresses']],
    'number' => 7,
]);

it('CAT-6 reads a category whatever its case', function (): void {
    expect(ProductFilters::fromQuery(['category' => 'Dresses'], CATEGORIES)->category)->toBe('dresses');
});

it('CAT-7 reads every sort from the address', function (string $value, ProductSort $sort): void {
    expect(ProductFilters::fromQuery(['sort' => $value], CATEGORIES)->sort)->toBe($sort);
})->with([
    ['featured', ProductSort::Featured],
    ['newest', ProductSort::Newest],
    ['price-low-high', ProductSort::PriceLowHigh],
    ['price-high-low', ProductSort::PriceHighLow],
    ['bestselling', ProductSort::Bestselling],
]);

it('CAT-7 falls back to Featured for an unknown sort', function (mixed $sort): void {
    expect(ProductFilters::fromQuery(['sort' => $sort], CATEGORIES)->sort)->toBe(ProductSort::Featured);
})->with(['cheapest', '', [['newest']]]);

it('PAGE-3 lets New Arrivals default to newest first', function (): void {
    $filters = ProductFilters::fromQuery([], CATEGORIES, defaultSort: ProductSort::Newest);

    expect($filters->sort)->toBe(ProductSort::Newest);
});

it('reads the page and refuses pages below one', function (mixed $page, int $expected): void {
    expect(ProductFilters::fromQuery(['page' => $page], CATEGORIES)->page)->toBe($expected);
})->with([
    ['3', 3],
    ['0', 1],
    ['-2', 1],
    ['two', 1],
    [[['2']], 1],
]);

it('writes one official address, leaving defaults out', function (): void {
    expect(ProductFilters::fromQuery([], CATEGORIES)->toQuery())->toBe([])
        ->and(ProductFilters::fromQuery(['category' => 'tops', 'sort' => 'newest', 'page' => '2'], CATEGORIES)->toQuery())
        ->toBe(['category' => 'tops', 'sort' => 'newest', 'page' => 2]);
});

it('CAT-7 names every sort for the shopper', function (ProductSort $sort, string $label): void {
    expect($sort->label())->toBe($label);
})->with([
    [ProductSort::Featured, 'Featured'],
    [ProductSort::Newest, 'Newest'],
    [ProductSort::PriceLowHigh, 'Price: low to high'],
    [ProductSort::PriceHighLow, 'Price: high to low'],
    [ProductSort::Bestselling, 'Bestselling'],
]);
