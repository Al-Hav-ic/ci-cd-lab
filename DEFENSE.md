# Захист / Демо-гайд: Лабораторна робота №9 — Архітектурний рефакторинг, патерн чистого коду, тестування та моніторинг (Sentry)

> Примітка: PR #26 (лаб. 9) закрито без мерджу — зміни додаються напряму в гілку `feature/clean-architecture-sentry`.

## Загальна інформація для введення на захист
- **Тема:** чиста архітектура Laravel, DRY/Service Layer, CRUD-маршрути, Unit/Feature тести, Sentry.
- **Мета:** усунути дублювання бізнес-логіки Web/API, використати Service Layer, FormRequest, DB::transaction, Job, тестувати, моніторити (Sentry).

## Структура доповіді на захист (5–7 хв)

1. **Вступ (≈1 хв):** тема лаб. №9, мета, зв’язок із лаб. №2 (проєктування) — UML → реалізація.
2. **Архітектурні рішення (≈2 хв):** проблема «товстих» контролерів → тонкий контролер + Service Layer; DRY/SRP; DTO; FormRequest; `DB::transaction()`; `SendProductCreatedNotificationJob`; PSR-4.
3. **Відповідність проєктуванню (≈1 хв):** UML (лаб. 2) ↔ фактична структура `app/`.
4. **Демо (≈2–3 хв):** CRUD Web, REST API + Swagger, тести, Sentry.
5. **Висновок (≈30 хв):** як Clean Architecture змінила якість, DRY, maintainability.

## Demo-гайд: що запускати, куди заходити, що вводити

### Підготовка перед захистом / демо
```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate:fresh --seed
php artisan serve
php artisan l5-swagger:generate   # зберігати storage/api-docs/api-docs.json
```

### Куди заходити (URL)
- `http://127.0.0.1:8000/` — home (hero, картки).
- `http://127.0.0.1:8000/shop` — каталог (таблиця товарів, «Додати новий запис»).
- `http://127.0.0.1:8000/shop/create`, `/shop/{id}/edit` — форми.
- `http://127.0.0.1:8000/login`, `/register` — автентифікація.
- `http://127.0.0.1:8000/manage/*` — керування (категорії, покупці, знижки, замовлення, відгуки).
- `http://127.0.0.1:8000/api/v1/products` — REST API.
- `http://127.0.0.1:8000/api/documentation` — Swagger UI.
- `http://127.0.0.1:8000/api/v1/categories`, `/discounts`, `/reviews` — каталог.

### Що вводити (демо-сценарії)
1. **CRUD Web:** авторизовано (owner@lab.test / password123) → `/shop` → «Додати новий запис» → створити → з’явилось в таблиці; редагувати/видалити.
2. **CRUD API:** `POST /api/v1/login` (Sanctum) → отримати Bearer → `POST /api/v1/products` (201) → `PUT/DELETE /api/v1/products/{id}` (403 для чужого).
3. **Тести:** `php artisan test` (Unit `CalculatorTest`, Feature: CRUD, security, consistency) — підсумок: **green**.
4. **Sentry:** `php artisan sentry:test` → Issues; тестовий виняток через сервіс у локальному середовищі (`app()->isLocal()`).

### На чому акцентувати увагу (згідно з умовою)
- **Engineering decisions:** яку проблему вирішує конкретний компонент (тонкий контролер, сервіс, транзакція, job, Sentry).
- **Before/after:** «до» — дублювання логіки в Web+API контролерах; «після» — спільний Service + DTO + FormRequest + transaction.
- **Where to go/show/what to insert:** IDE → `app/Services/ProductService.php` (`DB::transaction`, `SendProductCreatedNotificationJob`) → `app/Http/Controllers/*`; routes → `route:cache`; tests → `tests/Unit`, `tests/Feature`.
- **Self-check:** питання з лаб. №9 + відповіді.

## Висновок
- Clean Architecture, DRY, Service Layer, тести, Sentry — які перемоги лаб. №9.
