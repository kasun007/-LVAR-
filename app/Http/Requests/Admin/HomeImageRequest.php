<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Domain\Settings\Actions\UpdateHomeImage;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class HomeImageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'key' => ['required', Rule::in(UpdateHomeImage::KEYS)],
            'image' => ['nullable', 'file', 'mimetypes:image/jpeg,image/png,image/webp', 'max:10240'],
            'alt' => ['required', 'string', 'max:200'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['alt.required' => 'Describe the picture for people who cannot see it.'];
    }
}
