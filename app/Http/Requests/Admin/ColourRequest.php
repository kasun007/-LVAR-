<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Domain\Catalogue\Enums\Size;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** ADM-4: add a colour, existing or new, in chosen sizes. */
final class ColourRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'colour_id' => ['nullable', 'required_without:name', 'integer', Rule::exists('colours', 'id')],
            'name' => ['nullable', 'required_without:colour_id', 'string', 'max:60', Rule::unique('colours', 'name')],
            'hex' => ['nullable', 'required_with:name', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'sizes' => ['required', 'array', 'min:1'],
            'sizes.*' => [Rule::enum(Size::class)],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'name.unique' => 'That colour already exists; choose it from the list.',
            'hex.regex' => 'Enter the swatch colour as # and six digits, such as #2b2927.',
            'sizes.required' => 'Choose at least one size.',
        ];
    }

    /** @return list<Size> */
    public function sizes(): array
    {
        return array_values(array_map(fn (mixed $size): Size => Size::from((string) $size), (array) $this->input('sizes')));
    }
}
