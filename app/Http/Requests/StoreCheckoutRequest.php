<?php

namespace App\Http\Requests;

use App\Models\Order;
use App\Models\PaymentBank;
use App\Support\Emirates;
use App\Support\SiteContent;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return SiteContent::cartEnabled();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $methods = [];
        if (SiteContent::codEnabled()) {
            $methods[] = Order::PAYMENT_COD;
        }
        if (SiteContent::bankTransferEnabled() && PaymentBank::query()->active()->exists()) {
            $methods[] = Order::PAYMENT_BANK_TRANSFER;
        }

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:50', 'regex:/^[0-9+\s()\-]{7,50}$/'],
            'company' => ['nullable', 'string', 'max:255'],
            'address_line1' => ['required', 'string', 'max:255'],
            'address_line2' => ['nullable', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:120'],
            'emirate' => $this->input('country') === 'United Arab Emirates'
                ? ['required', 'string', Rule::in(Emirates::values())]
                : ['nullable', 'string', 'max:120'],
            'country' => ['required', 'string', 'max:120'],
            'postal_code' => ['nullable', 'string', 'max:20'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'payment_method' => ['required', 'string', Rule::in($methods)],
            'payment_bank_id' => [
                Rule::requiredIf(fn () => $this->input('payment_method') === Order::PAYMENT_BANK_TRANSFER),
                'nullable',
                'integer',
                Rule::exists('payment_banks', 'id')->where(fn ($q) => $q->where('is_active', true)),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'address_line1' => 'address',
            'address_line2' => 'address line 2',
            'postal_code' => 'postal code',
            'payment_method' => 'payment method',
            'payment_bank_id' => 'bank account',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'phone.regex' => 'Enter a valid phone number (digits, spaces, +, or dashes).',
        ];
    }
}
