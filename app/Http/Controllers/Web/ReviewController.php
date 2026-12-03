<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Review\StoreReviewRequest;
use App\Http\Requests\Review\UpdateReviewRequest;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Review;
use App\Services\ReviewService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Веб-CRUD відгуків (Review: 1:M до Product і Customer), тонкий контролер (лаб. 9).
 *
 * Модерація: новий відгук завжди «на модерації»; схвалювати може лише модератор.
 * Правила — у ReviewService, унікальність пари — у FormRequest.
 */
class ReviewController extends Controller
{
    public function __construct(private readonly ReviewService $reviews) {}

    public function index(): View
    {
        $reviews = Review::query()
            ->with(['product:id,name', 'customer.user:id,name'])
            ->orderBy('id', 'desc')
            ->paginate(10);

        return view('manage.reviews.index', ['reviews' => $reviews]);
    }

    public function create(): View
    {
        return view('manage.reviews.create', [
            'products' => Product::query()->orderBy('name')->get(),
            'customers' => Customer::query()->with('user:id,name')->get(),
        ]);
    }

    public function store(StoreReviewRequest $request): RedirectResponse
    {
        $this->reviews->create($request->validated());

        return redirect()
            ->route('manage.reviews.index')
            ->with('success', 'Відгук додано та відправлено на модерацію!');
    }

    public function edit(Review $review): View
    {
        return view('manage.reviews.edit', [
            'review' => $review,
            'products' => Product::query()->orderBy('name')->get(),
            'customers' => Customer::query()->with('user:id,name')->get(),
        ]);
    }

    public function update(UpdateReviewRequest $request, Review $review): RedirectResponse
    {
        $this->reviews->update($review, $request->validated(), $request->user());

        return redirect()
            ->route('manage.reviews.index')
            ->with('success', 'Відгук успішно оновлено!');
    }

    public function destroy(Review $review): RedirectResponse
    {
        $this->reviews->delete($review);

        return redirect()
            ->route('manage.reviews.index')
            ->with('success', 'Відгук успішно видалено!');
    }
}
