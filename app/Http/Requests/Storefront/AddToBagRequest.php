<?php

declare(strict_types=1);

namespace App\Http\Requests\Storefront;

use App\Domain\Bag\Actions\AddToBag;
use Illuminate\Foundation\Http\FormRequest;

final class AddToBagRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'variant_id' => ['required', 'integer', 'exists:product_variants,id'],
            'quantity' => ['sometimes', 'integer', 'min:1', 'max:'.AddToBag::MAX_PER_LINE],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'variant_id.required' => 'Choose a size to add this to your bag.',
            'variant_id.exists' => 'This size is no longer available.',
        ];
    }
}
