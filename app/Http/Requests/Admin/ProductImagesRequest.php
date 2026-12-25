<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Domain\Catalogue\Enums\ImageView;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** ADM-2: JPEG, PNG or WebP, up to 10 MB each (DESIGN section 5). */
final class ProductImagesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'images' => ['required', 'array', 'min:1', 'max:12'],
            'images.*' => ['file', 'mimetypes:image/jpeg,image/png,image/webp', 'max:10240'],
            'view' => ['required', Rule::enum(ImageView::class)],
            'colour_id' => ['nullable', 'integer', Rule::exists('colours', 'id')],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'images.*.mimetypes' => 'Choose JPEG, PNG or WebP images.',
            'images.*.max' => 'Each image must be 10 MB or less.',
        ];
    }
}
