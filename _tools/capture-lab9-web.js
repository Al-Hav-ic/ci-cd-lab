/**
 * Capture lab 9 web screenshots on Windows Chrome (headless).
 *
 * Usage: node capture-lab9-web.js
 */
const path = require('path');
const fs = require('fs');
const puppeteer = require('puppeteer-core');

const CHROME = 'C:/Program Files/Google/Chrome/Application/chrome.exe';
const BASE = 'http://127.0.0.1:8000';
const OUT = 'D:/PhPLabs/lab9/screenshots';

const sleep = (ms) => new Promise((r) => setTimeout(r, ms));

async function shot(page, name) {
  const file = path.join(OUT, name);
  await page.screenshot({ path: file, type: 'png' });
  console.log('shot', file);
}

async function login(page, email, password) {
  await page.goto(BASE + '/login', { waitUntil: 'networkidle2' });
  await page.type('input[name="email"]', email);
  await page.type('input[name="password"]', password);
  await Promise.all([
    page.waitForNavigation({ waitUntil: 'networkidle2' }),
    page.click('button[type="submit"]'),
  ]);
  await sleep(300);
}

(async () => {
  fs.mkdirSync(OUT, { recursive: true });
  const browser = await puppeteer.launch({
    executablePath: CHROME,
    headless: 'new',
    args: [
      '--no-sandbox',
      '--disable-dev-shm-usage',
      '--hide-scrollbars',
      '--force-device-scale-factor=1',
      '--lang=uk-UA',
      '--user-data-dir=C:/Users/Alex/AppData/Local/Temp/opencode/chrome-lab9-profile',
    ],
  });

  const viewport = { width: 1000, height: 700, deviceScaleFactor: 1 };

  // ---- guest ----
  {
    const ctx = await browser.createBrowserContext();
    const page = await ctx.newPage();
    await page.setViewport(viewport);
    await page.goto(BASE + '/', { waitUntil: 'networkidle2' });
    await sleep(500);
    await shot(page, '09-web-home.png');

    await page.goto(BASE + '/shop', { waitUntil: 'networkidle2' });
    await sleep(400);
    await page.setViewport({ width: 1200, height: 760, deviceScaleFactor: 1 });
    await page.goto(BASE + '/shop', { waitUntil: 'networkidle2' });
    await sleep(500);
    await shot(page, '09-web-catalog.png');
    await page.setViewport(viewport);

    await page.goto(BASE + '/login', { waitUntil: 'networkidle2' });
    await sleep(300);
    await shot(page, '09-web-login.png');

    await page.goto(BASE + '/api/documentation', { waitUntil: 'networkidle2' });
    await sleep(1800);
    await shot(page, '09-web-swagger.png');
    await ctx.close();
  }

  // ---- owner ----
  {
    const ctx = await browser.createBrowserContext();
    const page = await ctx.newPage();
    await page.setViewport(viewport);
    await login(page, 'owner@lab.test', 'password123');

    await page.setViewport({ width: 1000, height: 950, deviceScaleFactor: 1 });
    await page.goto(BASE + '/shop/create', { waitUntil: 'networkidle2' });
    await sleep(300);
    const sku = 'LAB9-' + Date.now().toString().slice(-7);
    await page.type('input[name="name"]', 'Ноутбук Pro 16 (ЛР9)');
    await page.type('input[name="sku"]', sku);
    await page.type('input[name="price"]', '45999.99');
    await page.type('input[name="stock_qty"]', '10');
    await page.select('select[name="category_id"]', await page.$eval('select[name="category_id"] option:nth-child(2)', (e) => e.value));
    await page.type('textarea[name="description"]', 'Створено у формі Blade через ProductService та FormRequest (лабораторна №9).');
    await sleep(200);
    await shot(page, '09-web-create-form.png');
    await page.setViewport({ width: 1000, height: 700, deviceScaleFactor: 1 });

    await Promise.all([
      page.waitForNavigation({ waitUntil: 'networkidle2' }),
      page.click('form[action*="/shop"] button[type="submit"]'),
    ]);
    await sleep(400);
    await shot(page, '09-web-created-flash.png');

    // Catalog under the owner, now including the product created through the form.
    await page.setViewport({ width: 1200, height: 760, deviceScaleFactor: 1 });
    await page.goto(BASE + '/shop', { waitUntil: 'networkidle2' });
    await sleep(400);
    await shot(page, '09-web-catalog-owner.png');
    await page.setViewport({ width: 1000, height: 700, deviceScaleFactor: 1 });

    // Validation: force submission of an empty form (drop HTML5 required).
    await page.goto(BASE + '/shop/create', { waitUntil: 'networkidle2' });
    await page.evaluate(() => {
      document.querySelectorAll('form [required]').forEach((el) => el.removeAttribute('required'));
      const form = document.querySelector('form[action*="/shop"]');
      if (form) {
        form.querySelectorAll('input:not([type="hidden"]):not([type="checkbox"]), textarea').forEach((el) => {
          el.value = '';
        });
      }
    });
    await Promise.all([
      page.waitForNavigation({ waitUntil: 'networkidle2' }),
      page.click('form[action*="/shop"] button[type="submit"]'),
    ]);
    await sleep(400);
    await shot(page, '09-web-validation.png');

    // Sentry diagnostic route: intentional 500 after logging in.
    await page.goto(BASE + '/debug/sentry-test', { waitUntil: 'domcontentloaded' });
    await sleep(800);
    await shot(page, '09-web-sentry-error.png');
    await ctx.close();
  }

  // ---- neighbour: 403 on someone else's product ----
  {
    const ctx = await browser.createBrowserContext();
    const page = await ctx.newPage();
    await page.setViewport(viewport);
    await login(page, 'neighbour@lab.test', 'password123');
    await page.goto(BASE + '/shop/1/edit', { waitUntil: 'networkidle2' });
    await sleep(400);
    await shot(page, '09-web-403.png');
    await ctx.close();
  }

  // ---- GitHub (public pages) ----
  {
    const ctx = await browser.createBrowserContext();
    const page = await ctx.newPage();
    await page.setViewport({ width: 1100, height: 760, deviceScaleFactor: 1 });

    await page.goto('https://github.com/Al-Hav-ic/ci-cd-lab/pull/27', { waitUntil: 'networkidle2' });
    await sleep(1200);
    await shot(page, '09-github-pr.png');

    await page.goto('https://github.com/Al-Hav-ic/ci-cd-lab/actions/runs/47208082026', { waitUntil: 'networkidle2' });
    await sleep(1200);
    await shot(page, '09-github-actions.png');

    await page.goto('https://github.com/Al-Hav-ic/ci-cd-lab/pull/27/files', { waitUntil: 'networkidle2' });
    await sleep(1200);
    await shot(page, '09-github-pr-files.png');

    await page.goto('https://github.com/Al-Hav-ic/ci-cd-lab/commits/main', { waitUntil: 'networkidle2' });
    await sleep(1200);
    await shot(page, '09-github-commits.png');
    await ctx.close();
  }

  await browser.close();
  console.log('done');
})().catch((e) => {
  console.error(e);
  process.exit(1);
});

