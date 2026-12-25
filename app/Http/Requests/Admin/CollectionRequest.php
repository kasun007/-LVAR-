<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class CollectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:80'],
            'story' => ['nullable', 'string', 'max:1000'],
            'is_visible' => ['boolean'],
            'product_ids' => ['array'],
            'product_ids.*' => ['integer', 'distinct', Rule::exists('products', 'id')],
            'hero' => ['nullable', 'file', 'mimetypes:image/jpeg', 'max:10240'],
        ];
    }

    /** @return list<int> */
    public function productIds(): array
    {
        return array_values(array_map('intval', (array) $this->input('product_ids', [])));
    }
}
