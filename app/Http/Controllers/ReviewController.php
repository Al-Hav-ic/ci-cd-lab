<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\Review\StoreReviewRequest;
use App\Models\Review;
use App\Services\ReviewService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * JSON-API відгуків (лаб. 5–6), тонкий контролер (лаб. 9).
 *
 * Раніше клієнт міг передати is_approved=true і обійти модерацію. Тепер створення
 * завжди «на модерації» (ReviewService::create) — той самий захист, що й у Web.
 */
class ReviewController extends Controller
{
    public function __construct(private readonly ReviewService $reviews) {}

    public function index(Request $request): JsonResponse
    {
        $reviews = Review::query()
            ->with([
                'product:id,name,price',
                'customer.user:id,name',
            ])
            ->when(
                $request->filled('product_id'),
                static fn ($query) => $query->where('product_id', $request->integer('product_id')),
            )
            ->when(
                $request->boolean('approved_only', false),
                static fn ($query) => $query->where('is_approved', true),
            )
            ->latest()
            ->paginate(20);

        return response()->json([
            'status' => 'success',
            'data' => $reviews,
        ], 200);
    }

    public function store(StoreReviewRequest $request): JsonResponse
    {
        $review = $this->reviews->create($request->validated());
        $review->load('customer.user:id,name', 'product:id,name');

        return response()->json([
            'status' => 'created',
            'data' => $review,
        ], 201);
    }
}
