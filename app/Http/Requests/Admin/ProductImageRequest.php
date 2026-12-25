<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Domain\Catalogue\Enums\ImageView;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class ProductImageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'view' => ['required', Rule::enum(ImageView::class)],
            'colour_id' => ['nullable', 'integer', Rule::exists('colours', 'id')],
            'alt' => ['nullable', 'string', 'max:200'],
        ];
    }
}
