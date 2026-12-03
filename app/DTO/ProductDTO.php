<?php

declare(strict_types=1);

namespace App\DTO;

/**
 * Data Transfer Object для створення та оновлення товару (лаб. 9).
 *
 * Єдина «форма» даних між FormRequest, сервісом і Eloquent-моделлю: сервіс
 * не залежить від Illuminate\Http\Request, а контролери не формують масиви вручну.
 */
final readonly class ProductDTO
{
    public function __construct(
        public string $name,
        public string $sku,
        public float $price,
        public int $stockQty,
        public int $categoryId,
        public ?string $description = null,
        public bool $isActive = true,
    ) {}

    /**
     * @param  array<string, mixed>  $data  Дані, перевірені FormRequest::validated()
     */
    public static function fromArray(array $data): self
    {
        return new self(
            name: (string) $data['name'],
            sku: (string) $data['sku'],
            price: (float) $data['price'],
            stockQty: (int) $data['stock_qty'],
            categoryId: (int) $data['category_id'],
            description: isset($data['description']) ? (string) $data['description'] : null,
            isActive: (bool) ($data['is_active'] ?? true),
        );
    }

    /**
     * @return array<string, mixed> Масив для Product::create() / update()
     */
    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'sku' => $this->sku,
            'price' => $this->price,
            'stock_qty' => $this->stockQty,
            'category_id' => $this->categoryId,
            'description' => $this->description,
            'is_active' => $this->isActive,
        ];
    }
}
