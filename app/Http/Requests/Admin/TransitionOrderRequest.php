<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Domain\Orders\Enums\OrderStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** ADM-8: the new status, an optional note, and whether a return goes back into stock. */
final class TransitionOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(OrderStatus::class)],
            'note' => ['nullable', 'string', 'max:250'],
            'restock' => ['boolean'],
        ];
    }
}
