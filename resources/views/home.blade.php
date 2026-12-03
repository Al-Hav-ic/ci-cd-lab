@extends('layouts.app')

@section('title', 'Головна сторінка')

@section('content')
    <section class="hero mb-4">
        <span class="hero-eyebrow">Внутрішня система супермаркету</span>
        <h1 class="mt-2">Продаж товарів під одним дахом</h1>
        <p class="mt-3">
            Керуйте каталогом, категоріями, покупцями, знижками, замовленнями та відгуками.
            Усі дії виконуються через форми з захистом CSRF.
        </p>
        <div class="d-flex flex-wrap gap-2 mt-4">
            <a href="{{ route('shop.index') }}" class="btn btn-light btn-lg">Перейти до каталогу</a>
            <a href="{{ route('manage.orders.index') }}" class="btn btn-outline-light btn-lg">Замовлення</a>
        </div>
    </section>

    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card h-100 feature-card">
                <div class="card-body d-flex flex-column">
                    <span class="feature-icon feature-icon-blue" aria-hidden="true">▦</span>
                    <h2 class="h5 mt-3">Каталог товарів</h2>
                    <p class="card-text text-muted flex-grow-1">
                        Товари з категоріями, цінами та залишками на складі.
                    </p>
                    <a href="{{ route('shop.index') }}" class="stretched-link fw-semibold">Відкрити каталог →</a>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card h-100 feature-card">
                <div class="card-body d-flex flex-column">
                    <span class="feature-icon feature-icon-teal" aria-hidden="true">🧾</span>
                    <h2 class="h5 mt-3">Замовлення</h2>
                    <p class="card-text text-muted flex-grow-1">
                        Покупці оформлюють замовлення, а знижки застосовуються до позицій.
                    </p>
                    <a href="{{ route('manage.orders.index') }}" class="stretched-link fw-semibold">Переглянути замовлення →</a>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card h-100 feature-card">
                <div class="card-body d-flex flex-column">
                    <span class="feature-icon feature-icon-amber" aria-hidden="true">⚙</span>
                    <h2 class="h5 mt-3">Довідники</h2>
                    <p class="card-text text-muted flex-grow-1">
                        Категорії, покупці, знижки та відгуки в одному місці.
                    </p>
                    <a href="{{ route('manage.categories.index') }}" class="stretched-link fw-semibold">Відкрити довідники →</a>
                </div>
            </div>
        </div>
    </div>
@endsection
