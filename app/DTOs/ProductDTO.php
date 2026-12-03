<?php

declare(strict_types=1);

namespace App\DTOs;

/**
 * Data Transfer Object for product create/update operations.
 * Keeps controllers thin and centralizes payload shape.
 */
final class ProductDTO
{
    public function __construct(
        public readonly string $name,
        public readonly string $sku,
        public readonly float $price,
        public readonly int $stockQty,
        public readonly int $categoryId,
        public readonly ?string $description = null,
        public readonly bool $isActive = true,
    ) {}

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
