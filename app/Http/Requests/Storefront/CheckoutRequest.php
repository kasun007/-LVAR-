<?php

declare(strict_types=1);

namespace App\Http\Requests\Storefront;

use App\Domain\Bag\Data\Shopper;
use App\Domain\Orders\Data\PlaceOrderData;
use App\Domain\Shared\PhoneNumber;
use App\Rules\SriLankanPhone;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** CHK-1 to CHK-4: every field checked, with mistakes explained beside it. */
final class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<string|ValidationRule|\Illuminate\Validation\Rules\In|\Illuminate\Validation\Rules\Exists>> */
    public function rules(): array
    {
        return [
            'checkout_key' => ['required', 'uuid'],
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email:rfc', 'max:190'],
            'phone' => ['required', 'string', new SriLankanPhone],
            'line_1' => ['required', 'string', 'max:190'],
            'line_2' => ['nullable', 'string', 'max:190'],
            'district_id' => ['required', 'integer', Rule::exists('districts', 'id')],
            'city_id' => ['required', 'integer', Rule::exists('cities', 'id')->where('district_id', $this->integer('district_id'))],
            'shipping_method' => ['required', 'string', Rule::in(['standard', 'express'])],
            'payment_method' => ['required', 'string', Rule::in(array_keys((array) config('payments.methods')))],
            'expected_total' => ['nullable', 'integer', 'min:0'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'name.required' => 'Enter your full name.',
            'email.required' => 'Enter your email address, so we can send your confirmation.',
            'email.email' => 'Enter an email address like name@example.com.',
            'phone.required' => 'Enter a phone number for the courier.',
            'line_1.required' => 'Enter the street address.',
            'district_id.required' => 'Choose a district.',
            'city_id.required' => 'Choose a city.',
            'city_id.exists' => 'Choose a city in the district you selected.',
            'shipping_method.*' => 'Choose a delivery method.',
            'payment_method.*' => 'Choose a payment method.',
        ];
    }

    public function toData(Shopper $shopper): PlaceOrderData
    {
        return new PlaceOrderData(
            checkoutKey: $this->string('checkout_key')->toString(),
            shopper: $shopper,
            name: trim($this->string('name')->toString()),
            email: mb_strtolower(trim($this->string('email')->toString())),
            phone: PhoneNumber::parse($this->string('phone')->toString()),
            line1: trim($this->string('line_1')->toString()),
            line2: $this->filled('line_2') ? trim($this->string('line_2')->toString()) : null,
            districtId: $this->integer('district_id'),
            cityId: $this->integer('city_id'),
            shippingMethod: $this->string('shipping_method')->toString(),
            paymentMethod: $this->string('payment_method')->toString(),
            expectedTotal: $this->filled('expected_total') ? $this->integer('expected_total') : null,
        );
    }
}
