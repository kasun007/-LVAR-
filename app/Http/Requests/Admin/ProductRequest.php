<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Domain\Catalogue\Data\ProductData;
use App\Domain\Catalogue\Enums\ProductLabel;
use App\Domain\Catalogue\Enums\ProductStatus;
use App\Domain\Shared\Money;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:160'],
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')],
            'description' => ['required', 'string', 'max:2000'],
            'information' => ['nullable', 'string', 'max:2000'],
            'fabric' => ['nullable', 'string', 'max:500'],
            'care' => ['nullable', 'string', 'max:500'],
            'price_lkr' => ['required', 'integer', 'min:0', 'max:10000000'],
            'label' => ['nullable', Rule::enum(ProductLabel::class)],
            'status' => ['required', Rule::enum(ProductStatus::class)],
            'is_featured' => ['boolean'],
            'collection_ids' => ['array'],
            'collection_ids.*' => ['integer', Rule::exists('collections', 'id')],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'price_lkr.integer' => 'Enter the price in whole rupees, without commas.',
        ];
    }

    public function toData(): ProductData
    {
        return new ProductData(
            name: trim($this->string('name')->toString()),
            categoryId: $this->integer('category_id'),
            description: trim($this->string('description')->toString()),
            information: $this->filled('information') ? trim($this->string('information')->toString()) : null,
            fabric: $this->filled('fabric') ? trim($this->string('fabric')->toString()) : null,
            care: $this->filled('care') ? trim($this->string('care')->toString()) : null,
            price: Money::lkr($this->integer('price_lkr')),
            label: $this->filled('label') ? ProductLabel::from($this->string('label')->toString()) : null,
            status: ProductStatus::from($this->string('status')->toString()),
            featured: $this->boolean('is_featured'),
            collectionIds: array_values(array_map('intval', (array) $this->input('collection_ids', []))),
        );
    }
}
