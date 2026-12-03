<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Discount;
use Illuminate\Support\Facades\DB;

/**
 * Сервісний шар знижок (лаб. 9). Видалення знімає зв'язки M:M із замовленнями атомарно.
 */
class DiscountService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Discount
    {
        $data['usage_limit'] ??= 0;

        return Discount::create($data);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Discount $discount, array $data): Discount
    {
        $discount->update($data);

        return $discount;
    }

    public function delete(Discount $discount): void
    {
        DB::transaction(function () use ($discount): void {
            $discount->orders()->detach();
            $discount->delete();
        });
    }
}
