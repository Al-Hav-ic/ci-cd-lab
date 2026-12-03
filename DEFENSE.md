# Захист ЛР 9: покроковий гайд (копіюй команди і виконуй)

Гілка: `main` (після злиття PR #27) · Проєкт: `D:\PhPLabs\ci-cd-lab` · Захист: 5–7 хвилин (живе демо)

Як користуватися: кожен блок ` ```powershell ` копіюється **цілком** у PowerShell. Після блоку написано, **що має з'явитися**. Якщо вийшло інакше, перейди до розд. 10.

---

## 0. Що має бути на комп'ютері

| Що | Де / як перевірити |
|---|---|
| Windows + PowerShell | за замовчуванням |
| PHP 8.2 | `D:\PhPLabs\_tools\php\php.exe` (в системному PATH його немає, тому далі використовуємо alias) |
| Composer | `D:\PhPLabs\_tools\composer.phar` (запускається через PHP, див. розд. 1.1) |
| Git + доступ до GitHub | `git --version` |
| Інтернет | потрібен для `composer install` і для Sentry |
| Обліковий запис sentry.io | потрібен лише для розд. 5.5 |

---

## 1. Налаштування (один раз, близько 10 хвилин)

### 1.1 Команди PHP і Composer

```powershell
Set-Alias php "D:\PhPLabs\_tools\php\php.exe"
function composer { & "D:\PhPLabs\_tools\php\php.exe" "D:\PhPLabs\_tools\composer.phar" @args }
php -v
composer --version
```

Очікуємо: `PHP 8.2.x` і `Composer version 2.x`.

> Ці два рядки (`Set-Alias` і `function composer`) діють лише **у тому вікні PowerShell, де їх запущено**. У кожному новому вікні їх треба запустити знову.

### 1.2 Код проєкту

Якщо папки `D:\PhPLabs\ci-cd-lab` ще немає:

```powershell
cd D:\PhPLabs
git clone https://github.com/Al-Hav-ic/ci-cd-lab.git
cd D:\PhPLabs\ci-cd-lab
git switch main
```

Якщо папка вже є:

```powershell
cd D:\PhPLabs\ci-cd-lab
git switch main
git pull --ff-only
```

Очікуємо: останній коміт у `git log --oneline -1` — `Merge pull request #27 ...` (або новіший).

### 1.3 Залежності

```powershell
cd D:\PhPLabs\ci-cd-lab
composer install --no-interaction
```

Очікуємо: багато рядків `DONE` і в кінці `... packages you are using are looking for funding`. Займає 1–3 хвилини. Без повідомлень `Your requirements could not be resolved`.

### 1.4 Файл `.env` і ключ застосунку

Файл `.env` не зберігається в git. Його створюємо з шаблону:

```powershell
Copy-Item .env.example .env
php artisan key:generate
```

Очікуємо: `INFO  Application key set successfully.` (або схоже повідомлення). У `.env` з'явиться рядок `APP_KEY=base64:...`.

### 1.5 База даних (SQLite) і демо-дані

```powershell
New-Item -ItemType File -Path database\database.sqlite -Force | Out-Null
php artisan migrate:fresh --seed --force
```

> **УВАГА:** `migrate:fresh` стирає всі дані в `database.sqlite` і заповнює базу демо-даними. Виконуй перед захистом, а не під час.

Очікуємо: список міграцій з `DONE`, у кінці `INFO  Seeding database.` і `DONE`.

Що з'явиться після сіду:
- 5 категорій і 40 товарів (ID 1–40);
- товари ID **1–4** належать `owner@lab.test`, товари ID **5–8** належать `neighbour@lab.test`;
- пароль для обох: `password123`.

### 1.6 Swagger-документація і тести

```powershell
php artisan l5-swagger:generate
php artisan test
```

Очікуємо: `Regenerating docs default` і в кінці `Tests: 48 passed (146 assertions)`.

---

## 2. Запуск (два вікна PowerShell)

### Вікно A: сервер (залишити відкритим)

```powershell
cd D:\PhPLabs\ci-cd-lab
Set-Alias php "D:\PhPLabs\_tools\php\php.exe"
php artisan serve
```

Очікуємо: `INFO  Server running on [http://127.0.0.1:8000].`

Сайт тепер доступний за адресою **http://127.0.0.1:8000**.

Якщо пише `Address already in use`, звільни порт:

```powershell
Get-NetTCPConnection -LocalPort 8000 -State Listen | ForEach-Object { Stop-Process -Id $_.OwningProcess -Force }
php artisan serve
```

Або запусти на іншому порту: `php artisan serve --port=8001`. Тоді всюди в гайді замість `8000` підставляй `8001`.

### Вікно B: черга (необов'язково, але показує фонову обробку)

```powershell
cd D:\PhPLabs\ci-cd-lab
Set-Alias php "D:\PhPLabs\_tools\php\php.exe"
php artisan queue:work
```

Очікуємо: вікно чекає задач. Після створення товару (розд. 5.1 або 5.2) з'явиться рядок з `SendProductCreatedNotificationJob` і `DONE`.

### Перевірка, що все працює

Відкрий у браузері **http://127.0.0.1:8000/shop**. Має з'явитися таблиця з товарами (пагінація на 10 рядків, усього 40).

---

## 3. Структура доповіді (5–7 хвилин)

| Час | Блок | Що показати |
|---|---|---|
| 0:00–0:45 | Вступ, мета, зв'язок з ЛР 2 | UML прецедентів і класів (розд. 4) |
| 0:45–2:30 | Архітектурні рішення | IDE: дерево `app\` і код сервісу та контролера (розд. 4) |
| 2:30–4:00 | Живе демо Web і API | `/shop`, форма, 403 від Policy, Swagger або PowerShell з токеном (розд. 5.1, 5.2) |
| 4:00–5:00 | Тести і кеш маршрутів | `php artisan test`, `route:cache` (розд. 5.3, 5.4) |
| 5:00–6:00 | Sentry | `/debug/sentry-test`, панель Issues (розд. 5.5) |
| 6:00–7:00 | Висновки | 2–3 речення про DRY, SRP, якість |

---

## 4. Підготовка: що відкрити заздалегідь (за 15 хвилин)

### 4.1 IDE

Відкрий папку **`D:\PhPLabs\ci-cd-lab`** (у VS Code: `File → Open Folder`, у PhpStorm: `File → Open`).

Відкрий файли вкладками в такому порядку. Швидко: `Ctrl+P` і назва файлу.

| # | Файл (`Ctrl+P`) | Проблема, яку вирішує |
|---|---|---|
| 1 | `app/Http/Requests/Product/StoreProductRequest.php` | Правила валідації один раз для Web і API (DRY). `authorize()` повертає `true`, права перевіряє Policy |
| 2 | `app/DTO/ProductDTO.php` | Сервіс отримує типізовані дані, а не `Request` або масив |
| 3 | `app/Services/ProductService.php` | **Єдина** бізнес-логіка. `DB::transaction()` для створення; задача в чергу **після** коміту |
| 4 | `app/Http/Controllers/Web/ProductController.php` (метод `store`) | Тонкий контролер: `authorize` → сервіс → redirect |
| 5 | `app/Http/Controllers/Api/V1/ProductApiController.php` (метод `store`) | Той самий сервіс → JSON 201. Доказ DRY |
| 6 | `app/Policies/ProductPolicy.php` | Права: `update`/`delete` лише власнику (`user_id`) → 403 |
| 7 | `app/Jobs/SendProductCreatedNotificationJob.php` | Фонова дія, яка не гальмує HTTP-відповідь |
| 8 | `routes/api.php`, `routes/web.php` | Ресурсні маршрути, Route Model Binding `{product}`, жодних closures |
| 9 | `bootstrap/app.php` (блок `withExceptions`) | Sentry перехоплює винятки централізовано |
| 10 | `app/Models/Product.php` (метод `category()`) | Модель Eloquent з відношенням 1:M |

### 4.2 UML і схема БД

У провіднику Windows відкрий папку `D:\PhPLabs\ci-cd-lab\docs\`:
- `use-case-diagram.png`: діаграма прецедентів;
- `class-diagram.png`: діаграма класів.

Схема таблиці у терміналі (вікно A або окреме вікно з `Set-Alias php ...`):

```powershell
cd D:\PhPLabs\ci-cd-lab
php artisan db:table products
```

Очікуємо: колонки (`id`, `name`, `sku`, `price`, `stock_qty`, `category_id`, `user_id` тощо), індекси і зовнішні ключі. Скажи: `user_id` додано міграцією `2026_11_16_170100_add_user_id_to_products_table.php` для Policy.

### 4.3 Браузер (звичайне вікно, не інкогніто), вкладки

1. http://127.0.0.1:8000/shop
2. http://127.0.0.1:8000/login
3. http://127.0.0.1:8000/api/documentation (Swagger UI)
4. https://sentry.io → твій проєкт → **Issues**
5. https://github.com/Al-Hav-ic/ci-cd-lab/pulls (PR #27 уже злито, покажи його як доказ CI/PR-процесу)

### 4.4 Провідник і термінал

- Провідник: `D:\PhPLabs\ci-cd-lab\docs\`
- Термінал: вікно A (сервер) і окреме вікно для команд

---

## 5. Живе демо

### 5.1 Web (Blade): CRUD, валідація, права

1. **Гість:** відкрий http://127.0.0.1:8000/shop/create. Система перекине на `/login`. Так працює захист маршруту.
2. **Вхід:** на `/login` введи `owner@lab.test` / `password123` → **Увійти**.
3. **Створення:** `/shop/create`, заповни форму:
   - Назва товару: `Ноутбук Pro 16` (мінімум 3 символи);
   - Артикул / Код (SKU): `NB-DEMO-001` (має бути унікальним; якщо зайнятий, зміни на `NB-DEMO-002`);
   - Ціна, грн: `45999.99`;
   - Залишок, шт.: `10`;
   - Категорія: обери зі списку;
   - Опис: будь-який текст (необов'язково).
   
   Натисни **Зберегти**. Очікуємо зелене повідомлення `Товар успішно створено!` і новий рядок у `/shop`.
4. **Валідація:** спробуй зберегти з порожньою назвою або з уже існуючим SKU. Очікуємо червоні підказки під полями (FormRequest). Пояснення: правила в одному місці, однакові для Web і API.
5. **Редагування власного:** у `/shop` натисни **Редаг.** біля товару ID 1–4 → зміни ціну → **Зберегти**. Очікуємо повідомлення про успіх.
6. **403 для чужого (Policy):**
   - натисни **Вийти** (праворуч у меню);
   - увійди як `neighbour@lab.test` / `password123`;
   - відкрий в адресному рядку http://127.0.0.1:8000/shop/1/edit.
   
   Очікуємо сторінку **403 Forbidden**, бо товар ID 1 належить `owner@lab.test`. Це `ProductPolicy::update()`, яка перевіряє `user_id`.
7. Якщо потрібно, повтори п. 6 на товарі ID 5 від імені `owner@lab.test`: очікуємо 403 (товар належить сусіду).

### 5.2 REST API: токен Sanctum і той самий сервіс

Два способи. Достатньо одного. Спосіб **A** (PowerShell) перевірено і найнадійніший. Спосіб **B** (Swagger) наочніший для аудиторії.

#### Спосіб A: PowerShell (вікно команд, сервер з розд. 2 має працювати)

Скопіюй **весь** блок. Він логіниться, створює товар, оновлює власний товар, пробує змінити чужий і перевіряє 401.

```powershell
$base = "http://127.0.0.1:8000/api/v1"
$json = @{ Accept = "application/json"; "Content-Type" = "application/json" }

# 1. Вхід власника (owner) - отримуємо токен Sanctum
$login = Invoke-RestMethod -Method Post -Uri "$base/login" -Headers $json -Body '{"email":"owner@lab.test","password":"password123"}'
$owner = @{ Authorization = "Bearer $($login.token)"; Accept = "application/json"; "Content-Type" = "application/json" }
Invoke-RestMethod -Method Get -Uri "$base/user" -Headers $owner

# 2. Створення товару - очікуємо 201 і ID нового товару
$sku = "SM-DEMO-" + (Get-Date -Format "HHmmss")
$new = @{ name = "Смартфон Demo"; sku = $sku; price = 19999.00; stock_qty = 5; category_id = 1; description = "Створено з PowerShell"; is_active = $true } | ConvertTo-Json
$created = Invoke-RestMethod -Method Post -Uri "$base/products" -Headers $owner -Body $new
"Створено товар ID: " + $created.data.id

# 3. Оновлення власного товару (ID 1) - очікуємо 200
$p1 = (Invoke-RestMethod -Method Get -Uri "$base/products/1" -Headers $json).data
$body1 = @{ name = $p1.name; sku = $p1.sku; price = 999.50; stock_qty = 3; category_id = 1; description = "оновлено"; is_active = $true } | ConvertTo-Json
Invoke-RestMethod -Method Put -Uri "$base/products/1" -Headers $owner -Body $body1 | Out-Null
"Оновлено товар ID 1 (власник) - очікувано 200"

# 4. Той самий товар (ID 1) від сусіда (neighbour) - очікуємо 403
$login2 = Invoke-RestMethod -Method Post -Uri "$base/login" -Headers $json -Body '{"email":"neighbour@lab.test","password":"password123"}'
$neighbour = @{ Authorization = "Bearer $($login2.token)"; Accept = "application/json"; "Content-Type" = "application/json" }
try { Invoke-RestMethod -Method Put -Uri "$base/products/1" -Headers $neighbour -Body $body1; "УВАГА: сусід змінив чужий товар!" }
catch { "Сусід -> код " + $_.Exception.Response.StatusCode.value__ + " (очікувано 403)" }

# 5. Запит без токена - очікуємо 401
try { Invoke-RestMethod -Method Post -Uri "$base/products" -Headers $json -Body $new; "УВАГА: без токена пройшло" }
catch { "Без токена -> код " + $_.Exception.Response.StatusCode.value__ + " (очікувано 401)" }
```

Очікуємо (за перевіреним запуском):

```
Створено товар ID: 42                 (номер може бути іншим)
Оновлено товар ID 1 (власник) - очікувано 200
Сусід -> код 403 (очікувано 403)
Без токена -> код 401 (очікувано 401)
```

Повтор блоку: SKU береться з часу, тому повторний запуск не дає 422 через зайнятий SKU.

**Важливо для пояснення.** `PUT` (оновлення) вимагає **повне** тіло (name, sku, price, stock_qty, category_id). Якщо надіслати неповне, буде `422` ще до перевірки прав. Тому у блоці `$body1` є всі поля.

#### Спосіб B: Swagger UI

1. Відкрий http://127.0.0.1:8000/api/documentation.
2. Розділ **Auth** → `POST /login` → **Try it out** → Body:
   ```json
   { "email": "owner@lab.test", "password": "password123" }
   ```
   → **Execute**. У відповіді скопіюй значення `token` (вигляд `1|xxxxx...`).
3. Угорі сторінки натисни **Authorize** → у поле `bearerAuth` встав **лише токен** (без слова Bearer) → **Authorize** → **Close**.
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
   → **Execute** → очікуємо **201 Created**. Повтор з тим самим `sku` → **422** (унікальність у FormRequest). Змінюй SKU щоразу.
5. `PUT /products/{id}`: `id = 1` з повним тілом (скопіюй поля з `GET /products/1`) → **200**. Той самий запит, але з токеном сусіда (`neighbour@lab.test`) → **403**.
6. Натисни **Logout** в Authorize і спробуй `POST /products` → **401**.

### 5.3 Тести: `php artisan test` (і різниця Unit / Feature)

```powershell
cd D:\PhPLabs\ci-cd-lab
php artisan test
```

Очікуємо: `Tests: 48 passed (146 assertions)`.

Окремо по наборах:

```powershell
php artisan test --testsuite=Unit
php artisan test --testsuite=Feature
```

Очікуємо: `Unit` проходить за кілька мілісекунд, `Feature` за кілька секунд.

Що сказати:
- **Unit** (`tests/Unit/ProductServiceTest.php`): `new ProductService()` без БД і HTTP. Перевіряє `calculateDiscountedPrice()` і межі 0 / 100 / від'ємне значення.
- **Feature** (`tests/Feature/ProductCrudRefactoringTest.php`): повний конвеєр маршрут → FormRequest → Policy → сервіс → БД. Повільніше, але ловить інтеграцію.
- **`Queue::fake()`:** черга підмінюється, задача **не виконується**, а лише фіксується: `Queue::assertPushed(SendProductCreatedNotificationJob::class)`. Брокер не потрібен.
- `test_invalid_payload_neither_creates_product_nor_dispatches_job`: при 422 ні запису, ні задачі.
- `ServiceLayerRefactoringTest`: регресія на інші сутності. Замовлення з однаковою сумою 180 грн через Web і API (знижка 10 %), відгук неможливо схвалити через API, категорію з товарами не видалити.

Якість коду (як у CI):

```powershell
D:\PhPLabs\_tools\php\php.exe vendor\bin\pint --test
```

Очікуємо: `{"tool":"pint","result":"passed"}` і код виходу 0.

### 5.4 Кеш маршрутів `route:cache`

```powershell
cd D:\PhPLabs\ci-cd-lab
php artisan route:cache
php artisan route:list --path=api/v1
php artisan route:clear
```

Очікуємо: `INFO  Routes cached successfully.`, список маршрутів `api/v1/...`, потім `INFO  Route cache cleared successfully.`

Поясни: обробники маршрутів — контролери (`HealthCheckController`, `SystemInfoController`, `Api\V1\*`), а не closures, тому кеш стабільний. **Після показу обов'язково `route:clear`**, інакше зміни маршрутів не підхоплюються.

### 5.5 Sentry: налаштування, тест і показ події

#### A. Один раз: отримати DSN (близько 5 хвилин)

1. Відкрий https://sentry.io, увійди, створи проєкт: **Create Project** → платформа **Laravel** → назва (наприклад, `ci-cd-lab`) → **Create Project**.
2. Скопіюй DSN. Він має вигляд `https://xxxx@oXXXX.ingest.us.sentry.io/YYYY`. Його можна знайти на сторінці налаштування проєкту (**Settings → Projects → твій проєкт → Client Keys (DSN)**).
3. Відкрий `.env` у блокноті:
   ```powershell
   cd D:\PhPLabs\ci-cd-lab
   notepad .env
   ```
   Знайди і встанови рядки (вставивши свій DSN):
   ```env
   SENTRY_LARAVEL_DSN=https://ВАШ_КЛЮЧ@oXXXX.ingest.us.sentry.io/YYYY
   SENTRY_TRACES_SAMPLE_RATE=1.0
   SENTRY_SEND_DEFAULT_PII=true
   ```
   Збережи файл (`Ctrl+S`) і закрий блокнот.
4. Скинь кеш конфігурації:
   ```powershell
   php artisan config:clear
   ```

> `SENTRY_SEND_DEFAULT_PII=true` потрібен, щоб в Sentry з'явився email користувача. Тільки для локальної демонстрації. Не комітити `.env` у git.

#### B. Перевірка з'єднання

```powershell
php artisan sentry:test
```

Очікуємо: **не** `Could not discover DSN!` (це означає, що DSN не заповнено). Має з'явитися повідомлення про відправлену тестову подію. Перевір у Sentry → **Issues**.

#### C. Виняток через браузер (від імені користувача)

1. Увійди на http://127.0.0.1:8000/login як `owner@lab.test`.
2. Відкрий http://127.0.0.1:8000/debug/sentry-test.

Очікуємо сторінку помилки **500**. Це задумано: тестовий виняток `RuntimeException: Тестовий виняток для перевірки інтеграції Sentry (ЛР No9)`. Маршрут існує тільки при `APP_ENV=local`.

#### D. Виняток через API з токеном (після блоку з розд. 5.2, спосіб A, змінна `$owner` уже є)

```powershell
try { Invoke-WebRequest -Method Get -Uri "http://127.0.0.1:8000/api/v1/debug/sentry-test" -Headers $owner -UseBasicParsing } catch { "Код відповіді: " + $_.Exception.Response.StatusCode.value__ }
```

Очікуємо: `Код відповіді: 500`.

#### E. Панель Sentry

sentry.io → проєкт → **Issues** → відкрий подію `RuntimeException: Тестовий виняток ... (ЛР No9)`. Покажи:
- **Stack Trace:** `SentryTestController::__invoke` → маршрутизатор → middleware;
- **Request:** URL, метод, заголовки;
- **User:** ID і email авторизованого користувача (email лише з `SENTRY_SEND_DEFAULT_PII=true`);
- **Environment:** `local`.

> Якщо подія не з'являється: перевір, що DSN не порожній (`notepad .env`), що виконано `php artisan config:clear`, і що `APP_ENV=local`.

---

## 6. Запитання на захисті (короткі відповіді)

| Питання | Відповідь |
|---|---|
| Чому FormRequest, а не валідація в контролері? | Однакові правила для Web і API в одному місці; контролер не знає про правила; тестується окремо. |
| Чому сервіс не приймає `Request`? | `Request` — HTTP-залежність. Сервіс без нього викликається з черги, команди, Unit-тесту. |
| Де перевірка прав? | `ProductPolicy` через `$this->authorize()`. Гість → 401 (API) або `/login` (Web). Чужий → 403. |
| Що таке `DB::transaction()` тут? | Створення і оновлення атомарні. Задача в чергу ставиться **після** коміту. |
| Unit проти Feature? | Unit — без ядра і БД, мілісекунди. Feature — увесь конвеєр, перевіряє інтеграцію. |
| Чому closures не в маршрутах? | У Laravel 12 closures технічно серіалізуються (`SerializableClosure`), але кеш ламається, якщо closure захоплює несеріалізовані змінні або `$this`. Тому в курсі — контролери. |
| Навіщо `SENTRY_LARAVEL_DSN=` порожнім у тестах? | Тести не шлють фейкові помилки в продакшн-проєкт Sentry. У CI це задано в `php-ci.yml`. |
| Email у Sentry — безпечно? | Лише для локального демо (`SENTRY_SEND_DEFAULT_PII=true`). У продакшні за замовчуванням `false`. |

---

## 7. Відомі обмеження (чесно сказати на захисті)

- Рефакторинг (FormRequest + Service + тонкі контролери) виконано для **Product, Category, Discount, Review, Order**. **Customer** і **Cart** лишилися на схемі ЛР 5–7.
- Legacy JSON-API лаб. 5–6 (`/categories`, `/orders`, `/reviews`, `/discounts`, `/carts`) залишено без переїзду в `/api/v1`, щоб не ламати URL і тести попередніх лаб. Контролери при цьому тонкі і використовують ті самі сервіси, що й Web.
- Валідація ідентична для Web і API, але спрощено: `/orders` тепер має ті самі правила, що й веб (до 99 одиниць, без повторів товару).
- Sentry вимагає реального DSN з твого облікового запису sentry.io. Без нього `sentry:test` не відправить подію.
- `calculateDiscountedPrice()` покритий Unit-тестами, але поки не використовується в інтерфейсі (чиста бізнес-метрика для демонстрації).
- Лаб. 5 (`App\Http\Controllers\ProductController`, `/products`) лишилася як legacy-демо і не переведена на сервіс.

---

## 8. Метрики для звіту (до/після)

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

## 9. Шпаргалка: вимога → що показати → де

| # | Вимога захисту | Що показати | Де (шлях / URL / команда) | Розділ |
|---|---|---|---|---|
| 1 | UML прецедентів | діаграма | `docs\use-case-diagram.png` | 4.2 |
| 2 | UML класів | діаграма | `docs\class-diagram.png` | 4.2 |
| 3 | UML → структура БД | схема таблиці | `php artisan db:table products` | 4.2 |
| 4 | UML → модель Eloquent | відношення `category()` | `app\Models\Product.php` | 4.1 |
| 5 | Структура `app/` за PSR-4 | дерево папок | IDE → `app\`: `Services`, `Http\Requests\Product`, `Http\Controllers\Web`, `Http\Controllers\Api\V1`, `Policies`, `Jobs` | 4.1 |
| 6 | Тонкий контролер, товстий сервіс | `store()` і `createProduct()` | файли 4 і 5 з таблиці розд. 4.1 | 4.1 |
| 7 | `DB::transaction()` і `Job::dispatch()` | транзакція, потім черга після коміту | `app\Services\ProductService.php` (IDE: `Ctrl+F` → `DB::transaction`) | 4.1 |
| 8 | `route:cache` без closures | маршрути-контролери | `routes\web.php`, `routes\api.php` + `php artisan route:cache` | 5.4 |
| 9 | Web CRUD, валідація, Policy | форми і 403 | http://127.0.0.1:8000/shop, `/shop/create`, `/shop/1/edit` | 5.1 |
| 10 | REST API з Sanctum через той самий сервіс | Swagger або PowerShell | http://127.0.0.1:8000/api/documentation | 5.2 |
| 11 | `php artisan test` | 48 passed | `php artisan test` | 5.3 |
| 12 | Unit vs Feature, `Queue::fake()` | два тести поруч | `tests\Unit\ProductServiceTest.php`, `tests\Feature\ProductCrudRefactoringTest.php` | 5.3 |
| 13 | Sentry: stack trace, запит, користувач | подія-виняток | https://sentry.io → проєкт → **Issues** | 5.5 |

---

## 10. Якщо щось пішло не так (довідка під час захисту)

| Симптом | Причина | Що зробити |
|---|---|---|
| `php` не розпізнається | немає alias у цьому вікні | `Set-Alias php "D:\PhPLabs\_tools\php\php.exe"` (розд. 1.1) |
| `composer` не розпізнається | немає функції в цьому вікні | `function composer { & "D:\PhPLabs\_tools\php\php.exe" "D:\PhPLabs\_tools\composer.phar" @args }` |
| `Address already in use` | порт 8000 зайнятий | звільни порт (розд. 2) або `php artisan serve --port=8001` |
| `Could not discover DSN!` | DSN не заповнено | розд. 5.5 A, потім `php artisan config:clear` |
| `Application key`/`No application encryption key` | немає `.env` або `APP_KEY` | `Copy-Item .env.example .env` і `php artisan key:generate` |
| `database.sqlite` не знайдено або `could not find driver` | немає файлу БД | `New-Item -ItemType File -Path database\database.sqlite -Force` |
| `Unauthenticated` (401) у Swagger | не натиснуто **Authorize** або в поле вставлено слово `Bearer` | вставити лише токен |
| `422` при створенні товару | SKU зайнятий | змінити SKU (блок з розд. 5.2 робить це сам) |
| `422` при оновленні (PUT) | неповне тіло або SKU інший | надіслати всі поля, SKU — той самий товар |
| `/debug/sentry-test` перекидає на `/login` | маршрут захищений `auth` | увійти як `owner@lab.test` і повторити |
| Після `route:cache` зміни маршрутів не працюють | стара кеш-версія | `php artisan route:clear` |
| У Sentry порожньо | порожній DSN або старий кеш конфігурації | перевір `.env`, `php artisan config:clear`, `php artisan sentry:test` |
| Зміни в CSS/Blade не видно | кеш браузера або views | `Ctrl+F5`; `php artisan view:clear` |
| `git pull --ff-only` не працює | локальна `main` розійшлася з `origin/main` | не видаляй свої коміти без потреби; спитай того, хто веде репозиторій |

---

## 11. Перед здачею (чеклист)

- [ ] `php artisan test` → `48 passed`
- [ ] `php vendor\bin\pint --test` → `"result":"passed"`
- [ ] `php artisan route:cache` → `Routes cached successfully`, потім `php artisan route:clear`
- [ ] `.env` з реальним DSN **не закомічено** (`git status` не показує `.env`)
- [ ] `php artisan sentry:test` → подія відправлена (не `Could not discover DSN`)
- [ ] Подія `Тестовий виняток… (ЛР No9)` видна в Sentry Issues з User
- [ ] Блок PowerShell з розд. 5.2 виконано: 201 / 200 / 403 / 401
- [ ] Скріни: `php artisan test`, `route:cache`, `sentry:test`, Sentry Issues, Swagger або PowerShell (201 / 403), `/shop`, GitHub Actions, PR
