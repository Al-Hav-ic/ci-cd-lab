<?php

declare(strict_types=1);

namespace App\Http\Requests\Order;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Валідація створення замовлення — спільна для Web (/manage/orders) і API (/orders).
 *
 * Веб-форма надсилає одну позицію (product_id + quantity), API — масив items.
 * prepareForValidation() приводить веб-форму до того самого вигляду, тож правила одні.
 */
class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (! $this->has('items') && $this->filled('product_id')) {
            $this->merge([
                'items' => [[
                    'product_id' => $this->input('product_id'),
                    'quantity' => $this->input('quantity'),
                ]],
            ]);
        }
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'customer_id' => ['required', 'integer', 'exists:customers,id'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'distinct', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:99'],
            'discount_ids' => ['nullable', 'array'],
            'discount_ids.*' => ['integer', 'exists:discounts,id'],
            'delivery_address' => ['nullable', 'string', 'max:255'],
        ];
    }
}
