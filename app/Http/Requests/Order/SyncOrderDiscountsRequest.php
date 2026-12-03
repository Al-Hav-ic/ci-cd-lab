<?php

declare(strict_types=1);

namespace App\Http\Requests\Order;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Валідація PUT /orders/{order}/discounts: повний список знижок (M:M sync).
 */
class SyncOrderDiscountsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'discount_ids' => ['present', 'array'],
            'discount_ids.*' => ['integer', 'exists:discounts,id'],
        ];
    }
}
