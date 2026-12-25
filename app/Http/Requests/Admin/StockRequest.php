<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/** ADM-4, ADM-6: stock for each colour and size, as whole numbers. */
final class StockRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'stock' => ['required', 'array', 'min:1'],
            'stock.*' => ['required', 'integer', 'min:0', 'max:100000'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['stock.*.*' => 'Enter stock as a whole number of 0 or more.'];
    }

    /** @return array<int, int> */
    public function stock(): array
    {
        $stock = [];

        foreach ((array) $this->input('stock') as $variantId => $count) {
            $stock[(int) $variantId] = (int) $count;
        }

        return $stock;
    }
}
