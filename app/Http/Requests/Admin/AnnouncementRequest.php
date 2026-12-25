<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/** NAV-6. */
final class AnnouncementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'text' => ['required_if:visible,true', 'nullable', 'string', 'max:120'],
            // A path in the store, such as /collections, or a full address.
            'href' => ['nullable', 'string', 'max:255', 'regex:/^(\/[^\s]*|https:\/\/[^\s]+)$/'],
            'visible' => ['boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'text.required_if' => 'Enter the announcement, or hide the bar.',
            'href.regex' => 'Enter a link starting with / for a page in the store, or with https://.',
        ];
    }
}
