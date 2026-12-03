<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Order\StoreOrderRequest;
use App\Http\Requests\Order\UpdateOrderRequest;
use App\Models\Customer;
use App\Models\Discount;
use App\Models\Order;
use App\Models\Product;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Веб-CRUD замовлень, тонкий контролер (лаб. 9).
 *
 * Демонструє обидва типи зв'язків через HTML-форми:
 *   1:M — покупець (select), M:M — знижки (група чекбоксів + sync() у сервісі).
 */
class OrderController extends Controller
{
    public function __construct(private readonly OrderService $orders) {}

    public function index(): View
    {
        $orders = Order::query()
            ->with(['customer.user:id,name', 'discounts:id,code,percent'])
            ->orderBy('id', 'desc')
            ->paginate(10);

        return view('manage.orders.index', ['orders' => $orders]);
    }

    public function show(Order $order): View
    {
        $order->load(['customer.user:id,name,email', 'items.product:id,name', 'payment', 'discounts']);

        return view('manage.orders.show', ['order' => $order]);
    }

    public function create(): View
    {
        return view('manage.orders.create', [
            'customers' => Customer::query()->with('user:id,name')->get(),
            'products' => Product::query()->where('is_active', true)->orderBy('name')->get(),
            'discounts' => Discount::query()->where('is_active', true)->orderBy('code')->get(),
        ]);
    }

    public function store(StoreOrderRequest $request): RedirectResponse
    {
        $order = $this->orders->create($request->validated());

        return redirect()
            ->route('manage.orders.show', $order->id)
            ->with('success', 'Замовлення '.$order->number.' успішно створено!');
    }

    public function edit(Order $order): View
    {
        $order->load(['items.product:id,name', 'discounts:id,code,percent']);

        return view('manage.orders.edit', [
            'order' => $order,
            'customers' => Customer::query()->with('user:id,name')->get(),
            'discounts' => Discount::query()->orderBy('code')->get(),
        ]);
    }

    public function update(UpdateOrderRequest $request, Order $order): RedirectResponse
    {
        $this->orders->update($order, $request->validated());

        return redirect()
            ->route('manage.orders.show', $order->id)
            ->with('success', 'Замовлення успішно оновлено!');
    }

    public function destroy(Order $order): RedirectResponse
    {
        $this->orders->delete($order);

        return redirect()
            ->route('manage.orders.index')
            ->with('success', 'Замовлення успішно видалено!');
    }
}
