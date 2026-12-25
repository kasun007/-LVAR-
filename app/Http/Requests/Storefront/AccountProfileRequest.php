<?php

declare(strict_types=1);

namespace App\Http\Requests\Storefront;

use App\Domain\Shared\PhoneNumber;
use App\Rules\SriLankanPhone;
use Illuminate\Foundation\Http\FormRequest;

final class AccountProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', new SriLankanPhone],
        ];
    }

    public function phone(): ?string
    {
        return $this->filled('phone') ? PhoneNumber::parse($this->string('phone')->toString())->e164 : null;
    }
}
