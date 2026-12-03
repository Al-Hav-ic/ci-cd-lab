<?php

declare(strict_types=1);

namespace App\Http\Requests\Review;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Валідація оновлення відгуку. Статус схвалення (is_approved) дозволено змінювати
 * лише модератору — це перевіряє ReviewService, а не поле форми.
 */
class UpdateReviewRequest extends FormRequest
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
        $review = $this->route('review');

        return [
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'customer_id' => [
                'required',
                'integer',
                'exists:customers,id',
                Rule::unique('reviews', 'customer_id')
                    ->where(static fn ($query) => $query->where('product_id', $productId))
                    ->ignore($review?->id),
            ],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'text' => ['required', 'string', 'min:10', 'max:1000'],
            'is_approved' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'customer_id.unique' => 'Цей покупець уже залишив відгук про обраний товар.',
        ];
    }
}
