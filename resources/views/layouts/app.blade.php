<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Система продажу товарів у супермаркеті')</title>
    <!-- Bootstrap 5 через CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="{{ asset('css/site.css') }}" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark app-navbar sticky-top">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center gap-2" href="{{ route('home') }}">
            <span class="brand-mark" aria-hidden="true">S</span>
            Супермаркет
        </a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav"
                aria-controls="mainNav" aria-expanded="false" aria-label="Перемкнути навігацію">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav me-auto">
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('shop.*') ? 'active' : '' }}"
                       href="{{ route('shop.index') }}">Каталог</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('manage.categories.*') ? 'active' : '' }}"
                       href="{{ route('manage.categories.index') }}">Категорії</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('manage.customers.*') ? 'active' : '' }}"
                       href="{{ route('manage.customers.index') }}">Покупці</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('manage.discounts.*') ? 'active' : '' }}"
                       href="{{ route('manage.discounts.index') }}">Знижки</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('manage.orders.*') ? 'active' : '' }}"
                       href="{{ route('manage.orders.index') }}">Замовлення</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('manage.reviews.*') ? 'active' : '' }}"
                       href="{{ route('manage.reviews.index') }}">Відгуки</a>
                </li>
            </ul>

            <ul class="navbar-nav ms-auto align-items-lg-center">
                @guest
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('login') ? 'active' : '' }}"
                           href="{{ route('login') }}">Увійти</a>
                    </li>
                    <li class="nav-item">
                        <a class="btn btn-sm btn-light nav-cta" href="{{ route('register') }}">Реєстрація</a>
                    </li>
                @endguest
                @auth
                    <li class="nav-item">
                        <span class="nav-link nav-user">
                            <span class="nav-user-dot" aria-hidden="true"></span>{{ Auth::user()->name }}
                        </span>
                    </li>
                    <li class="nav-item">
                        <form action="{{ route('logout') }}" method="POST" class="d-inline">
                            @csrf
                            <button type="submit" class="btn btn-link nav-link">Вийти</button>
                        </form>
                    </li>
                @endauth
            </ul>
        </div>
    </div>
</nav>

<main class="container py-4">
    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show d-flex align-items-center" role="alert">
            <span class="me-2" aria-hidden="true">✓</span>
            <div class="flex-grow-1">{{ session('success') }}</div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Закрити"></button>
        </div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center" role="alert">
            <span class="me-2" aria-hidden="true">!</span>
            <div class="flex-grow-1">{{ session('error') }}</div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Закрити"></button>
        </div>
    @endif

    @yield('content')
</main>

<footer class="app-footer mt-auto">
    <div class="container d-flex flex-column flex-md-row justify-content-between align-items-center gap-2">
        <span>© {{ date('Y') }} Супермаркет · Система продажу товарів</span>
        <span class="small">Лабораторна робота №7 · Laravel {{ app()->version() }}</span>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
