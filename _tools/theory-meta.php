<?php

declare(strict_types=1);

/**
 * Shared meta for theory pages and the index page (labs 1–8).
 * Used by build-theory-html.php and build-theory-index.php.
 */

return [
    1 => [
        'pageTitle' => 'ЛР №1 — теорія: Git, CI/CD, GitHub Actions',
        'heroTitle' => 'Керування версіями та налаштування CI/CD-пайплайну для PHP-проєкту',
        'heroLead' => 'Git і GitHub, гілки та коміти, GitHub Actions і Secrets, перший пайплайн (Pint + PHPUnit), Kanban-дошка та захист гілки.',
        'chips' => ['Git', 'GitHub Actions', 'Secrets', 'Kanban', 'Branch protection'],
    ],
    2 => [
        'pageTitle' => 'ЛР №2 — теорія: UML, Use Case, architecture.md',
        'heroTitle' => 'Проєктування системи продажу товарів у супермаркеті',
        'heroLead' => 'Теоретична база перед docs/architecture.md: продаж товарів у супермаркеті (Гавриленко Олексій), Use Case, UML і зв’язок з Laravel.',
        'chips' => ['Use Case', 'PlantUML', 'Class diagram', 'MVC', 'ci-cd-lab/docs'],
    ],
    3 => [
        'pageTitle' => 'ЛР №3 — теорія: PHP, масиви, Composer, Faker',
        'heroTitle' => 'Основи PHP: структури даних, функції, винятки',
        'heroLead' => 'Масиви, strict_types, closure, try/catch, Composer і алгоритмічні задачі варіанту 6 (супермаркет) у репозиторію ci-cd-lab.',
        'chips' => ['PHP 8.2', 'EntityArray', 'EntityFunctions', 'DataProcessor', 'Faker'],
    ],
    4 => [
        'pageTitle' => 'ЛР №4 — теорія: ООП, патерни, SOLID',
        'heroTitle' => 'ООП в PHP: абстракції, трейти, Singleton, Factory, DI',
        'heroLead' => 'Доменні моделі Product/Customer (супермаркет), патерни, App\Tasks варіант 6 і demo lab4-demo.php.',
        'chips' => ['AbstractEntity', 'Factory', 'Singleton', 'DI', 'App\Tasks'],
    ],
    5 => [
        'pageTitle' => 'ЛР №5 — теорія: Laravel, маршрути, middleware',
        'heroTitle' => 'Архітектура Laravel: маршрути, контролери, middleware',
        'heroLead' => 'Front controller, ProductController, CheckAppClient, Feature-тести та CI через php artisan test.',
        'chips' => ['routes/web.php', 'ProductController', 'middleware', 'Feature tests', 'GitHub Actions'],
    ],
    6 => [
        'pageTitle' => 'ЛР №6 — теорія: Eloquent, міграції, зв’язки',
        'heroTitle' => 'Бази даних у Laravel: міграції, Eloquent, зв’язки 1:1, 1:M, M:M',
        'heroLead' => 'Схема БД супермаркету, 12 міграцій, 11 моделей Eloquent, pivot discount_order, фабрики й сідери, тести та CI з SQLite.',
        'chips' => ['migrations', 'Eloquent', '1:1 · 1:M · M:M', 'Factories', 'SQLite'],
    ],
    7 => [
        'pageTitle' => 'ЛР №7 — теорія: Blade, макети, форми, CSRF',
        'heroTitle' => 'View-рівень Laravel: Blade, SSR, макети, компоненти, HTML-форми',
        'heroLead' => 'SSR проти SPA, директиви Blade, layouts і компоненти, Method Spoofing, CSRF-захист, життєвий цикл валідації та Eager Loading у поданнях.',
        'chips' => ['Blade', 'SSR', 'layouts & components', 'CSRF', 'Method Spoofing'],
    ],
    8 => [
        'pageTitle' => 'ЛР №8 — теорія: Sanctum, Policies, OpenAPI',
        'heroTitle' => 'Автентифікація, авторизація та документування REST API',
        'heroLead' => 'Сесії проти Bearer-токенів, Sanctum і personal_access_tokens, Policies як єдиний шар авторизації, API Resources з whenLoaded, OpenAPI/Swagger UI та тести 401/403.',
        'chips' => ['Sanctum', 'Policies', 'API Resources', 'OpenAPI · Swagger', '401 vs 403'],
    ],
    9 => [
        'pageTitle' => 'Лабораторна робота №9 - Архітектурний рефакторинг, патерн чистого коду, тестування та моніторинг (Sentry)',
        'heroTitle' => 'Лабораторна робота №9: Архітектурний рефакторинг, патерн чистого коду, тестування та моніторинг (Sentry)',
        'heroLead' => 'Чиста архітектура, патерн Service Layer, DRY, CRUD-маршрути, Unit/Feature тести та моніторинг помилок через Sentry: від товстих контролерів до тонкого контролера, сервісу, транзакції та черги.',
        'chips' => ['Clean Architecture', 'Service Layer', 'DRY', 'Sentry', 'Testing'],
    ],
];
