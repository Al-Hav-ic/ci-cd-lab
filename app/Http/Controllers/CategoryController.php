<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\Category\StoreCategoryRequest;
use App\Models\Category;
use App\Services\CategoryService;
use Illuminate\Http\JsonResponse;

/**
 * JSON-API категорій (лаб. 5–6), тонкий контролер (лаб. 9).
 */
class CategoryController extends Controller
{
    public function __construct(private readonly CategoryService $categories) {}

    public function index(): JsonResponse
    {
        $categories = Category::query()
            ->withCount('products')
            ->with('parent:id,name')
            ->orderBy('sort_order')
            ->paginate(15);

        return response()->json([
            'status' => 'success',
            'data' => $categories,
        ], 200);
    }

    public function show(Category $category): JsonResponse
    {
        $category->load([
            'parent:id,name',
            'children:id,name,parent_id',
            'products' => static fn ($query) => $query->withCount('reviews'),
        ]);

        return response()->json([
            'status' => 'success',
            'data' => $category,
        ], 200);
    }

    public function store(StoreCategoryRequest $request): JsonResponse
    {
        $category = $this->categories->create($request->validated());

        return response()->json([
            'status' => 'created',
            'data' => $category,
        ], 201);
    }
}
