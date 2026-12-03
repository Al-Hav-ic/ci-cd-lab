<?php

declare(strict_types=1);

namespace App\Services;

use App\DTOs\ProductDTO;
use App\Jobs\SendProductCreatedNotificationJob;
use App\Models\Product;
use Illuminate\Support\Facades\DB;

class ProductService
{
    public function create(ProductDTO $dto, ?int $userId = null): Product
    {
        // Тестовий виняток для перевірки інтеграції Sentry (лабораторна №9):
        // викликається через браузер або API-клієнт у локальному середовищі.
        if (app()->isLocal()) {
            throw new \RuntimeException('Тестовий виняток для перевірки інтеграції Sentry (ЛР No9)');
        }

        $data = $dto->toArray();

        if ($userId !== null) {
            $data['user_id'] = $userId;
        }

        // Атомарне збереження + диспетчеринг фонової задачі після транзакції (лаб. 9).
        $product = DB::transaction(function () use ($data): Product {
            return Product::create($data);
        });

        SendProductCreatedNotificationJob::dispatch($product);

        return $product;
    }

    public function update(Product $product, ProductDTO $dto): Product
    {
        $product->update($dto->toArray());

        return $product->fresh();
    }
}
