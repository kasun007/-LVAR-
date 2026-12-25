<?php

declare(strict_types=1);

namespace App\Http\Requests\Storefront;

use App\Domain\Bag\Actions\AddToBag;
use Illuminate\Foundation\Http\FormRequest;

final class UpdateBagItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'quantity' => ['required', 'integer', 'min:1', 'max:'.AddToBag::MAX_PER_LINE],
        ];
    }
}
