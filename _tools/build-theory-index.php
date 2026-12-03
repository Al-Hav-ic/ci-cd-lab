<?php

declare(strict_types=1);

/**
 * Build the theory index page (збірник) linking to theory-labN.html (labs 1–9).
 *
 * Two variants with different relative link prefixes:
 *   - workspace root: D:/PhPLabs/theory-index.html        → labN/theory-labN.html
 *   - repository:     ci-cd-lab/docs/theory/index.html    → theory-labN.html
 *
 * Style reuses the CSS of theory-lab1.html.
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

$labMeta = require __DIR__.'/theory-meta.php';

/* extra layout for the index page (overrides theory sidebar layout) */
$css .= <<<'CSS'

.wrap{grid-template-columns:minmax(0,1fr)}
.index-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(330px,1fr));gap:18px;align-items:stretch}
.lab-card{display:flex;flex-direction:column;gap:10px;padding:22px;color:inherit;text-decoration:none}
.lab-card h2{margin:0;font-size:19px;line-height:1.3;color:var(--text)}
.lab-card p{margin:0;font-size:14px;color:var(--muted);flex-grow:1}
.lab-card .lab-badge{display:inline-block;font-size:12px;font-weight:700;letter-spacing:.08em;color:var(--accent);text-transform:uppercase}
.lab-card .card-foot{display:flex;align-items:center;justify-content:space-between;gap:10px;margin-top:6px}
.lab-card .more{font-weight:600;color:var(--accent);white-space:nowrap}
.lab-card .more:hover{text-decoration:underline}
.lab-card .small{color:var(--muted)}
.lab-card:hover{border-color:var(--accent);box-shadow:0 8px 24px -12px rgba(47,111,235,.35)}
.lab-card .chip{background:var(--accent-soft);border-color:#d7e3fb;color:#33517e}
.chips{margin-top:4px}
.hero-links{margin-top:16px}
.hero-links a{display:inline-block;background:rgba(255,255,255,.14);border:1px solid rgba(255,255,255,.35);
  border-radius:999px;padding:8px 18px;color:#fff;text-decoration:none;font-weight:600;font-size:14px}
.hero-links a:hover{background:rgba(255,255,255,.24)}
CSS;

function chipsHtml(array $meta): string
{
    $out = '<div class="chips">';
    foreach ($meta['chips'] as $chip) {
        $out .= '<span class="chip">'.htmlspecialchars($chip, ENT_QUOTES).'</span>';
    }

    return $out.'</div>';
}

function buildIndex(string $css, array $labMeta, Closure $link, string $guideLink): string
{
    $cards = '';
    foreach ($labMeta as $n => $meta) {
        $href = $link($n);
        $cards .= '<a class="card lab-card" href="'.e($href).'">'."\n";
        $cards .= '  <span class="lab-badge">Лабораторна робота №'.$n.'</span>'."\n";
        $cards .= '  <h2>'.e($meta['heroTitle'])."</h2>\n";
        $cards .= '  <p>'.e($meta['heroLead'])."</p>\n";
        $cards .= '  '.chipsHtml($meta)."\n";
        $cards .= '  <span class="card-foot"><span class="more">Читати теорію →</span><span class="small">'.e($href).'</span></span>'."\n";
        $cards .= "</a>\n";
    }

    return <<<HTML
<!DOCTYPE html>
<html lang="uk">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Теорія до лабораторних робіт — збірник</title>
<style>
{$css}
</style>
</head>
<body>

<header class="hero">
  <div class="hero-in">
    <p class="eyebrow">Курс «Бази даних та веб-технології» · Лабораторні 1–9</p>
    <h1>Теорія до лабораторних робіт — збірник</h1>
    <p>Гавриленко Олексій (Al-Hav-ic). Теоретичні матеріали до кожної лабораторної роботи: від CI/CD та Git до проєктування, PHP/Laravel і повного циклу розробки системи «Супермаркет».</p>
    <div class="chips">
      <span class="chip">CI/CD</span><span class="chip">PHP</span><span class="chip">Laravel</span><span class="chip">REST API</span><span class="chip">Git</span>
    </div>
    <div class="hero-links"><a href="{$guideLink}">🛠 Гайд по роботі з проєктом (запуск, паролі, API) →</a></div>
  </div>
</header>

<div class="wrap">
  <main>
    <section class="card" id="labs">
      <h2><span class="num">09</span>Лабораторні роботи</h2>
      <div class="index-grid">
{$cards}      </div>
    </section>
  </main>
</div>

<footer>
  <p>Збірник теорії · <a href="{$guideLink}">Гайд по роботі з проєктом</a> · HTML-версії синхронізовано з <code>docs/theory/</code> у GitHub: <a href="https://github.com/Al-Hav-ic/ci-cd-lab/tree/main/docs/theory">Al-Hav-ic/ci-cd-lab</a></p>
</footer>
<a class="top" href="#" title="Вгору" aria-label="Вгору">↑</a>
</body>
</html>

HTML;
}

function e(string $s): string
{
    return htmlspecialchars($s, ENT_QUOTES);
}

/* workspace root: links go into labN/ subfolders */
file_put_contents($root.'/theory-index.html', buildIndex($css, $labMeta, fn (int $n): string => "lab{$n}/theory-lab{$n}.html", 'project-guide.html'));
echo "Built {$root}/theory-index.html\n";

/* repository: links sit next to the theory files */
$dest = $repo.'/docs/theory/index.html';
$dir = dirname($dest);
if (! is_dir($dir)) {
    mkdir($dir, 0777, true);
}
file_put_contents($dest, buildIndex($css, $labMeta, fn (int $n): string => "theory-lab{$n}.html", '../guide.html'));
echo "Built {$dest}\n";
