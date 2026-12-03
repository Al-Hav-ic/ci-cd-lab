<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\Discount\StoreDiscountRequest;
use App\Models\Discount;
use App\Services\DiscountService;
use Illuminate\Http\JsonResponse;

/**
 * JSON-API знижок (лаб. 5–6), тонкий контролер (лаб. 9).
 */
class DiscountController extends Controller
{
    public function __construct(private readonly DiscountService $discounts) {}

    public function index(): JsonResponse
    {
        $discounts = Discount::query()
            ->withCount('orders')
            ->orderBy('valid_to')
            ->paginate(20);

        return response()->json([
            'status' => 'success',
            'data' => $discounts,
        ], 200);
    }

    public function store(StoreDiscountRequest $request): JsonResponse
    {
        $discount = $this->discounts->create($request->validated());

        return response()->json([
            'status' => 'created',
            'data' => $discount,
        ], 201);
    }
}
