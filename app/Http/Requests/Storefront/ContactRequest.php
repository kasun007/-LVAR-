<?php

declare(strict_types=1);

namespace App\Http\Requests\Storefront;

use App\Rules\SriLankanPhone;
use Illuminate\Foundation\Http\FormRequest;

/** PAGE-4. */
final class ContactRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email:rfc', 'max:190'],
            'phone' => ['nullable', 'string', new SriLankanPhone],
            'message' => ['required', 'string', 'min:10', 'max:3000'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'name.required' => 'Enter your name.',
            'email.required' => 'Enter your email address, so we can reply.',
            'email.email' => 'Enter an email address like name@example.com.',
            'message.required' => 'Write your message.',
            'message.min' => 'Tell us a little more, so we can help.',
        ];
    }
}
