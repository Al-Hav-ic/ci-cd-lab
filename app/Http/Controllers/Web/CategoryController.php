<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Exceptions\CategoryHasProductsException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Category\StoreCategoryRequest;
use App\Http\Requests\Category\UpdateCategoryRequest;
use App\Models\Category;
use App\Services\CategoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Веб-CRUD довідника категорій (1:M до Product), тонкий контролер (лаб. 9).
 */
class CategoryController extends Controller
{
    public function __construct(private readonly CategoryService $categories) {}

    public function index(): View
    {
        $categories = Category::query()
            ->withCount('products')
            ->orderBy('name')
            ->paginate(10);

        return view('manage.categories.index', ['categories' => $categories]);
    }

    public function create(): View
    {
        return view('manage.categories.create');
    }

    public function store(StoreCategoryRequest $request): RedirectResponse
    {
        $this->categories->create($this->data($request));

        return redirect()
            ->route('manage.categories.index')
            ->with('success', 'Категорію успішно створено!');
    }

    public function edit(Category $category): View
    {
        return view('manage.categories.edit', ['category' => $category]);
    }

    public function update(UpdateCategoryRequest $request, Category $category): RedirectResponse
    {
        $this->categories->update($category, $this->data($request));

        return redirect()
            ->route('manage.categories.index')
            ->with('success', 'Категорію успішно оновлено!');
    }

    public function destroy(Category $category): RedirectResponse
    {
        try {
            $this->categories->delete($category);
        } catch (CategoryHasProductsException $e) {
            return redirect()
                ->route('manage.categories.index')
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('manage.categories.index')
            ->with('success', 'Категорію успішно видалено!');
    }

    /**
     * Чекбокс is_active: відсутній у запиті означає «вимкнено».
     *
     * @return array<string, mixed>
     */
    private function data(Request $request): array
    {
        return [...$request->validated(), 'is_active' => $request->boolean('is_active')];
    }
}
