@extends('layouts.app')

@section('title', 'Каталог товарів')

@section('content')
    <div class="page-header">
        <div>
            <h1 class="mb-0">Каталог товарів</h1>
            <p class="page-subtitle">Усього позицій: {{ $products->total() }}</p>
        </div>
        @can('create', App\Models\Product::class)
            <a href="{{ route('shop.create') }}" class="btn btn-primary">Додати новий запис</a>
        @endcan
    </div>

    <div class="table-wrap">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                <tr>
                    <th>ID</th>
                    <th>Назва</th>
                    <th>Категорія</th>
                    <th class="th-num">Ціна, грн</th>
                    <th class="th-num">Залишок</th>
                    <th>Статус</th>
                    <th class="text-end">Дії</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($products as $product)
                    <tr>
                        <td class="text-muted">{{ $product->id }}</td>
                        <td class="fw-semibold">{{ $product->name }}</td>
                        {{-- Жадібне завантаження: категорія отримана одним додатковим запитом --}}
                        <td>{{ $product->category->name ?? 'Немає' }}</td>
                        <td class="td-num">{{ number_format($product->price, 2) }}</td>
                        <td class="td-num">{{ $product->stock_qty }}</td>
                        <td>
                            @if ($product->is_active)
                                <span class="badge bg-success-subtle text-success-emphasis border border-success-subtle">активний</span>
                            @else
                                <span class="badge bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle">приховано</span>
                            @endif
                        </td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('shop.show', $product->id) }}" class="btn btn-sm btn-outline-primary">Перегляд</a>
                            @can('update', $product)
                                <a href="{{ route('shop.edit', $product->id) }}" class="btn btn-sm btn-outline-secondary">Редаг.</a>
                            @endcan
                            @can('delete', $product)
                                <form action="{{ route('shop.destroy', $product->id) }}" method="POST" class="d-inline"
                                      onsubmit="return confirm('Дійсно видалити?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Видалити</button>
                                </form>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7">
                            <div class="empty-state">Записів не знайдено.</div>
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="d-flex justify-content-end mt-3">
        {{ $products->links('pagination::bootstrap-5') }}
    </div>
@endsection
