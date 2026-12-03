<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\DTO\ProductDTO;
use App\Http\Controllers\Controller;
use App\Http\Requests\Product\StoreProductRequest;
use App\Http\Requests\Product\UpdateProductRequest;
use App\Models\Category;
use App\Models\Product;
use App\Services\ProductService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Веб-CRUD головної сутності Product (лаб. 7), тонкий контролер (лаб. 9).
 *
 * Контролер лише: приймає запит, перевіряє Policy, викликає ProductService
 * і повертає Blade-представлення або redirect. Бізнес-логіка — у сервісі.
 */
class ProductController extends Controller
{
    public function __construct(private readonly ProductService $productService) {}

    public function index(): View
    {
        return view('shop.index', [
            'products' => $this->productService->getPaginatedList(),
        ]);
    }

    public function show(Product $product): View
    {
        $product->load(['category:id,name', 'reviews.customer.user:id,name']);

        return view('shop.show', ['product' => $product]);
    }

    public function create(): View
    {
        return view('shop.create', [
            'categories' => Category::query()->orderBy('name')->get(),
        ]);
    }

    public function store(StoreProductRequest $request): RedirectResponse
    {
        $this->authorize('create', Product::class);

        $this->productService->createProduct(
            ProductDTO::fromArray($request->validated()),
            $request->user()->id,
        );

        return redirect()
            ->route('shop.index')
            ->with('success', 'Товар успішно створено!');
    }

    public function edit(Product $product): View
    {
        $this->authorize('update', $product);

        return view('shop.edit', [
            'product' => $product,
            'categories' => Category::query()->orderBy('name')->get(),
        ]);
    }

    public function update(UpdateProductRequest $request, Product $product): RedirectResponse
    {
        $this->authorize('update', $product);

        $this->productService->updateProduct(
            $product,
            ProductDTO::fromArray($request->validated()),
        );

        return redirect()
            ->route('shop.index')
            ->with('success', 'Товар успішно оновлено!');
    }

    public function destroy(Product $product): RedirectResponse
    {
        $this->authorize('delete', $product);

        $this->productService->deleteProduct($product);

        return redirect()
            ->route('shop.index')
            ->with('success', 'Товар успішно видалено!');
    }
}
