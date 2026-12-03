# Звіт до лабораторної роботи №9

МІНІСТЕРСТВО ОСВІТИ І НАУКИ УКРАЇНИ

КАРПАТСЬКИЙ НАЦІОНАЛЬНИЙ УНІВЕРСИТЕТ

Кафедра комп'ютерних наук та інформаційних систем

Лабораторна робота №9

з курсу «Бази даних та веб-технології» на тему:

«Архітектурний рефакторинг і чистий код: Service Layer, FormRequest, DTO, тонкі контролери, Unit/Feature-тести та Sentry»

Виконав: Гавриленко Олексій (Al-Hav-ic)

Студент групи КН-41

«___» ______________ 2026 р.

Перевірив: ______________________

«___» ______________ 2026 р. (оцінка, підпис)

м. Івано-Франківськ

2026

<!-- pagebreak -->

# Звіт до лабораторної роботи №9

**Тема:** архітектурний рефакторинг і чистий код: Service Layer, FormRequest, DTO, тонкі контролери, Unit/Feature-тести та моніторинг помилок Sentry

**Виконавець:** Гавриленко Олексій (Al-Hav-ic)

**Репозиторій:** https://github.com/Al-Hav-ic/ci-cd-lab

**Гілка:** `feature/clean-architecture-sentry` → **PR:** [#27](https://github.com/Al-Hav-ic/ci-cd-lab/pull/27) (злито в `main`)

**Узгодження з методичкою:** тема індивідуального варіанту — супермаркет (UML лаб. 2)

**Теорія:** [HTML-версія](theory-lab9.html), у репозиторії: [`docs/theory/theory-lab9.html`](https://github.com/Al-Hav-ic/ci-cd-lab/blob/main/docs/theory/theory-lab9.html)

**HTML-версія звіту:** [HTML](report-lab9.html)

---

## 1. Мета роботи

Виконати архітектурний рефакторинг навчального Laravel-проєкту «Система продажу товарів у супермаркеті»: винести бізнес-логіку з контролерів у сервісний шар (Service Layer), прибрати дублювання між веб- і API-контролерами, ввести єдині FormRequest-правила та типізовані DTO, зробити контролери тонкими; перевести CRUD-маршрути на контролери без closures, щоб працював `route:cache`; покрити ключову логіку Unit- і Feature-тестами; підключити моніторинг помилок Sentry та перевірити повний CI/CD-цикл через Pull Request і GitHub Actions.

## 2. Відповідність до методички

| № | Вимога методички | Реалізація | Статус |
|---|--------|------------|--------|
| 1 | Виділити бізнес-логіку в сервісний шар | `app/Services/`: `ProductService`, `CategoryService`, `DiscountService`, `ReviewService`, `OrderService` | ✅ |
| 2 | Тонкі контролери Web і API | контролер лише приймає запит, викликає `authorize()`, делегує сервісу й формує відповідь | ✅ |
| 3 | Єдині правила валідації для Web і API | `app/Http/Requests/Product/StoreProductRequest.php`, `UpdateProductRequest.php` та аналогічні для інших сутностей | ✅ |
| 4 | Типізовані дані між шарами | `final readonly class ProductDTO` з `fromArray()` / `toArray()` | ✅ |
| 5 | Усунути дублювання (DRY) | один `ProductService` для Web та `/api/v1`; один `OrderService::recalculateTotals()` для двох каналів | ✅ |
| 6 | CRUD-маршрути без closures, `route:cache` | `Route::apiResource(...)`, контролери-класи, `php artisan route:cache` | ✅ |
| 7 | Unit-тести | `tests/Unit/ProductServiceTest.php` — 4 тести чистої логіки без БД | ✅ |
| 8 | Feature-тести наскрізного конвеєра | `ProductCrudRefactoringTest`, `ServiceLayerRefactoringTest`, `ReviewModerationTest` | ✅ |
| 9 | Моніторинг помилок Sentry | `sentry/sentry-laravel` ^4.31, `Integration::handles($exceptions)`, локальний діагностичний маршрут | ✅ (інтеграція; DSN у середовищі порожній) |
| 10 | Issue / PR / CI | PR #27 (9 комітів, 53 файли), зелений GitHub Actions | ✅ |
| 11 | UI/UX після рефакторингу | адаптивний navbar, hero, активний пункт меню, footer ЛР 9, таблиця каталогу | ✅ |

> **Вихід за межі мінімуму.** Рефакторинг виконано не лише для головної сутності `Product`, а й для `Category`, `Discount`, `Review` і `Order`: у кожної з'явилися сервіс, FormRequest і тонкий контролер. Додатково зроблено UI-полірування (мобільна навігація, активний стан меню, адаптивна таблиця) та повний гайд захисту `DEFENSE.md`.

## 3. Архітектурне рішення: до і після

### 3.1. Проблема початкової архітектури

До лабораторної №9 створення, оновлення й видалення товару були продубльовані у веб-контролері (Blade) та API-контролері (JSON): валідація — у двох місцях, збереження — у двох місцях, транзакції — у двох місцях. Будь-яка зміна правила вимагала синхронної правки обох контролерів, а розбіжність була непомітною до моменту помилки в продакшні. Аналогічно `OrderService`-логіка підсумків існувала у двох копіях із різними правилами знижок.

### 3.2. Цільова схема шарів

```text
                       ┌──────────────────────────────────────────┐
HTTP-запит ───────────▶│ routes/web.php       routes/api.php      │
                       └───────────────┬──────────────┬───────────┘
                                       │              │
                     Web\ProductController   Api\V1\ProductApiController
                                       │              │
                              StoreProductRequest / UpdateProductRequest
                                       │              │
                                       ▼              ▼
                              ┌─────────────────────────────┐
                              │  ProductDTO (readonly)      │
                              └──────────────┬──────────────┘
                                             ▼
                              ┌─────────────────────────────┐
                              │  ProductService             │
                              │  DB::transaction()          │
                              │  Job::dispatch() після коміту│
                              └──────────────┬──────────────┘
                                             ▼
                              ┌─────────────────────────────┐
                              │ Eloquent: Product / Category │
                              └─────────────────────────────┘

Policy (ProductPolicy) перевіряється в обох контролерах через $this->authorize()
```

Ключова ідея: **HTTP-шар знає про HTTP, сервіс — лише про бізнес-правила**. Сервіс не приймає `Illuminate\Http\Request`, тому його можна викликати з контролера, консольної команди, черги або Unit-тесту без підняття ядра Laravel.

### 3.3. Метрики рефакторингу

| Компонент | До (ЛР 8) | Після (ЛР 9) |
|---|---|---|
| `Web\ProductController` (непорожні рядки) | 89 | 77 |
| `Api\ProductApiController` → `Api\V1\ProductApiController` | 180 | 156 |
| `ProductService` (новий) | — | 61 |
| Дублювання створення/оновлення Web ↔ API | так (2 копії) | ні (1 сервіс) |
| Closures у `routes/*.php` | 3 | 0 |
| Тести `php artisan test` | 37 | 48 |

| Контролер (Web + legacy API) | До | Після |
|---|---|---|
| `Web\CategoryController` / `Web\DiscountController` | 73 / 72 | 71 / 62 |
| `Web\ReviewController` / `Web\OrderController` | 109 / 145 | 66 / 74 |
| API `Category` / `Discount` / `Review` / `Order` | 49 / 36 / 47 / 127 | 46 / 33 / 49 / 76 |
| **Разом** | **658** | **477 (−27 %)** |

Сумарний обсяг коду трохи зріс, бо з'явилися сервіси, DTO та FormRequest. Цінність не в меншій кількості рядків, а в тому, що кожне правило тепер має **одне місце** і покрите тестами.

## 4. Хід виконання роботи

### 4.1. Гілка, обсяг змін і Pull Request

Робота велася в гілці `feature/clean-architecture-sentry` від актуального `main` після лабораторної №8. PR #27 «Лабораторна №9: архітектурний рефакторинг, тести, Sentry, UI» містить 9 комітів і 53 змінені файли (+3105 / −602). Основні коміти:

- `feat: lab 9 - Sentry error monitoring, clean architecture service layer, notification job`;
- `feat: lab 9 - spec namespaces (Api/V1, Requests/Product, DTO), service methods, closures removed, unit+feature tests`;
- `refactor: lab 9 service layer for Category, Discount, Review, Order`;
- `feat: UI polish - mobile navbar toggler, active nav state, footer, home hero, responsive catalog table`;
- `docs: defense guide rewritten as copy-paste runbook`.

### 4.2. Сервісний шар `ProductService` і DTO

`ProductService` став єдиною точкою бізнес-логіки товару:

- `getPaginatedList()` — пагінація по 10 записів із Eager Loading `category` та лише схвалених відгуків;
- `createProduct(ProductDTO $dto, ?int $userId)` — формує масив, виконує `DB::transaction()`, а Job ставить у чергу **після** успішного коміту;
- `updateProduct()` / `deleteProduct()` — атомарні операції в транзакції;
- `calculateDiscountedPrice()` — чистий метод без БД, спеціально придатний для Unit-тестів.

DTO `ProductDTO` — `final readonly class` із типізованими властивостями. Він відв'язує сервіс від `Request` і від масиву `validated()`: контролер перетворює дані один раз через `ProductDTO::fromArray()`, а сервіс отримує вже перевірений типізований об'єкт.

![Лістинг ProductDTO.php — типізований об'єкт передачі даних](screenshots/09-code-dto-product.png)

![Лістинг ProductService.php — створення товару, транзакція і Job після коміту](screenshots/09-code-service-product-create.png)

![Лістинг ProductService.php — оновлення, видалення та чистий метод розрахунку знижки](screenshots/09-code-service-product-update.png)

### 4.3. Тонкі контролери Web і API

Веб-контролер `Web\ProductController` після рефакторингу не містить правил валідації та SQL-логіки. Метод `store()` складається з трьох змістовних кроків: `authorize('create')` → `ProductService::createProduct(ProductDTO::fromArray(...))` → `redirect()->with('success', ...)`. Методи `update()` і `destroy()` аналогічно делегують сервісу.

![Лістинг Web\ProductController — index, show, create і store без бізнес-логіки](screenshots/09-code-controller-web-index.png)

![Лістинг Web\ProductController — edit, update, destroy із Policy та сервісом](screenshots/09-code-controller-web-update.png)

API-контролер `Api\V1\ProductApiController` викликає **той самий** `ProductService`. Різниця лише в транспорті: веб повертає Blade/redirect, API — `ProductResource` з HTTP 201. Це і є практичний доказ DRY: одне бізнес-правило, два канали.

![Лістинг Api\V1\ProductApiController — store/update/destroy через спільний ProductService](screenshots/09-code-controller-api.png)

### 4.4. Єдині FormRequest-правила

Валідація винесена у `StoreProductRequest` та `UpdateProductRequest`. Правила однакові для Web і API: `name` (3–255), `sku` (до 64, унікальний; при оновленні — `Rule::unique(...)->ignore($product->id)`), `price` (numeric, ≥ 0.01), `stock_qty` (integer, ≥ 0), `category_id` (exists), `description` (до 2000), `is_active` (boolean). Метод `authorize()` повертає `true`, бо справжня перевірка прав — у `ProductPolicy` через `$this->authorize()`.

![Лістинг StoreProductRequest і UpdateProductRequest — єдині правила для Web та API](screenshots/09-code-request-product.png)

### 4.5. Рефакторинг решти сутностей предметної області

**OrderService.** Створення замовлення виконується в транзакції, знижки синхронізуються через `discount_order`, після чого викликається єдиний `recalculateTotals()`. Раніше Web і legacy JSON API мали дві копії розрахунку з різними правилами; тепер обидва канали дають ідентичний результат, що доводить Feature-тест `test_web_and_api_order_totals_are_identical_with_discount`.

![Лістинг OrderService::create — транзакція, позиції, знижки](screenshots/09-code-service-order-create.png)

![Лістинг OrderService::recalculateTotals — єдине правило підсумків для Web і API](screenshots/09-code-service-order-totals.png)

**ReviewService.** Новий відгук завжди створюється з `is_approved = false`, навіть якщо клієнт надіслав `is_approved: true`. Схвалити або відхилити відгук може лише модератор (`admin`/`moderator`) — правило живе в сервісі, тому однаково діє і через Blade, і через API.

![Лістинг ReviewService — модерація відгуків в одному місці](screenshots/09-code-service-review.png)

**CategoryService.** Сервіс генерує slug, оновлює категорію та забороняє видалення, якщо в категорії є товари (зв'язок 1:M), кидаючи `CategoryHasProductsException`. Контролер лише перетворює виняток у зрозуміле повідомлення.

![Лістинг CategoryService — slug і захист цілісності 1:M](screenshots/09-code-service-category.png)

### 4.6. Транзакції та фонові завдання

Після створення товару `ProductService` ставить у чергу `SendProductCreatedNotificationJob` (реалізує `ShouldQueue`). Job диспетчеризується **після** коміту транзакції, тому фонове завдання не «бачить» неіснуючий запис і не гальмує HTTP-відповідь. У тестах використовується `Queue::fake()` та `Queue::assertPushed()`, щоб перевірити факт диспетчеризації без реального воркера.

![Лістинг SendProductCreatedNotificationJob — фонове сповіщення після створення товару](screenshots/09-code-job.png)

### 4.7. Маршрути без closures і `route:cache`

Усі маршрути зареєстровані на контролери-класи; closures в `routes/web.php` і `routes/api.php` відсутні. API згруповано під `prefix('v1')->name('api.v1.')`: публічні `register`, `login`, читання `products/categories/discounts/reviews`, захищена група `auth:sanctum` із `apiResource('products')->except(['index', 'show'])`. Веб-маршрути товару захищені `product.access` та `auth:sanctum`, а `Route Model Binding` автоматично підставляє `Product $product`.

![Лістинг routes/api.php — версіоноване API без closures](screenshots/09-code-routes-api.png)

![Лістинг routes/web.php — CRUD товару на контролерах](screenshots/09-code-routes-web.png)

Перевірка кешування маршрутів: `php artisan route:cache` завершується успішно, `route:list --path=api/v1` показує 13 маршрутів, після чого кеш очищується `route:clear`.

![Термінал: route:cache, 13 маршрутів /api/v1 і route:clear](screenshots/09-terminal-routes.png)

### 4.8. Вебінтерфейс після рефакторингу

Рефакторинг не змінив поведінку користувача: каталог, форма створення, flash-повідомлення та сторінка помилки працюють як раніше. Додатково виконано UI-полірування: мобільний navbar-toggler, активний пункт меню, hero на головній, адаптивна таблиця каталогу та footer із номером лабораторної.

![Головна сторінка — hero і навігація після UI-полірування](screenshots/09-web-home.png)

![Каталог товарів — гостьовий перегляд](screenshots/09-web-catalog.png)

![Каталог під власником — товар, створений через форму ЛР 9](screenshots/09-web-catalog-owner.png)

![Форма створення товару — Blade + FormRequest](screenshots/09-web-create-form.png)

![Flash-повідомлення після успішного створення товару](screenshots/09-web-created-flash.png)

![Помилки валідації FormRequest у формі створення](screenshots/09-web-validation.png)

Пряме звернення до чужого запису `/shop/1/edit` під іншим користувачем, як і раніше, повертає **403 Forbidden** — Policy не обходиться приховуванням кнопок у Blade.

![Сторінка 403 при спробі редагувати чужий товар](screenshots/09-web-403.png)

Swagger UI після переносу контролерів у `Api\V1` і refactoring сервісів продовжує генерувати специфікацію та виконувати запити.

![Swagger UI — документація API після рефакторингу](screenshots/09-web-swagger.png)

### 4.9. Unit- та Feature-тести

**Unit-тести** (`tests/Unit/ProductServiceTest.php`) перевіряють чисту логіку без БД і без Laravel: розрахунок ціни зі знижкою 15 % (1000 → 850), граничні значення 0 % і 100 %, виняток для 120 % та від'ємного відсотка. Такі тести виконуються за мілісекунди й не потребують міграцій.

![Лістинг Unit-тестів ProductServiceTest](screenshots/09-code-tests-unit.png)

**Feature-тести** перевіряють наскрізний конвеєр `Route → FormRequest → Policy → Service → БД → Job`:

- `ProductCrudRefactoringTest`: створення через API з диспетчеризацією Job; невалідний payload не створює запис і не ставить Job; Web та API дають ідентичний стан БД; оновлювати товар через Web може лише власник.
- `ServiceLayerRefactoringTest`: клієнт не може самостійно схвалити відгук через API; підсумки замовлення Web і API збігаються зі знижкою 10 %; категорію з товарами не можна видалити через Web.
- `ReviewModerationTest`: новий відгук має статус «на модерації», дубль пари `(product_id, customer_id)` — помилка валідації, модератор може схвалити, немодератор — ні.

![Лістинг Feature-тесту ProductCrudRefactoringTest — створення через API і Job](screenshots/09-code-tests-feature-create.png)

![Лістинг Feature-тесту ProductCrudRefactoringTest — ідентичний стан Web і API](screenshots/09-code-tests-feature-web-api.png)

![Лістинг ServiceLayerRefactoringTest — спільні правила для Order, Review, Category](screenshots/09-code-tests-service.png)

Повний прогін: **48 passed (146 assertions)** приблизно за 2 секунди; Pint не знаходить стилістичних порушень.

![Термінал: php artisan test — 48 passed (146 assertions)](screenshots/09-terminal-test.png)

![Термінал: Pint — passed](screenshots/09-terminal-pint.png)

### 4.10. Моніторинг помилок Sentry

Інтеграція Sentry складається з трьох частин:

1. пакет `sentry/sentry-laravel` ^4.31 у `composer.json`;
2. ключі `SENTRY_LARAVEL_DSN`, `SENTRY_TRACES_SAMPLE_RATE`, `SENTRY_SEND_DEFAULT_PII` у `.env.example`;
3. підключення `Sentry\Laravel\Integration::handles($exceptions)` у `bootstrap/app.php`, яке перехоплює винятки, збирає Stack Trace, HTTP-контекст і дані користувача.

Для перевірки створено діагностичний контролер `Diagnostics\SentryTestController`: він кидає `RuntimeException` від імені авторизованого користувача. Маршрути `/debug/sentry-test` та `/api/v1/debug/sentry-test` реєструються **лише** при `app()->isLocal()` і вимагають автентифікації, тому в продакшн-середовищі не існують.

![Лістинг bootstrap/app.php і SentryTestController — інтеграція та діагностика](screenshots/09-code-sentry.png)

Після входу під `owner@lab.test` перехід на `/debug/sentry-test` повертає сторінку **500 Internal Server Error** з `RuntimeException` — це підтверджує, що виняток проходить через обробник помилок, який перехоплює Sentry.

![Локальна сторінка 500 із RuntimeException для перевірки Sentry](screenshots/09-web-sentry-error.png)

> **Чесно про стан Sentry.** У середовищі виконання цього звіту `SENTRY_LARAVEL_DSN` порожній, тому подія не надсилається у зовнішній проєкт sentry.io і реальний dashboard показати неможливо: `php artisan sentry:test` завершився б із `Could not discover DSN!`. Наведені скріншоти демонструють код інтеграції та локальне відтворення винятку. Для повного демо достатньо вписати DSN у `.env`, виконати `php artisan config:clear` і повторити запит — у Sentry з'являться Stack Trace (`SentryTestController::__invoke`), Request (URL, метод, заголовки), User (ID та email при `SENTRY_SEND_DEFAULT_PII=true`) і Environment `local`.

### 4.11. GitHub Actions і повний CI/CD-цикл

PR #27 пройшов пайплайн `PHP CI Application`: Composer install → міграції → Pint → `php artisan test`. Run [47208082026](https://github.com/Al-Hav-ic/ci-cd-lab/actions/runs/47208082026) завершився успішно за 33 секунди. PR містить 53 файли; після перевірки його злито в `main` (адміністративним обходом branch protection за рішенням власника репозиторію).

![GitHub Actions — зелений пайплайн для PR #27](screenshots/09-github-actions.png)

![Pull Request #27 — опис, 9 комітів, 53 файли](screenshots/09-github-pr.png)

![PR #27 — список змінених файлів](screenshots/09-github-pr-files.png)

![Історія комітів main після злиття ЛР 9](screenshots/09-github-commits.png)

## 5. Скріншоти

| № | Файл | Що демонструє |
|---|------|---------------|
| 01 | `09-code-dto-product.png` | DTO `ProductDTO`: типізовані дані, `fromArray`/`toArray` |
| 02 | `09-code-service-product-create.png` | `ProductService::createProduct()`: транзакція, Job після коміту |
| 03 | `09-code-service-product-update.png` | `updateProduct`, `deleteProduct`, `calculateDiscountedPrice` |
| 04 | `09-code-request-product.png` | єдині FormRequest-правила Store/Update |
| 05 | `09-code-controller-web-index.png` | тонкий Web-контролер: index/show/create/store |
| 06 | `09-code-controller-web-update.png` | Web-контролер: edit/update/destroy + Policy |
| 07 | `09-code-controller-api.png` | API-контролер викликає той самий сервіс |
| 08 | `09-code-service-order-create.png` | `OrderService::create()` — транзакція і знижки |
| 09 | `09-code-service-order-totals.png` | єдиний `recalculateTotals()` для Web і API |
| 10 | `09-code-service-review.png` | правила модерації відгуків у сервісі |
| 11 | `09-code-service-category.png` | slug і захист цілісності 1:M |
| 12 | `09-code-job.png` | фонове завдання `SendProductCreatedNotificationJob` |
| 13 | `09-code-routes-api.png` | `routes/api.php` без closures |
| 14 | `09-code-routes-web.png` | `routes/web.php` на контролерах |
| 15 | `09-code-sentry.png` | `bootstrap/app.php` + `SentryTestController` |
| 16 | `09-code-tests-unit.png` | Unit-тести `ProductServiceTest` |
| 17 | `09-code-tests-feature-create.png` | Feature-тест: API + Job |
| 18 | `09-code-tests-feature-web-api.png` | Feature-тест: ідентичний стан Web/API |
| 19 | `09-code-tests-service.png` | Feature-тест: Order/Review/Category |
| 20 | `09-terminal-test.png` | `php artisan test`: 48 passed (146 assertions) |
| 21 | `09-terminal-routes.png` | `route:cache`, 13 маршрутів `/api/v1` |
| 22 | `09-terminal-pint.png` | `pint --test`: passed |
| 23 | `09-web-home.png` | головна сторінка після UI-полірування |
| 24 | `09-web-catalog.png` | каталог для гостя |
| 25 | `09-web-catalog-owner.png` | каталог під власником, створений товар |
| 26 | `09-web-create-form.png` | форма створення товару |
| 27 | `09-web-created-flash.png` | flash-повідомлення про створення |
| 28 | `09-web-validation.png` | помилки валідації FormRequest |
| 29 | `09-web-403.png` | 403 на чужий `/shop/{id}/edit` |
| 30 | `09-web-swagger.png` | Swagger UI після рефакторингу |
| 31 | `09-web-sentry-error.png` | локальна сторінка 500 для Sentry |
| 32 | `09-github-actions.png` | зелений GitHub Actions |
| 33 | `09-github-pr.png` | Pull Request #27 |
| 34 | `09-github-pr-files.png` | файли PR #27 |
| 35 | `09-github-commits.png` | історія комітів `main` |

## 6. Висновки

1. **Сервісний шар усунув головне джерело дефектів — дублювання.** Створення й оновлення товару тепер існує в одному місці (`ProductService`), а веб- і API-контролери лише делегують йому роботу. Сумарний обсяг контролерів чотирьох сутностей зменшився з 658 до 477 непорожніх рядків (−27 %), а кількість копій бізнес-правил — до однієї.
2. **Тонкий контролер став справді тонким.** Його відповідальність обмежується HTTP: прийняти запит, викликати `authorize()`, передати DTO в сервіс і сформувати Blade/JSON-відповідь. Це відповідає SRP і робить контролер читабельним за кілька секунд.
3. **FormRequest + DTO розділили валідацію, транспорт і бізнес-логіку.** Однакові правила для Web та API живуть у `StoreProductRequest`/`UpdateProductRequest`; сервіс не залежить від `Illuminate\Http\Request` і придатний для виклику з черги, команди чи Unit-тесту.
4. **DRY підтверджено тестом, а не словами.** `ServiceLayerRefactoringTest::test_web_and_api_order_totals_are_identical_with_discount` створює замовлення через Blade-форму та через JSON API з тією самою знижкою і порівнює підсумки в БД. Обидва канали використовують один `OrderService::recalculateTotals()`.
5. **Маршрути готові до кешування.** Після видалення closures `php artisan route:cache` працює без помилок, а `route:list --path=api/v1` показує 13 маршрутів. Це важливо для продакшн-деплою, де кеш маршрутів скорочує час старту застосунку.
6. **Тести стали запобіжником рефакторингу.** 48 тестів / 146 assertions покривають чисту логіку (Unit), наскрізний конвеєр (Feature), права доступу, модерацію відгуків і збіг підсумків замовлень. Саме тести дозволили змінювати архітектуру без страху зламати поведінку.
7. **Sentry інтегровано в обробник винятків, але повне демо потребує DSN.** `Integration::handles($exceptions)` і діагностичний маршрут готові; локальна сторінка 500 підтверджує проходження винятку. Оскільки `SENTRY_LARAVEL_DSN` у середовищі порожній, реальний dashboard не наводиться — це відображено чесно, без фіктивних скріншотів.
8. **Повний CI/CD-цикл відпрацьовано.** Гілка → 9 комітів → PR #27 (53 файли) → зелений GitHub Actions за 33 секунди → злиття в `main`. Наступні зміни проходять той самий автоматичний контроль: Pint і 48 тестів.
