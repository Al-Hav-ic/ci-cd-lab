<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Review;
use App\Models\User;

/**
 * Сервісний шар відгуків (лаб. 9). Правила модерації живуть тут, а не в контролерах:
 * клієнт не може схвалити власний відгук ні через Web, ні через API.
 *
 * Унікальність пари (product_id, customer_id) перевіряє StoreReviewRequest/UpdateReviewRequest.
 */
class ReviewService
{
    /**
     * Новий відгук завжди потрапляє на модерацію, що б не було надіслано клієнтом.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Review
    {
        return Review::create([
            ...$data,
            'is_approved' => false,
        ]);
    }

    /**
     * Змінювати статус схвалення може лише модератор (admin/moderator).
     *
     * @param  array<string, mixed>  $data
     */
    public function update(Review $review, array $data, ?User $actor): Review
    {
        $data['is_approved'] = $actor?->isModerator()
            ? (bool) ($data['is_approved'] ?? false)
            : $review->is_approved;

        $review->update($data);

        return $review;
    }

    public function delete(Review $review): void
    {
        $review->delete();
    }
}
