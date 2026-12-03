<?php

declare(strict_types=1);

namespace App\Http\Requests\Review;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Валідація створення відгуку. Пара (product_id, customer_id) унікальна — перевірка
 * тут, а не в контролері, щоб не віддавати 500 від БД.
 *
 * Поле is_approved сюди не входить: клієнт не може схвалити відгук сам (лаб. 7–9).
 */
class StoreReviewRequest extends FormRequest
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
        $productId = $this->input('product_id');

        return [
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'customer_id' => [
                'required',
                'integer',
                'exists:customers,id',
                Rule::unique('reviews', 'customer_id')
                    ->where(static fn ($query) => $query->where('product_id', $productId)),
            ],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'text' => ['required', 'string', 'min:10', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'customer_id.unique' => 'Цей покупець уже залишив відгук про обраний товар.',
        ];
    }
}
