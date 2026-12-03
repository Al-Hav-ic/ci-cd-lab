<?php

declare(strict_types=1);

/**
 * Build the project guide page (гайд по роботі з проєктом):
 * запуск, облікові записи, веб і API, Swagger, тести, CI/CD, типові проблеми.
 *
 * Two variants (same style as theory index):
 *   - workspace root: D:/PhPLabs/project-guide.html    → back-link to theory-index.html
 *   - repository:     ci-cd-lab/docs/guide.html        → back-link to docs/theory/index.html
 */

$root = dirname(__DIR__);
$repo = $root.'/ci-cd-lab';
$styleFile = $root.'/theory-lab1.html';

if (! is_file($styleFile)) {
    fwrite(STDERR, "Missing {$styleFile}\n");
    exit(1);
}

$html = file_get_contents($styleFile);
if (! preg_match('/<style>(.*?)<\/style>/s', $html, $m)) {
    fwrite(STDERR, "Cannot extract CSS\n");
    exit(1);
}
$css = $m[1];

/* single-column layout (no sidebar) + hero link button */
$css .= <<<'CSS'

.wrap{grid-template-columns:minmax(0,1fr)}
.hero-links{margin-top:16px}
.hero-links a{display:inline-block;background:rgba(255,255,255,.14);border:1px solid rgba(255,255,255,.35);
  border-radius:999px;padding:8px 18px;color:#fff;text-decoration:none;font-weight:600;font-size:14px}
.hero-links a:hover{background:rgba(255,255,255,.24)}
CSS;

function e(string $s): string
{
    return htmlspecialchars($s, ENT_QUOTES);
}

$body = <<<'HTML'

<header class="hero">
  <div class="hero-in">
    <p class="eyebrow">ci-cd-lab · Система «Супермаркет» · лабораторні 1–8</p>
    <h1>Гайд по роботі з проєктом</h1>
    <p>Все для запуску та перевірки проєкту: встановлення, облікові записи з паролями, вебінтерфейс, REST API з токенами, Swagger UI, тести та CI/CD-цикл на GitHub.</p>
    <div class="chips">
      <span class="chip">Laravel 12</span><span class="chip">SQLite</span><span class="chip">Sanctum</span><span class="chip">Swagger</span><span class="chip">GitHub Actions</span>
    </div>
    <div class="hero-links"><a href="%%INDEX%%">← Збірник теорії (мапа всіх теоретичних файлів)</a></div>
  </div>
</header>

<div class="wrap">
  <main>

  <section class="card" id="about">
    <h2><span class="num">01</span>Що це за проєкт</h2>
    <p><b>ci-cd-lab</b> — навчальний проєкт «Система продажу товарів у супермаркеті» (Гавриленко Олексій, Al-Hav-ic), який нарощується впродовж восьми лабораторних робіт: Git і CI/CD → проєктування (Use Case, UML) → PHP → ООП → Laravel API → бази даних → Blade-інтерфейс → Sanctum, Policies, Swagger.</p>
    <ul>
      <li>Репозиторій: <a href="https://github.com/Al-Hav-ic/ci-cd-lab">github.com/Al-Hav-ic/ci-cd-lab</a>;</li>
      <li>кожна лабораторна — окрема гілка <code>feature/*</code> і Pull Request (merge — після рев'ю одногрупника);</li>
      <li>теорія до кожної лаби — у збірнику: <a href="%%INDEX%%">theory-index.html / docs/theory/index.html</a>.</li>
    </ul>
  </section>

  <section class="card" id="prereq">
    <h2><span class="num">02</span>Передумови</h2>
    <table>
      <thead><tr><th>Інструмент</th><th>Де знаходиться</th><th>Примітка</th></tr></thead>
      <tbody>
        <tr><td>PHP 8.2</td><td><code>D:\PhPLabs\_tools\php\php.exe</code></td><td>не в PATH — викликати повним шляхом</td></tr>
        <tr><td>Composer</td><td><code>D:\PhPLabs\_tools\composer.phar</code></td><td>запуск: <code>php.exe composer.phar …</code></td></tr>
        <tr><td>Git</td><td>у PATH</td><td>—</td></tr>
        <tr><td>GitHub CLI (gh)</td><td>у PATH</td><td>авторизований як Al-Hav-ic</td></tr>
        <tr><td>Chrome</td><td><code>C:\Program Files\Google\Chrome</code></td><td>для Swagger UI та PDF-звітів</td></tr>
      </tbody>
    </table>
  </section>

  <section class="card" id="quickstart">
    <h2><span class="num">03</span>Швидкий старт</h2>
<pre># 1. Клонувати та встановити залежності
git clone https://github.com/Al-Hav-ic/ci-cd-lab.git
cd ci-cd-lab
D:\PhPLabs\_tools\php\php.exe D:\PhPLabs\_tools\composer.phar install

# 2. Конфігурація оточення
copy .env.example .env
D:\PhPLabs\_tools\php\php.exe artisan key:generate

# 3. База даних (SQLite) з демо-даними
D:\PhPLabs\_tools\php\php.exe artisan migrate:fresh --seed

# 4. Запуск dev-сервера
D:\PhPLabs\_tools\php\php.exe artisan serve --host=127.0.0.1 --port=8000</pre>
    <ul>
      <li>БД для сервера — файл <code>database/database.sqlite</code>; тести жорстко використовують окрему in-memory SQLite (<code>phpunit.xml</code>), тому <code>artisan test</code> не чіпає демо-дані;</li>
      <li><code>APP_DEBUG</code>: <code>true</code> — з трейсами для відладки (стандарт <code>.env.example</code>); <code>false</code> — чисті JSON-помилки без трейсів (як у робочому <code>.env</code>, зручно для Swagger і скріншотів);</li>
      <li>якщо порт 8000 зайнятий: <code>Get-NetTCPConnection -LocalPort 8000</code> → <code>Stop-Process -Id &lt;PID&gt;</code> або запустити на іншому порту.</li>
    </ul>
  </section>

  <section class="card" id="accounts">
    <h2><span class="num">04</span>Облікові записи та паролі</h2>
    <p>Створюються сідером (<code>php artisan db:seed</code>) для демонстрації авторизації лаб. 8:</p>
    <table>
      <thead><tr><th>Логін (email)</th><th>Пароль</th><th>Ім'я</th><th>Роль у демо</th></tr></thead>
      <tbody>
        <tr><td><code>owner@lab.test</code></td><td><code>password123</code></td><td>Олена Власниця</td><td>власник товарів 1–4: бачить кнопки «Редаг./Видалити», у API отримує 201</td></tr>
        <tr><td><code>neighbour@lab.test</code></td><td><code>password123</code></td><td>Іван Сусід</td><td>власник товарів 5–8: чужі записи — лише перегляд, DELETE чужого → 403</td></tr>
      </tbody>
    </table>
    <ul>
      <li>новий користувач: сторінка <a href="http://127.0.0.1:8000/register">/register</a> (веб) або <code>POST /api/v1/register</code>;</li>
      <li>пароли демонстраційні і не є секретом (їх видно у <code>database/seeders/DatabaseSeeder.php</code> у відкритому репозиторії);</li>
      <li>GitHub-облікові дані в проєкті не зберігаються — робота з репозиторієм через <code>gh</code> CLI (авторизація один раз: <code>gh auth login</code>).</li>
    </ul>
  </section>

  <section class="card" id="web">
    <h2><span class="num">05</span>Вебінтерфейс</h2>
    <p>Після <code>artisan serve</code>: <a href="http://127.0.0.1:8000">http://127.0.0.1:8000</a></p>
    <table>
      <thead><tr><th>Сторінка</th><th>URL</th><th>Доступ</th></tr></thead>
      <tbody>
        <tr><td>Головна</td><td><code>/</code></td><td>публічна</td></tr>
        <tr><td>Каталог товарів</td><td><code>/shop</code></td><td>перегляд — всім; створення/редагування/видалення — після входу, <b>лише власник запису</b> (ProductPolicy)</td></tr>
        <tr><td>Вхід / реєстрація</td><td><code>/login</code>, <code>/register</code></td><td>гості (автентифікованих перекидає з літералів guest-middleware)</td></tr>
        <tr><td>Керування рештою сутностей</td><td><code>/manage/categories</code>, <code>/customers</code>, <code>/discounts</code>, <code>/orders</code>, <code>/reviews</code></td><td>відкриті сторінки CRUD (лаб. 7)</td></tr>
        <tr><td>Сторінка 403</td><td><code>/shop/{id}/edit</code> чужого запису</td><td>кастомна <code>errors/403.blade.php</code></td></tr>
      </tbody>
    </table>
    <p><b>Сценарій перевірки авторизації:</b> 1) увійти як <code>owner@lab.test</code> — у каталозі кнопки біля товарів 1–4; 2) вийти, увійти як <code>neighbour@lab.test</code> — кнопок біля чужих немає; 3) відкрити напряму <code>/shop/1/edit</code> — сторінка 403. Navbar перемикається директивами <code>@guest</code>/<code>@auth</code>, кнопки — <code>@can</code>.</p>
  </section>

  <section class="card" id="api">
    <h2><span class="num">06</span>REST API: /api/v1 (лаб. 8)</h2>
    <table>
      <thead><tr><th>Ендпоінт</th><th>Метод</th><th>Доступ</th></tr></thead>
      <tbody>
        <tr><td><code>/api/v1/register</code>, <code>/api/v1/login</code></td><td>POST</td><td>публічні</td></tr>
        <tr><td><code>/api/v1/products</code>, <code>/api/v1/products/{id}</code></td><td>GET</td><td>публічні</td></tr>
        <tr><td><code>/api/v1/categories</code>, <code>/discounts</code>, <code>/reviews</code></td><td>GET</td><td>публічні (read-only)</td></tr>
        <tr><td><code>/api/v1/logout</code>, <code>/api/v1/user</code></td><td>POST, GET</td><td>Bearer-токен</td></tr>
        <tr><td><code>/api/v1/products</code> (створення)</td><td>POST</td><td>Bearer-токен → 201, без токена → 401</td></tr>
        <tr><td><code>/api/v1/products/{id}</code></td><td>PUT, DELETE</td><td>Bearer-токен + Policy: власник → 200, інший → 403</td></tr>
      </tbody>
    </table>
<pre># отримати токен
curl -X POST http://127.0.0.1:8000/api/v1/login ^
  -H "Content-Type: application/json" ^
  -d "{\"email\":\"owner@lab.test\",\"password\":\"password123\"}"
# → {"user":{...},"token":"4|AbC..."}

# запит із токеном
curl http://127.0.0.1:8000/api/v1/products -H "Authorization: Bearer 4|AbC..." -H "Accept: application/json"

# демонстрація кодів: без токена → 401; DELETE чужого товару з токеном → 403</pre>
    <p class="small">Завжди додавайте <code>Accept: application/json</code> — інакше помилки валідації повернуться редіректом, а не JSON.</p>
    <h3>Legacy API лаб. 5–6 (не змінюється)</h3>
    <p>Ендпоінти <code>/products</code>, <code>/catalog</code>, <code>/orders</code>, <code>/carts</code>, <code>/reviews</code>, <code>/discounts</code> працюють на сесіях без токенів. Записи (POST/PUT/DELETE) до <code>/products</code> та <code>/catalog</code> вимагають заголовок <code>X-App-Client</code> (будь-яке значення, напр. <code>PartnerPortal</code>) — інакше <b>403</b> з <code>X-Security-Policy: Enforced</code>.</p>
  </section>

  <section class="card" id="swagger">
    <h2><span class="num">07</span>Swagger UI</h2>
    <p>Адреса: <a href="http://127.0.0.1:8000/api/documentation">http://127.0.0.1:8000/api/documentation</a></p>
    <ol class="steps">
      <li>Розгорнути <b>POST /api/v1/login</b> → Try it out → вписати email/password → <b>Execute</b> → скопіювати <code>token</code> з відповіді;</li>
      <li>кнопка <b>Authorize</b> (зверху) → вставити токен у поле <code>bearerAuth</code> → Authorize → Close;</li>
      <li>далі будь-яка операція з <b>Try it out → Execute</b> виконує реальні запити: <code>201</code> для власних записів, <code>403</code> для чужих, <code>401</code> після Logout в Authorize.</li>
    </ol>
    <p>Після змін в OpenAPI-атрибутах контролерів перегенерувати документацію: <code>php artisan l5-swagger:generate</code>.</p>
  </section>

  <section class="card" id="tests">
    <h2><span class="num">08</span>Тести та стиль коду</h2>
<pre>D:\PhPLabs\_tools\php\php.exe artisan test
# → 27 passed (78 assertions): лаб. 3–8, включно з ProductApiSecurityTest (401/403)

D:\PhPLabs\_tools\php\php.exe vendor\laravel\pint\builds\pint --test
# → PASS: PSR-12 + Laravel preset</pre>
  </section>

  <section class="card" id="cicd">
    <h2><span class="num">09</span>CI/CD цикл на GitHub</h2>
    <ol class="steps">
      <li><b>Issue</b> на GitHub (мітка <code>enhancement</code>) → додати на Kanban-дошку в колонку <b>In Progress</b>;</li>
      <li><b>гілка</b> <code>feature/*</code> від гілки попередньої лабораторної (не від main) — так PR містить усі нові лаби;</li>
      <li>коміти за <b>Conventional Commits</b> (<code>feat:</code>, <code>fix:</code>, <code>docs:</code>…), закриття задачі — <code>(Resolves #N)</code>;</li>
      <li><b>push</b> → Pull Request → CI <code>php-ci.yml</code>: composer install → migrate → <code>pint --test</code> → <code>artisan test</code>;</li>
      <li><b>рев'ю</b> одногрупника (branch protection: 1 approval, <code>enforce_admins</code>) → merge у <code>main</code> → Kanban-картка в <b>Done</b>.</li>
    </ol>
    <table>
      <thead><tr><th>Дія</th><th>Команда</th></tr></thead>
      <tbody>
        <tr><td>перевірити статус CI на PR</td><td><code>gh pr view 25 --repo Al-Hav-ic/ci-cd-lab --json statusCheckRollup</code></td></tr>
        <tr><td>створити PR</td><td><code>gh pr create --base main --head feature/… --title … --body-file …</code></td></tr>
        <tr><td>Kanban-дошка</td><td><code>https://github.com/users/Al-Hav-ic/projects/1</code></td></tr>
      </tbody>
    </table>
    <div class="note"><b>Чому PR не зливається сам</b>Захист гілки вимагає схвалення іншого користувача — це навмисно: проходить повний цикл code review.</div>
  </section>

  <section class="card" id="troubleshooting">
    <h2><span class="num">10</span>Типові проблеми</h2>
    <table>
      <thead><tr><th>Симптом</th><th>Причина</th><th>Дія</th></tr></thead>
      <tbody>
        <tr><td><b>419 Page Expired</b> у веб-формі</td><td>CSRF-токен сесії застарів</td><td>перезавантажити форму; <code>artisan config:clear</code></td></tr>
        <tr><td><b>401</b> у API</td><td>немає/прострочений Bearer-токен</td><td><code>POST /api/v1/login</code> → новий токен</td></tr>
        <tr><td><b>403</b> у API</td><td>чужий запис (Policy) або відсутній <code>X-App-Client</code> (legacy)</td><td>діяти під власником або додати заголовок</td></tr>
        <tr><td>HTML замість JSON-помилки</td><td>немає <code>Accept: application/json</code></td><td>додати заголовок (для <code>/api/*</code> JSON гарантовано через <code>shouldRenderJsonWhen</code>)</td></tr>
        <tr><td>«Address already in use» :8000</td><td>попередній serve ще живий</td><td><code>Stop-Process</code> за PID або інший порт</td></tr>
        <tr><td>«composer not recognized»</td><td>Composer не в PATH</td><td>викликати через <code>php.exe composer.phar</code></td></tr>
        <tr><td>CI не запустився</td><td>зміни не запушені</td><td><code>git push</code> → перевірити вкладку Actions</td></tr>
      </tbody>
    </table>
  </section>

  </main>
</div>

<footer>
  <p>Гайд по проєкту ci-cd-lab · теорія до всіх лабораторних — у <a href="%%INDEX%%">збірнику теорії</a> · репозиторій: <a href="https://github.com/Al-Hav-ic/ci-cd-lab">Al-Hav-ic/ci-cd-lab</a></p>
</footer>
<a class="top" href="#" title="Вгору" aria-label="Вгору">↑</a>

HTML;

/* two variants: only the back-link to the index differs */
foreach ([
    $root.'/project-guide.html' => 'theory-index.html',
    $repo.'/docs/guide.html' => 'theory/index.html',
] as $dest => $indexLink) {
    $out = str_replace('%%INDEX%%', $indexLink, $body);
    $page = <<<PAGE
<!DOCTYPE html>
<html lang="uk">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Гайд по роботі з проєктом ci-cd-lab</title>
<style>
{$css}
</style>
</head>
<body>
{$out}
</body>
</html>

PAGE;
    $dir = dirname($dest);
    if (! is_dir($dir)) {
        mkdir($dir, 0777, true);
    }
    file_put_contents($dest, $page);
    echo "Built {$dest}\n";
}
