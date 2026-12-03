<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\CategoryHasProductsException;
use App\Models\Category;
use Illuminate\Support\Str;

/**
 * Сервісний шар довідника категорій (лаб. 9): slug, цілісність 1:M до Product.
 */
class CategoryService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Category
    {
        $data['slug'] ??= Str::slug((string) $data['name']);

        return Category::create($data);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Category $category, array $data): Category
    {
        $data['slug'] ??= Str::slug((string) $data['name']);

        $category->update($data);

        return $category;
    }

    /**
     * @throws CategoryHasProductsException якщо у категорії є товари (1:M)
     */
    public function delete(Category $category): void
    {
        if ($category->products()->exists()) {
            throw new CategoryHasProductsException;
        }

        $category->delete();
    }
}
