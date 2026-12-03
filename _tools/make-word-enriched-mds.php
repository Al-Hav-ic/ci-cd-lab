<?php

declare(strict_types=1);

/**
 * Build enriched Markdown sources for Word reports:
 * title page + original REPORT.md, with screenshot references inserted
 * at the right places (labs 4 and 5 had "ВСТАВИТИ СКРІН" markers).
 *
 * Lab 6 REPORT.md already references 30 screenshots.
 */

$labMeta = [
    1 => ['Звіт з лабораторної роботи №1', 'Керування версіями та налаштування CI/CD-пайплайну для PHP-проєкту'],
    2 => ['Звіт з лабораторної роботи №2', 'Проєктування веб-системи: аналіз предметної галузі, Use Case та UML-діаграми'],
    3 => ['Звіт з лабораторної роботи №3', 'Основи PHP: структури даних, функції, винятки, Composer'],
    4 => ['Звіт з лабораторної роботи №4', 'ООП в PHP: наслідування, трейти, патерни проєктування, SOLID'],
    5 => ['Звіт з лабораторної роботи №5', 'Laravel: маршрути, API, ProductController, безпека, тести'],
    6 => ['Звіт з лабораторної роботи №6', 'Робота з базами даних з використанням фреймворку Laravel'],
];

function titlePage(string $title, string $theme, int $lab): string
{
    $p = "# {$title}\n\n## Титульна сторінка\n\n";
    $p .= "МІНІСТЕРСТВО ОСВІТИ І НАУКИ УКРАЇНИ\n\n";
    $p .= "КАРПАТСЬКИЙ НАЦІОНАЛЬНИЙ УНІВЕРСИТЕТ\n\n";
    $p .= "Кафедра комп'ютерних наук та інформаційних систем\n\n";
    $p .= "Лабораторна робота №{$lab}\n\n";
    $p .= "з курсу «Бази даних та веб-технології» на тему:\n\n";
    $p .= "«{$theme}»\n\n";
    $p .= "Виконав: Гавриленко Олексій (Al-Hav-ic)\n\n";
    $p .= "Студент групи КН-41\n\n";
    $p .= "«___» ______________ 2026 р.\n\n";
    $p .= "Перевірив: ______________________\n\n";
    $p .= "«___» ______________ 2026 р. (оцінка, підпис)\n\n";
    $p .= "м. Івано-Франківськ\n\n";
    $p .= "2026\n\n---\n\n";

    return $p;
}

function insertAfterLine(string $md, string $needle, array $imageLines): string
{
    $lines = explode("\n", $md);
    foreach ($lines as $k => $line) {
        if (strpos($line, $needle) !== false) {
            array_splice($lines, $k + 1, 0, $imageLines);

            return implode("\n", $lines);
        }
    }
    fwrite(STDERR, "ANCHOR NOT FOUND: {$needle}\n");

    return $md;
}

function replaceLineContaining(string $md, string $needle, array $imageLines): string
{
    $lines = explode("\n", $md);
    foreach ($lines as $k => $line) {
        if (strpos($line, $needle) !== false) {
            array_splice($lines, $k, 1, $imageLines);

            return implode("\n", $lines);
        }
    }
    fwrite(STDERR, "LINE NOT FOUND: {$needle}\n");

    return $md;
}

/* ------------------------------------------------------------ lab 4 */

$md = file_get_contents('D:/PhPLabs/lab4/REPORT.md');
$md = titlePage($labMeta[4][0], $labMeta[4][1], 4) . $md;

// §4.1 Моделі домену: реальні скріншоти коду моделей
$md = insertAfterLine($md, 'app/Models/Customer.php', [
    '![AbstractEntity](screenshots/01-abstract-entity.png)',
    '',
    '![Модель Product — домен](screenshots/02a-product.png)',
    '',
    '![Модель Customer — домен](screenshots/02b-customer.png)',
    '',
    '![ExportableInterface + JsonExportTrait](screenshots/03-json-export-trait.png)',
]);

// §4.2 Патерни: реальні скріншоти Singleton / Factory / DI
$md = insertAfterLine($md, 'молоко з лаб. 3.', [
    '![Database — Singleton](screenshots/04-database-singleton.png)',
    '',
    '![EntityFactory](screenshots/05-entity-factory.png)',
    '',
    '![EntityService — DI](screenshots/06a-entity-service.png)',
    '',
    '![ConsoleLogger і FileLogger](screenshots/06b-loggers.png)',
]);

// §4.3 lab4-demo.php: реальний скріншот виводу демо
$md = insertAfterLine($md, 'браузер: `/lab4-demo.php`', [
    '![Вивід public/lab4-demo.php — Singleton, JSON, DI, варіант 6](screenshots/07-index-output.png)',
]);

// §4.4 App\Tasks (варіант 6): реальні скріншоти задач
$md = insertAfterLine($md, 'StockProduct` / `CatalogProduct', [
    '![App\Tasks — Store](screenshots/08a-store.png)',
    '',
    '![Ієрархія Person → Student](screenshots/08b-person-student.png)',
    '',
    '![Ієрархія Teacher → DepartmentHead](screenshots/08c-teacher-head.png)',
    '',
    '![Tasks/Triangle](screenshots/08d-triangle.png)',
]);

// §4.5 CI: замінюємо позначку на реальний скріншот CI + місце для Kanban
$md = replaceLineContaining($md, '**ВСТАВИТИ СКРІН:** вивід demo', [
    '![PR #10 — зелений CI](screenshots/09-pr-ci.png)',
    '',
    '![Kanban / Issue #15](screenshots/10-kanban.png)',
]);

// §5 таблиця скріншотів: актуалізуємо відповідно до наявних файлів
$md = str_replace(
    "| 1–6 | `01`…`06` | AbstractEntity, Product, trait, Database, Factory, EntityService |\n| 7 | `07-index-output.png` | Singleton, JSON, DI, **варіант 6** |\n| 8 | `08-tasks-variant6.png` | `Store`, ієрархія Person, `Triangle` |\n| 9–10 | PR CI, Kanban |",
    "| 1–6 | `01`–`06b` | AbstractEntity, Product, Customer, trait, Database, Factory, EntityService, логери |\n| 7 | `07-index-output.png` | Singleton, JSON, DI, **варіант 6** |\n| 8 | `08a`–`08d` | `Store`, ієрархія Person, `Triangle` |\n| 9 | `09-pr-ci.png` | PR #10 — зелений CI |\n| 10 | `10-kanban.png` | GitHub: Issue #15 закрита, Kanban Done |",
    $md
);

file_put_contents('D:/PhPLabs/lab4/_captures/REPORT4-WORD.md', $md);
echo "lab4 enriched\n";

/* ------------------------------------------------------------ lab 5 */

$md = file_get_contents('D:/PhPLabs/lab5/REPORT.md');
$md = titlePage($labMeta[5][0], $labMeta[5][1], 5) . $md;

// прибираємо чеклист «Місця для скріншотів» — скріншоти тепер вставлені в тексті
$lines = explode("\n", $md);
$kept = [];
foreach ($lines as $line) {
    if (trim($line) === '### Місця для скріншотів (чеклист)') {
        continue;
    }
    if (preg_match('/^> \*\*ВСТАВИТИ СКРІН:\*\* `\d/', $line) === 1) {
        continue;
    }
    $kept[] = $line;
}
$md = implode("\n", $kept);

// §4.2 Ініціалізація Laravel: serve + welcome
$md = insertAfterLine($md, 'для сумісності з лаб. 3.', [
    '![php artisan key:generate, php artisan serve](screenshots/01-artisan-serve.png)',
    '',
    '![Стартова сторінка Laravel у браузері](screenshots/02-laravel-welcome.png)',
]);

// §4.3 ProductController: лістинг
$md = insertAfterLine($md, 'не повторний GET', [
    '![ProductController.php](screenshots/03-product-controller.png)',
]);

// §4.5 Маршрути: routes/web.php + route:list
$md = insertAfterLine($md, 'route:list --path=products`', [
    '![routes/web.php — prefix, middleware, whereNumber](screenshots/04-routes-web.png)',
    '',
    '![php artisan route:list для products](screenshots/06-route-list.png)',
]);

// §4.6 Middleware: CheckAppClient + реєстрація
$md = insertAfterLine($md, 'не блокує `postJson`', [
    '![CheckAppClient.php + фрагмент bootstrap/app.php](screenshots/05-middleware-register.png)',
]);

// §4.8 Тести та CI: замінюємо позначку на реальні скріншоти
$md = replaceLineContaining($md, '**ВСТАВИТИ СКРІН:** `php artisan test`', [
    '![php artisan test — зелений](screenshots/11-artisan-test.png)',
    '',
    '![GitHub Actions — зелений пайплайн для PR #11](screenshots/12-pr-ci.png)',
]);

// §4.9 Ручні перевірки (curl): 4 скріншоти після таблиці
$md = insertAfterLine($md, 'X-App-Client: PartnerPortal', [
    '![GET /products — 200](screenshots/07-get-products-200.png)',
    '',
    '![GET /products/999 — 404](screenshots/08-get-product-404.png)',
    '',
    '![POST /products без заголовка — 403](screenshots/09-post-forbidden.png)',
    '',
    '![POST /products з X-App-Client — 201 + Enforced](screenshots/10-post-created.png)',
]);

// Кінець §5: Kanban / Issue закрита
$md = insertAfterLine($md, 'обгортка OOP-демо для CLI', [
    '![Issue #16 закрита, Kanban Done](screenshots/13-kanban-done.png)',
]);

file_put_contents('D:/PhPLabs/lab5/_captures/REPORT5-WORD.md', $md);
echo "lab5 enriched\n";

/* ------------------------------------------------------------ lab 6 */

$md = file_get_contents('D:/PhPLabs/lab6/REPORT.md');
$md = titlePage($labMeta[6][0], $labMeta[6][1], 6) . $md;
file_put_contents('D:/PhPLabs/lab6/_captures/REPORT6-WORD.md', $md);
echo "lab6 enriched\n";

/* ------------------------------------------------------------ lab 7 */

$labMeta[7] = ['Звіт до лабораторної роботи №7', 'Представлення даних (Views): шаблонізатор Blade, компоненти та взаємодія через форми'];
if (! is_dir('D:/PhPLabs/lab7/_captures')) {
    mkdir('D:/PhPLabs/lab7/_captures', 0777, true);
}
$md = file_get_contents('D:/PhPLabs/lab7/REPORT.md');
$md = titlePage($labMeta[7][0], $labMeta[7][1], 7) . $md;
file_put_contents('D:/PhPLabs/lab7/_captures/REPORT7-WORD.md', $md);
echo "lab7 enriched\n";

/* ------------------------------------------------------------ lab 8 */

$labMeta[8] = ['Звіт до лабораторної роботи №8', 'Автентифікація, авторизація та документування REST API: Sanctum, Policies, API Resources, OpenAPI/Swagger'];
if (! is_dir('D:/PhPLabs/lab8/_captures')) {
    mkdir('D:/PhPLabs/lab8/_captures', 0777, true);
}
$md = file_get_contents('D:/PhPLabs/lab8/REPORT.md');
$md = titlePage($labMeta[8][0], $labMeta[8][1], 8) . $md;
file_put_contents('D:/PhPLabs/lab8/_captures/REPORT8-WORD.md', $md);
echo "lab8 enriched\n";

/* ------------------------------------------------------------ lab 1 */

$md = file_get_contents('D:/PhPLabs/lab1/REPORT.md');

// маркери «Скріншот N.» лишаються в тексті, зображення вставляється під кожним
$md = insertAfterLine($md, '**Скріншот 1.**', [
    '![Червоний CI: лог Pint із порушеннями](screenshots/01-red-ci.png)',
]);
$md = insertAfterLine($md, '**Скріншот 2.**', [
    '![GitHub Secrets: значення замасковано (***)](screenshots/02-secret-masked.png)',
]);
$md = insertAfterLine($md, '**Скріншот 3.**', [
    '![Заблокований Merge у демо-PR #21](screenshots/03-merge-blocked.png)',
]);
$md = insertAfterLine($md, '**Скріншот 4.**', [
    '![README із зеленим бейджем CI](screenshots/04-readme-badge.png)',
]);
$md = insertAfterLine($md, '**Скріншот 5.**', [
    '![Kanban-дошка: Todo / In Progress / Done](screenshots/05-kanban.png)',
]);
$md = insertAfterLine($md, '**Скріншот 6.**', [
    '![Закрита Issue #3 з історією активності](screenshots/06-issue-closed.png)',
]);

$md = titlePage($labMeta[1][0], $labMeta[1][1], 1) . $md;
file_put_contents('D:/PhPLabs/lab1/_captures/REPORT1-WORD.md', $md);
echo "lab1 enriched\n";

/* ------------------------------------------------------------ lab 2 */

$md = file_get_contents('D:/PhPLabs/lab2/REPORT.md');

// маркер у §3.7 лишається, скріншот вставляється під ним
$md = insertAfterLine($md, '**ВСТАВИТИ СКРІН:** PR #8', [
    '![PR #8 — файли docs/ і зелений CI](screenshots/07-pr-green-ci.png)',
]);

// чеклист «Місця для скріншотів» лишається, зображення під кожним пунктом
$md = insertAfterLine($md, '`01` — GitHub: паспорт', [
    '![Паспорт системи та актори в architecture.md на GitHub](screenshots/01-architecture-overview.png)',
]);
$md = insertAfterLine($md, '`02` — UC «Оформити покупку»', [
    '![Повна форма UC «Оформити покупку»](screenshots/02-use-case-full.png)',
]);
$md = insertAfterLine($md, '`03`–`04` — `docs/use-case-diagram.png`', [
    '![Use Case діаграма (повний вигляд)](screenshots/03-use-case-diagram.png)',
    '',
    '![Фрагмент include/extend на Use Case діаграмі](screenshots/04-use-case-relations.png)',
]);
$md = insertAfterLine($md, '`05`–`06` — `docs/class-diagram.png`', [
    '![Class діаграма (повний вигляд)](screenshots/05-class-diagram.png)',
    '',
    '![Композиція Order–OrderItem та агрегація Category–Product](screenshots/06-class-relations.png)',
]);
// `07` уже вставлено в §3.7 — дублювати не потрібно
$md = insertAfterLine($md, '`08` — preview `architecture.md`', [
    '![Рендер architecture.md з вбудованою UC-діаграмою](screenshots/08-architecture-render.png)',
]);

$md = titlePage($labMeta[2][0], $labMeta[2][1], 2) . $md;
file_put_contents('D:/PhPLabs/lab2/_captures/REPORT2-WORD.md', $md);
echo "lab2 enriched\n";

/* ------------------------------------------------------------ lab 3 */

$md = file_get_contents('D:/PhPLabs/lab3/REPORT.md');

// §4.2 EntityArray: код + браузер
$md = insertAfterLine($md, 'HTML-списки, `htmlspecialchars', [
    '![Код app/Models/EntityArray.php](screenshots/01-entity-array-code.png)',
    '',
    '![Браузер /lab3-entity-array.php](screenshots/02-entity-array-browser.png)',
]);

// §4.3 EntityFunctions
$md = insertAfterLine($md, 'на початку файлу', [
    '![Код app/Services/EntityFunctions.php](screenshots/03-entity-functions.png)',
]);

// §4.4 lab3-demo: код демо, маркер лишається, під ним — браузерний вивід
$md = insertAfterLine($md, 'коректного `applyDiscount(1000, 10)`', [
    '![public/lab3-demo.php — Faker, closure, фільтр](screenshots/04-index-faker-closure.png)',
]);
$md = insertAfterLine($md, '**ВСТАВИТИ СКРІН:** браузер', [
    '![Браузер /lab3-demo.php — повний вивід](screenshots/06-browser-full-output.png)',
]);

// §4.5 DataProcessor (варіант 6)
$md = insertAfterLine($md, 'Приклад на сторінці демо', [
    '![Код app/Services/DataProcessor.php — варіант 6](screenshots/05-data-processor.png)',
]);

// §4.6 маркер лишається, під ним — composer, CI, Issue/Kanban
$md = insertAfterLine($md, '**ВСТАВИТИ СКРІН:** CI PR', [
    '![composer.json з fakerphp/faker](screenshots/07-composer-faker.png)',
    '',
    '![PR #9 — зелений CI](screenshots/08-pr-ci-green.png)',
    '',
    '![Issue #14 закрита, Kanban Done](screenshots/09-issue-kanban.png)',
]);

$md = titlePage($labMeta[3][0], $labMeta[3][1], 3) . $md;
file_put_contents('D:/PhPLabs/lab3/_captures/REPORT3-WORD.md', $md);
echo "lab3 enriched\n";
