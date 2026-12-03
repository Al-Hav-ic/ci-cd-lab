<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Сервісний шар замовлень (лаб. 9): єдина реалізація для Web (/manage/orders)
 * і legacy JSON API (/orders). Раніше було дві копії recalculateTotals — з різними
 * правилами; тепер одна, з урахуванням знижки на позицію.
 */
class OrderService
{
    /**
     * @param  array{customer_id: int, delivery_address?: ?string, items: list<array{product_id: int, quantity: int}>, discount_ids?: list<int>}  $data
     */
    public function create(array $data): Order
    {
        $order = DB::transaction(function () use ($data): Order {
            $order = Order::create([
                'number' => 'ORD-'.now()->format('Ymd').'-'.Str::upper(Str::random(6)),
                'customer_id' => $data['customer_id'],
                'status' => 'pending',
                'delivery_address' => $data['delivery_address'] ?? null,
            ]);

            foreach ($data['items'] as $row) {
                $product = Product::findOrFail((int) $row['product_id']);

                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'quantity' => (int) $row['quantity'],
                    'unit_price' => $product->price,
                ]);
            }

            // Синхронізація M:M з проміжною таблицею discount_order.
            $order->discounts()->sync($data['discount_ids'] ?? []);
            $this->recalculateTotals($order);

            return $order;
        });

        return $order->load(['customer.user:id,name,email', 'items', 'payment', 'discounts']);
    }

    /**
     * @param  array{customer_id: int, delivery_address?: ?string, status: string, discount_ids?: list<int>}  $data
     */
    public function update(Order $order, array $data): Order
    {
        DB::transaction(function () use ($order, $data): void {
            $order->update([
                'customer_id' => $data['customer_id'],
                'delivery_address' => $data['delivery_address'] ?? null,
                'status' => $data['status'],
            ]);

            $order->discounts()->sync($data['discount_ids'] ?? []);
            $this->recalculateTotals($order);
        });

        return $order->refresh();
    }

    /**
     * Синхронізація M:M: залишає лише передані знижки (PUT /orders/{id}/discounts).
     *
     * @param  list<int>  $discountIds
     */
    public function syncDiscounts(Order $order, array $discountIds): Order
    {
        return DB::transaction(function () use ($order, $discountIds): Order {
            $order->discounts()->sync($discountIds);
            $this->recalculateTotals($order);

            return $order->load(['items', 'discounts:id,code,percent']);
        });
    }

    public function updateStatus(Order $order, string $status): Order
    {
        $order->update(['status' => $status]);

        return $order;
    }

    public function delete(Order $order): void
    {
        DB::transaction(function () use ($order): void {
            $order->discounts()->detach();
            $order->items()->delete();
            $order->delete();
        });
    }

    /**
     * Підсумки: сума позицій зі знижкою на позицію, мінус сумарний відсоток знижок замовлення.
     */
    private function recalculateTotals(Order $order): void
    {
        $order->loadMissing('items', 'discounts');

        // order_items.discount — відсоток: ціна рядка = quantity * unit_price * (1 - discount / 100).
        $subtotal = $order->items->sum(
            static fn (OrderItem $item): float => $item->quantity
                * $item->unit_price
                * (1 - $item->discount / 100),
        );

        $subtotal = round((float) $subtotal, 2);
        $percent = min(100.0, (float) $order->discounts->sum('percent'));
        $discountAmount = round($subtotal * $percent / 100, 2);

        $order->update([
            'total_amount' => round($subtotal - $discountAmount, 2),
            'discount_amount' => $discountAmount,
        ]);
    }
}
