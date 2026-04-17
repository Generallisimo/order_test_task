<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['required', 'email', 'max:255'],

            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],

            'delivery' => ['required', 'array'],
            'delivery.type' => ['required', Rule::in(['pickup', 'address'])],
            'delivery.pickup_point_id' => [
                Rule::requiredIf(fn () => $this->input('delivery.type') === 'pickup'),
                'nullable',
                'integer',
            ],
            'delivery.city' => [
                Rule::requiredIf(fn () => $this->input('delivery.type') === 'address'),
                'nullable',
                'string',
                'max:255',
            ],
            'delivery.street' => [
                Rule::requiredIf(fn () => $this->input('delivery.type') === 'address'),
                'nullable',
                'string',
                'max:255',
            ],
            'delivery.house' => [
                Rule::requiredIf(fn () => $this->input('delivery.type') === 'address'),
                'nullable',
                'string',
                'max:50',
            ],
            'delivery.apartment' => ['nullable', 'string', 'max:50'],

            'payment' => ['required', 'array'],
            'payment.type' => ['required', Rule::in(['card', 'credit'])],
            'payment.credit_provider' => [
                Rule::requiredIf(fn () => $this->input('payment.type') === 'credit'),
                'nullable',
                'string',
                'max:255',
            ],
            'payment.credit_term_months' => [
                Rule::requiredIf(fn () => $this->input('payment.type') === 'credit'),
                'nullable',
                'integer',
                'min:1',
            ],
        ];
    }
}
