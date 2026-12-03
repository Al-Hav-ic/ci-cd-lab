<?php

declare(strict_types=1);

namespace App\Services;

use App\DTO\ProductDTO;
use App\Jobs\SendProductCreatedNotificationJob;
use App\Models\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

/**
 * Сервісний шар Product (лаб. 9): уся бізнес-логіка без залежності від HTTP.
 *
 * Web-контролер (Blade) і API-контролер (JSON) викликають ті самі методи —
 * дублювання валідації, збереження та транзакцій між ними немає (DRY, SRP).
 */
class ProductService
{
    public function getPaginatedList(int $perPage = 10): LengthAwarePaginator
    {
        return Product::query()
            ->with([
                'category:id,name',
                'reviews' => static fn ($query) => $query->where('is_approved', true),
            ])
            ->latest('id')
            ->paginate($perPage);
    }

    /**
     * Створює товар атомарно; задачу в чергу ставимо ПІСЛЯ успішного коміту транзакції.
     */
    public function createProduct(ProductDTO $dto, ?int $userId = null): Product
    {
        $data = $dto->toArray();
        $data['user_id'] = $userId;

        $product = DB::transaction(fn (): Product => Product::create($data));

        SendProductCreatedNotificationJob::dispatch($product);

        return $product->load('category:id,name');
    }

    public function updateProduct(Product $product, ProductDTO $dto): Product
    {
        return DB::transaction(function () use ($product, $dto): Product {
            $product->update($dto->toArray());

            return $product->fresh(['category:id,name']);
        });
    }

    public function deleteProduct(Product $product): void
    {
        DB::transaction(fn () => $product->delete());
    }

    /**
     * Чистий бізнес-метод: ціна зі знижкою у відсотках (для Unit-тестів без БД).
     *
     * @throws \InvalidArgumentException якщо знижка поза межами 0–100 %
     */
    public function calculateDiscountedPrice(float $price, float $discountPercent): float
    {
        if ($discountPercent < 0 || $discountPercent > 100) {
            throw new \InvalidArgumentException('Відсоток знижки має бути в межах від 0 до 100.');
        }

        return round($price * (1 - $discountPercent / 100), 2);
    }
}
