<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\Order\StoreOrderRequest;
use App\Http\Requests\Order\SyncOrderDiscountsRequest;
use App\Http\Requests\Order\UpdateOrderStatusRequest;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;

/**
 * JSON-API замовлень (лаб. 5–6), тонкий контролер (лаб. 9): логіка — в OrderService,
 * та сама, що й у Web-контролері. Дубля recalculateTotals більше немає.
 */
class OrderController extends Controller
{
    public function __construct(private readonly OrderService $orders) {}

    /**
     * Список замовлень із жадібним завантаженням усіх зв'язків.
     */
    public function index(): JsonResponse
    {
        $orders = Order::query()
            ->with([
                'customer.user:id,name,email',
                'items.product:id,name',
                'payment',
                'discounts:id,code,percent',
            ])
            ->latest()
            ->paginate(15);

        return response()->json([
            'status' => 'success',
            'data' => $orders,
        ], 200);
    }

    public function show(Order $order): JsonResponse
    {
        $order->load([
            'customer.user:id,name,email',
            'items.product:id,name,price',
            'payment',
            'discounts:id,code,percent',
        ]);

        return response()->json([
            'status' => 'success',
            'data' => $order,
        ], 200);
    }

    public function store(StoreOrderRequest $request): JsonResponse
    {
        $order = $this->orders->create($request->validated());

        return response()->json([
            'status' => 'created',
            'data' => $order,
        ], 201);
    }

    /**
     * Синхронізація зв'язку M:M: залишає лише передані знижки.
     */
    public function syncDiscounts(SyncOrderDiscountsRequest $request, Order $order): JsonResponse
    {
        $order = $this->orders->syncDiscounts($order, $request->validated()['discount_ids']);

        return response()->json([
            'status' => 'synced',
            'data' => $order,
        ], 200);
    }

    public function updateStatus(UpdateOrderStatusRequest $request, Order $order): JsonResponse
    {
        $order = $this->orders->updateStatus($order, $request->validated()['status']);

        return response()->json([
            'status' => 'updated',
            'data' => $order,
        ], 200);
    }
}
