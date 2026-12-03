<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Discount\StoreDiscountRequest;
use App\Http\Requests\Discount\UpdateDiscountRequest;
use App\Models\Discount;
use App\Services\DiscountService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Веб-CRUD знижок (M:M до Order через discount_order), тонкий контролер (лаб. 9).
 */
class DiscountController extends Controller
{
    public function __construct(private readonly DiscountService $discounts) {}

    public function index(): View
    {
        $discounts = Discount::query()
            ->withCount('orders')
            ->orderBy('id', 'desc')
            ->paginate(10);

        return view('manage.discounts.index', ['discounts' => $discounts]);
    }

    public function create(): View
    {
        return view('manage.discounts.create');
    }

    public function store(StoreDiscountRequest $request): RedirectResponse
    {
        $this->discounts->create($this->data($request));

        return redirect()
            ->route('manage.discounts.index')
            ->with('success', 'Знижку успішно створено!');
    }

    public function edit(Discount $discount): View
    {
        return view('manage.discounts.edit', ['discount' => $discount]);
    }

    public function update(UpdateDiscountRequest $request, Discount $discount): RedirectResponse
    {
        $this->discounts->update($discount, $this->data($request));

        return redirect()
            ->route('manage.discounts.index')
            ->with('success', 'Знижку успішно оновлено!');
    }

    public function destroy(Discount $discount): RedirectResponse
    {
        $this->discounts->delete($discount);

        return redirect()
            ->route('manage.discounts.index')
            ->with('success', 'Знижку успішно видалено!');
    }

    /**
     * @return array<string, mixed>
     */
    private function data(Request $request): array
    {
        return [...$request->validated(), 'is_active' => $request->boolean('is_active')];
    }
}
