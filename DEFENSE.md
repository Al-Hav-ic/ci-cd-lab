# Захист і демо: Лабораторна робота №9 — архітектурний рефакторинг, тести, Sentry

Гілка: `feature/clean-architecture-sentry` · Проєкт: `D:\PhPLabs\ci-cd-lab` · Захист: 5–7 хвилин (живе демо)

---

## 0. Статус готовності (що перевірено, що ще лишилось)

| Вимога ЛР №9 | Стан |
|---|---|
| FormRequest у `App\Http\Requests\Product\` (Store/Update) | ✅ |
| `App\Services\ProductService`: `getPaginatedList`, `createProduct`, `updateProduct`, `deleteProduct`, `calculateDiscountedPrice` | ✅ |
| `DB::transaction()` + `SendProductCreatedNotificationJob::dispatch()` після коміту | ✅ |
| `App\DTO\ProductDTO` (readonly) | ✅ |
| Контролери: `Controllers\Web\ProductController`, `Controllers\Api\V1\ProductApiController` | ✅ |
| Тонкі контролери (Policy → Service), без логіки в контролері | ✅ |
| Маршрути без closures, `apiResource`, Route Model Binding, `route:cache` працює | ✅ |
| Unit-тест `tests/Unit/ProductServiceTest.php` | ✅ |
| Feature-тест `tests/Feature/ProductCrudRefactoringTest.php` (`Queue::fake()`, Web = API) | ✅ |
| `php artisan test` (повний набір, регресія лаб. 5–8) | ✅ 48 passed |
| Pint (`./vendor/bin/pint --test`) | ✅ passed |
| Sentry: пакет, `bootstrap/app.php` → `Integration::handles()`, `config/sentry.php`, `.env.example` з порожнім DSN, CI з `SENTRY_LARAVEL_DSN: ""` | ✅ код готовий |
| Sentry: реальний DSN у локальному `.env` і подія в панелі Issues | ⚠️ потрібен твій DSN з sentry.io |
| Issue на GitHub, Kanban «In Progress → Done» | ⚠️ вручну на GitHub |
| PR у `main`, зелений CI, merge | ⚠️ гілка ще не злита (старий PR #26 закрито без merge) |
| UI: мобільний навбар, футер, головна, адаптивний каталог | ✅ коміт `12b962e` |
| Гайд «що → де → як відкрити» під вимоги захисту | ✅ розділ 9 |
| Скріни для звіту | ⚠️ зняти за цим гайдом (розділ 4) |
| Масштабування: `Product`, `Category`, `Discount`, `Review`, `Order` (FormRequest + Service + тонкі контролери Web і API) | ✅ |
| Customer, Cart — не входили в обраний обсяг | ⚠️ лишились на схемі ЛР 5–7 (можна пояснити як обмеження) |

---

## 1. Підготовка (за 15 хвилин до захисту)

Усі команди вводяться в **PowerShell у папці проєкту**:

```powershell
cd D:\PhPLabs\ci-cd-lab
git checkout feature/clean-architecture-sentry
```

> `php` не в PATH на цьому ПК. Скрізь, де написано `php`, можна використати повний шлях:
> `D:\PhPLabs\_tools\php\php.exe` (наприклад, `D:\PhPLabs\_tools\php\php.exe artisan serve`).

```powershell
composer install
php artisan key:generate          # лише якщо APP_KEY порожній
php artisan migrate:fresh --seed  # УВАГА: стирає дані в database.sqlite; створює демо-користувачів і товари
php artisan l5-swagger:generate   # Swagger UI (зберігає storage/api-docs/api-docs.json)
php artisan route:clear           # скидає кеш маршрутів після перевірки route:cache
```

### Налаштування `.env` для демо (локально, не комітити)

```env
APP_ENV=local
SENTRY_LARAVEL_DSN=https://ВАШ_КЛЮЧ@oXXXX.ingest.us.sentry.io/YYYY
SENTRY_TRACES_SAMPLE_RATE=1.0
SENTRY_SEND_DEFAULT_PII=true
```

Після зміни `.env` виконай `php artisan config:clear`.

### Запуск сервера (окремий термінал, тримаємо відкритим)

```powershell
cd D:\PhPLabs\ci-cd-lab
php artisan serve
```

Сервер слухає **http://127.0.0.1:8000**. Якщо порт зайнятий (`Address already in use`) — знайди й зупини старий процес:

```powershell
Get-NetTCPConnection -LocalPort 8000 -State Listen | ForEach-Object { Stop-Process -Id $_.OwningProcess }
```

Інакше браузер і Swagger працюватимуть зі **старим** кодом.

Якщо порт 8000 не звільняється, запусти на іншому порту: `php artisan serve --port=8001`. Тоді **всюди** в цьому гайді заміни `8000` на `8001` (URL, Swagger, PowerShell-скрипти).

### Черга (необов'язково, другий термінал)

```powershell
cd D:\PhPLabs\ci-cd-lab
php artisan queue:work
```

Після створення товару задача `SendProductCreatedNotificationJob` потрапляє в таблицю `jobs`. `queue:work` показує, як воркер її виконує (`DONE`).

### Заздалегідь відкрити (вкладки/вікна)

1. **IDE** (VS Code / PhpStorm) з відкритою папкою `D:\PhPLabs\ci-cd-lab`.
2. **Браузер**, вкладки:
   - http://127.0.0.1:8000/shop — каталог (Web)
   - http://127.0.0.1:8000/api/documentation — Swagger UI
   - https://sentry.io → проєкт → **Issues**
   - GitHub → **Pull requests** і **Actions** (для слайду про CI/CD)
3. **Провідник Windows** у `D:\PhPLabs\ci-cd-lab\docs\` — UML-діаграми (`use-case-diagram.png`, `class-diagram.png`).
4. **Термінал** у `D:\PhPLabs\ci-cd-lab`.

### Облікові дані для демо (з `DatabaseSeeder`)

| Роль | Email | Пароль | Що демонструє |
|---|---|---|---|
| Власник A | `owner@lab.test` | `password123` | має товари ID **1–4** → може редагувати |
| Власник B («сусід») | `neighbour@lab.test` | `password123` | має товари ID **5, 6, 7, 8** → для перевірки 403 |

---

## 2. Структура доповіді (5–7 хв)

| Час | Блок | Що показати |
|---|---|---|
| 0:00–0:45 | Вступ, мета, зв'язок з ЛР 2 | UML-прецедентів і класів у `docs\` (картинки) |
| 0:45–2:30 | Архітектурні рішення | IDE: дерево `app\` і код сервісу/контролера (див. розд. 3) |
| 2:30–4:00 | Живе демо Web + API | `/shop`, форма, Policy (403), Swagger з токеном |
| 4:00–5:00 | Тести і кеш маршрутів | `php artisan test`, `route:cache` |
| 5:00–6:00 | Sentry | `sentry:test`, `/debug/sentry-test`, панель Issues |
| 6:00–7:00 | Висновки | 2–3 речення про DRY, SRP, якість |

---

## 3. Архітектура: що відкрити в IDE і що сказати

Відкрий файли в такому порядку (ліворуч — файл, праворуч — що пояснити):

| # | Файл (IDE: `Ctrl+P` → ім'я) | Проблема, яку вирішує |
|---|---|---|
| 1 | `app/Http/Requests/Product/StoreProductRequest.php` | Правила валідації один раз для Web і API (DRY). `authorize()` повертає `true`, права — у Policy |
| 2 | `app/DTO/ProductDTO.php` | Сервіс отримує типізовані дані, а не `Request` або довільний масив |
| 3 | `app/Services/ProductService.php` | **Єдина** бізнес-логіка. `DB::transaction()` для створення; задача в чергу **після** коміту |
| 4 | `app/Http/Controllers/Web/ProductController.php` (метод `store`) | Тонкий контролер: `authorize` → сервіс → redirect |
| 5 | `app/Http/Controllers/Api/V1/ProductApiController.php` (метод `store`) | Той самий сервіс → JSON 201. Це доказ DRY: логіка не дублюється |
| 6 | `app/Policies/ProductPolicy.php` | Права: `update`/`delete` лише власнику (`user_id`) → 403 |
| 7 | `app/Jobs/SendProductCreatedNotificationJob.php` | Фонова дія, яка не гальмує HTTP-відповідь |
| 8 | `routes/api.php`, `routes/web.php` | Ресурсні маршрути, RMDB `{product}`, жодних closures |
| 9 | `bootstrap/app.php` (блок `withExceptions`) | Sentry перехоплює винятки централізовано |

### Що сказати про ключові рішення

- **Тонкий контролер, товстий сервіс:** контролер не містить правил і запитів до БД, тільки Policy → сервіс → відповідь.
- **Web і API — один сервіс:** `ProductService::createProduct()` викликають обидва контролери. Feature-тест `test_web_and_api_controllers_produce_identical_database_state` доводить однаковий результат.
- **PSR-4:** `App\Services\ProductService` ↔ `app/Services/ProductService.php`. Namespace має збігатися з папкою, інакше `Class not found`.
- **`DB::transaction()`:** створення атомарне (або все, або нічого). Задача в чергу ставиться після коміту, щоб воркер не прочитав незбережений товар.
- **`route:cache`:** обробники — контролери, а не closures. Так кеш маршрутів стабільний (див. розд. 5).
- **Один `recalculateTotals` замість двох:** до рефакторингу Web і API рахували підсумок замовлення по-різному (лише Web враховував знижку на позицію). Тепер `OrderService` — єдине джерело істини.
- **Модерація відгуків у сервісі:** `ReviewService::create()` завжди ставить `is_approved = false`. До рефакторингу legacy API дозволяв клієнту передати `is_approved=true` і обійти модерацію. Тест: `ServiceLayerRefactoringTest::test_api_review_cannot_be_approved_by_client`.
- **Унікальність відгуку у FormRequest:** пара (товар, покупець) перевіряється правилом `Rule::unique`, а не через `ValidationException` у контролері.

### UML (ЛР 2 ↔ реалізація)

Відкрий `docs\use-case-diagram.png` і `docs\class-diagram.png` (або `docs\architecture.md` на GitHub).
Скажи: клас `Product` з UML → модель `app/Models/Product.php` → таблиця `products` (міграція `2026_11_06_000003_create_products_table.php`); зв'язок 1:M `Category → Product` реалізовано через `category_id`.

Показ схеми БД у термінал (те саме, що на діаграмі класів):

```powershell
D:\PhPLabs\_tools\php\php.exe artisan db:table products
```

Команда показує колонки, індекси і зовнішні ключі. Поясни `user_id` (міграція `2026_11_16_170100_add_user_id_to_products_table.php`) — власник товару для Policy з розд. 4.1.

---

## 4. Живе демо: що відкрити, куди вводити, що натискати

### 4.1 Web (Blade): CRUD і права

1. **Гість:** відкрий http://127.0.0.1:8000/shop — список товарів видно всім.
2. **Гість → створення:** відкрий http://127.0.0.1:8000/shop/create → система перекине на `/login` (захищений маршрут).
3. **Вхід:** на `/login` введи `owner@lab.test` / `password123` → **Увійти**.
4. **Створення:** `/shop/create` → заповни форму:
   - Назва: `Ноутбук Pro 16` (мінімум 3 символи)
   - SKU: `NB-DEMO-001` (унікальний)
   - Ціна: `45999.99`
   - Залишок: `10`
   - Категорія: обери зі списку
   - Опис: будь-який текст (необов'язково)
   → **Зберегти**. Зверху з'явиться повідомлення «Товар успішно створено!», а товар — у таблиці `/shop`.
5. **Валідація:** спробуй зберегти з порожньою назвою або з уже існуючим SKU → червоні повідомлення під полями (FormRequest, 422 у вигляді помилок форми).
6. **Редагування власного:** у таблиці `/shop` натисни **Редаг.** біля свого товару (ID 1–4) → зміни ціну → **Зберегти**. Кнопка **Видалити** видна лише власнику товару (Policy `delete`).
7. **403 для чужого:** вийди (кнопка Logout), увійди як `neighbour@lab.test` / `password123`, і в адресному рядку відкрий `http://127.0.0.1:8000/shop/1/edit` → сторінка **403 Forbidden** (товар ID 1 належить `owner`).
   Це і є Policy: `ProductPolicy::update()` перевіряє `user_id`.

### 4.2 REST API: Swagger UI з токеном Sanctum

1. Відкрий http://127.0.0.1:8000/api/documentation.
2. Розділ **Auth** → `POST /login` → **Try it out** → Body:
   ```json
   { "email": "owner@lab.test", "password": "password123" }
   ```
   → **Execute** → у відповіді скопіюй значення `token` (частина до пробілу; вигляд `7|xxxxx...`).
3. Вгорі сторінки натисни **Authorize** → у поле `bearerAuth` встав **лише токен** (без слова Bearer) → **Authorize** → **Close**.
4. Розділ **Products** → `POST /products` → **Try it out** → Body:
   ```json
   {
     "name": "Смартфон Demo",
     "sku": "SM-DEMO-001",
     "price": 19999.00,
     "stock_qty": 5,
     "category_id": 1,
     "description": "Створено з Swagger на захисті",
     "is_active": true
   }
   ```
   → **Execute** → очікуємо **201 Created** з JSON `data`.
   Повтори з тим самим `sku` → **422** (унікальність у FormRequest).
5. `PUT /products/{id}` з ID **1** (власний) → **200**. Зміни `id` на **5** (товар `neighbour`) → **403 Forbidden**.
6. `POST /products` без **Authorize** (очисти токен кнопкою **Logout**) → **401 Unauthenticated**.

Альтернатива Swagger — PowerShell (вводити в термінал у папці проєкту):

```powershell
$base = "http://127.0.0.1:8000/api/v1"
$login = Invoke-RestMethod -Method Post -Uri "$base/login" -ContentType "application/json" -Body '{"email":"owner@lab.test","password":"password123"}'
$h = @{ Authorization = "Bearer $($login.token)"; Accept = "application/json" }
Invoke-RestMethod -Method Get -Uri "$base/user" -Headers $h
```

### 4.3 Тести: `php artisan test`

У термінал у папці проєкту введи:

```powershell
php artisan test
```

Очікуваний результат: **Tests: 48 passed**. Прокоментуй:
- **Unit** (`tests/Unit/ProductServiceTest.php`): `new ProductService()` без БД і HTTP, мілісекунди. Перевіряє `calculateDiscountedPrice()` і межі 0 / 100 / від'ємне значення.
- **Feature** (`tests/Feature/ProductCrudRefactoringTest.php`): повний конвеєр маршрут → FormRequest → Policy → сервіс → БД. Повільніше, але ловить інтеграцію.
- **`Queue::fake()`:** черга підмінюється, задача **не виконується**, а лише фіксується: `Queue::assertPushed(SendProductCreatedNotificationJob::class)`. Брокер не потрібен.
- Тест `test_invalid_payload_neither_creates_product_nor_dispatches_job` доводить: при 422 ні запису, ні задачі.
- `ServiceLayerRefactoringTest` (регресія на інші сутності): замовлення з однаковою сумою 180 грн через Web і API (знижка 10 %), відгук неможливо схвалити через API, категорію з товарами не видалити.

Якість коду (як у CI):

```powershell
D:\PhPLabs\_tools\php\php.exe vendor\bin\pint --test
```

Очікуємо `{"tool":"pint","result":"passed"}` і код виходу 0.

### 4.4 Кеш маршрутів `route:cache`

```powershell
php artisan route:cache
php artisan route:list --path=api/v1
php artisan route:clear
```

Очікуємо `Routes cached successfully`. Поясни: обробники — контролери (`HealthCheckController`, `SystemInfoController`, `Api\V1\*`), тому кеш стабільний. Після показу обов'язково `route:clear`, інакше зміни маршрутів не підхоплюються.

### 4.5 Sentry: перевірка і показ події

1. **З'єднання з DSN** (у терміналі):
   ```powershell
   php artisan sentry:test
   ```
   Очікуємо повідомлення про успішну відправку події. Якщо пише `Could not discover DSN` — не заповнено `SENTRY_LARAVEL_DSN` у `.env` (див. розд. 1), після зміни: `php artisan config:clear`.
2. **Виняток від імені користувача через браузер:** увійди як `owner@lab.test` (`/login`), відкрий http://127.0.0.1:8000/debug/sentry-test → сторінка помилки **500** (очікувано, це і є тестовий виняток `ЛР No9`).
3. **Виняток через API з токеном:** у PowerShell (після логіну з розд. 4.2):
   ```powershell
   Invoke-WebRequest -Uri "http://127.0.0.1:8000/api/v1/debug/sentry-test" -Headers $h -UseBasicParsing
   ```
   → 500 (очікувано).
4. **Панель Sentry:** sentry.io → **Issues** → відкрий подію `RuntimeException: Тестовий виняток для перевірки інтеграції Sentry (ЛР No9)`. Покажи:
   - **Stack Trace**: `SentryTestController::__invoke` → маршрутизатор → middleware.
   - **Request**: URL, метод, заголовки запиту.
   - **User**: ID та Email (Email — лише коли `SENTRY_SEND_DEFAULT_PII=true`).
   - **Environment**: `local`.

> Якщо подія не з'являється: перевір DSN, що `SENTRY_LARAVEL_DSN` не порожній, і що `APP_ENV=local` (маршрут `/debug/sentry-test` існує лише локально; у `APP_ENV=testing` він відсутній і тести не шлють події).

---

## 5. Запитання на захисті (короткі відповіді)

| Питання | Відповідь |
|---|---|
| Чому FormRequest, а не валідація в контролері? | Однакові правила для Web і API в одному місці; контролер не знає про правила; тестується окремо. |
| Чому сервіс не приймає `Request`? | `Request` — HTTP-залежність. Сервіс без нього викликається з черги, команди, Unit-тесту. |
| Де перевірка прав? | `ProductPolicy` через `$this->authorize()`. Гість → 401 (API) або `/login` (Web). Чужий → 403. |
| Що таке `DB::transaction()` тут? | Створення/оновлення атомарні. Задача в чергу — після коміту. |
| Unit проти Feature? | Unit — без ядра і БД, мілісекунди. Feature — увесь конвеєр, перевіряє інтеграцію. |
| Чому closures не в маршрутах? | У Laravel 12 closures технічно серіалізуються (`SerializableClosure`), але кеш ламається, якщо closure захоплює несеріалізовані змінні або `$this`. Тому в курсі — контролери. |
| Навіщо `SENTRY_LARAVEL_DSN=` порожнім у тестах? | Тести не шлють фейкові помилки в продакшн-проєкт Sentry. У CI це задано в `php-ci.yml`. |
| Email у Sentry — безпечно? | Лише для локального демо (`SENTRY_SEND_DEFAULT_PII=true`). У продакшні за замовчуванням `false`. |

---

## 6. Відомі обмеження (чесно сказати на захисті)

- Рефакторинг (FormRequest + Service + тонкі контролери) виконано для **Product, Category, Discount, Review, Order**. **Customer** і **Cart** лишились на схемі ЛР 5–7.
- Legacy JSON-API лаб. 5–6 (`/categories`, `/orders`, `/reviews`, `/discounts`, `/carts`) залишено без переїзду в `/api/v1`, щоб не ламати URL і тести попередніх лаб. Контролери при цьому тонкі і використовують ті самі сервіси, що й Web.
- Валідація ідентична для Web і API, але спрощено: `/orders` тепер має ті самі правила, що й веб (до 99 одиниць, без повторів товару).
- Sentry вимагає реального DSN з твого облікового запису sentry.io; без нього `sentry:test` не відправить подію.
- `calculateDiscountedPrice()` покритий Unit-тестами, але поки не використовується в інтерфейсі (чиста бізнес-метрика для демонстрації).
- Лаб. 5 (`App\Http\Controllers\ProductController`, `/products`) лишилась як legacy-демо і не переведена на сервіс.

---

## 7. Метрики для звіту (до/після)

| Компонент | До (`main`, ЛР 8) | Після (ЛР 9) |
|---|---|---|
| `Web\ProductController` (непорожні рядки) | 89 | 77 |
| `Api\ProductApiController` → `Api\V1\ProductApiController` (з OpenAPI-анотаціями) | 180 | 156 |
| `ProductService` (новий) | — | 61 |
| Дублювання створення/оновлення між Web і API | так (2 копії логіки) | ні (1 сервіс) |
| Closures у `routes/*.php` (обробники) | 3 | 0 |
| Тести (`php artisan test`) | 37 | 48 |

Контролери чотирьох сутностей (Web + legacy API, непорожні рядки):

| Контролер | До (`main`) | Після |
|---|---|---|
| `Web\CategoryController` | 73 | 71 |
| `Web\DiscountController` | 72 | 62 |
| `Web\ReviewController` | 109 | 66 |
| `Web\OrderController` | 145 | 74 |
| `CategoryController` (API) | 49 | 46 |
| `DiscountController` (API) | 36 | 33 |
| `ReviewController` (API) | 47 | 49 |
| `OrderController` (API) | 127 | 76 |
| **Разом** | **658** | **477 (−27 %)** |

Нові сервіси: `CategoryService`, `DiscountService`, `ReviewService`, `OrderService` — разом 223 рядки. Запити (`app/Http/Requests/`, усі сутності) — 381 рядок.

Примітка для звіту: сумарний обсяг коду трохи зріс (з'явились сервіс, DTO, FormRequest). Цінність не в «меншій кількості рядків», а в тому, що логіка лежить в одному місці й покрита тестами.

---

## 8. Перед здачею (чеклист)

- [ ] `php artisan test` → 48 passed
- [ ] `D:\PhPLabs\_tools\php\php.exe vendor\bin\pint --test` → `"result":"passed"`
- [ ] `php artisan route:cache` → успішно, потім `php artisan route:clear`
- [ ] `.env` з реальним DSN **не закомічено** (перевір `git status`)
- [ ] `.env.example` містить `SENTRY_LARAVEL_DSN=` (порожній)
- [ ] `php artisan sentry:test` → подія відправлена
- [ ] Подія `Тестовий виняток… (ЛР No9)` видна в Sentry Issues з User
- [ ] Гілка злита в `main` через PR, CI зелений
- [ ] Issue закрито на Kanban-дошці
- [ ] Скріни: `php artisan test`, `route:cache`, `sentry:test`, Sentry Issues, Swagger (201/403), `/shop`, GitHub Actions, PR

---

## 9. Шпаргалка: що відкрити, де це лежить і як показати

Розділ відповідає вимогам «Представлення результатів та захисту роботи» (ЛР 9). Порядок рядків збігається з порядком показу на захисті.

### 9.1 Вимога → артефакт → де відкрити

| # | Вимога захисту | Що показати | Де (шлях / URL / команда) | Розділ гайда |
|---|---|---|---|---|
| 1 | UML прецедентів | діаграма прецедентів | `docs\use-case-diagram.png` (джерело: `docs\use-case-diagram.puml`) | 3 |
| 2 | UML класів | діаграма класів | `docs\class-diagram.png` (джерело: `docs\class-diagram.puml`) | 3 |
| 3 | UML → структура БД | схема таблиці `products` | `php artisan db:table products` (термінал) | 3 |
| 4 | UML → модель Eloquent | зв'язок `category()` | `app\Models\Product.php` (IDE, `Ctrl+P` → `Product.php`) | 3 |
| 5 | Структура `app/` за PSR-4 | дерево папок | IDE → `app\`: `Services`, `Http\Requests\Product`, `Http\Controllers\Web`, `Http\Controllers\Api\V1`, `Policies`, `Jobs` | 3 |
| 6 | Тонкий контролер, товстий сервіс | `store()` у Web і API та `createProduct()` | `app\Http\Controllers\Web\ProductController.php`, `app\Http\Controllers\Api\V1\ProductApiController.php`, `app\Services\ProductService.php` | 3 |
| 7 | `DB::transaction()` і `Job::dispatch()` | транзакція, потім черга після коміту | `app\Services\ProductService.php`, рядки з `DB::transaction` і `SendProductCreatedNotificationJob::dispatch` (IDE: `Ctrl+F`) | 3 |
| 8 | `route:cache`, без closures | маршрути-контролери | `routes\web.php`, `routes\api.php` + термінал `php artisan route:cache` | 4.4 |
| 9 | Web CRUD зі зв'язками, валідація, Policy | форми і 403 | браузер: `http://127.0.0.1:8000/shop`, `/shop/create`, `/shop/1/edit` | 4.1 |
| 10 | REST API з Sanctum через той самий сервіс | Swagger UI з токеном | браузер: `http://127.0.0.1:8000/api/documentation` | 4.2 |
| 11 | `php artisan test` | 48 passed | термінал: `php artisan test` | 4.3 |
| 12 | Unit vs Feature, `Queue::fake()` | два тести поруч | `tests\Unit\ProductServiceTest.php`, `tests\Feature\ProductCrudRefactoringTest.php` (IDE) | 4.3 |
| 13 | Sentry: stack trace, запит, користувач | подія-виняток | браузер: `https://sentry.io` → проєкт → **Issues** | 4.5 |

### 9.2 Що відкрити заздалегідь (за 15 хвилин)

1. **Термінал 1:** `php artisan serve`, залишити запущеним (розд. 1).
2. **Термінал 2:** `php artisan queue:work` (щоб показати `DONE` після створення товару).
3. **IDE:** папка `D:\PhPLabs\ci-cd-lab`. Відкрити вкладками файли з таблиці розд. 3 у порядку `#1–9` (від `StoreProductRequest.php` до `bootstrap/app.php`).
4. **Браузер** (звичайне вікно, не інкогніто), вкладки:
   - `http://127.0.0.1:8000/login`, увійти як `owner@lab.test`;
   - `http://127.0.0.1:8000/shop`;
   - `http://127.0.0.1:8000/api/documentation`;
   - `https://sentry.io` → **Issues** (подія вже має бути там після `sentry:test`, розд. 4.5);
   - GitHub → **Pull requests** і **Actions** (для слайду про CI).
5. **Провідник:** `D:\PhPLabs\ci-cd-lab\docs\` (два PNG-файли).
6. **Напередодні:** `php artisan sentry:test` → переконатися, що подія з'явилася в Sentry Issues.

### 9.3 Якщо щось пішло не так під час захисту

| Симптом | Причина | Що зробити |
|---|---|---|
| `php` не розпізнається | немає в PATH | повний шлях `D:\PhPLabs\_tools\php\php.exe` |
| `Address already in use` | порт 8000 зайнятий | звільнити порт (розд. 1) або `php artisan serve --port=8001` |
| Swagger: 401 на `POST /products` | не натиснуто **Authorize** або токен із `Bearer` | вставити лише токен у `bearerAuth` |
| Web: `/debug/sentry-test` відкриває `/login` | маршрут захищений `auth` | увійти і повторити |
| Після `route:cache` зміни маршрутів не працюють | стара кеш-версія | `php artisan route:clear` |
| У Sentry порожньо | порожній DSN або старий кеш конфігурації | перевірити `.env`, `php artisan config:clear`, `php artisan sentry:test` |
| Зміни в CSS/Blade не видно | кеш браузера або views | `Ctrl+F5`; `php artisan view:clear` |
