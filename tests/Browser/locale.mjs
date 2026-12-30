/**
 * Real-browser UAT for the multilingual public site (en / fr / es).
 *
 *   NYMAK_ADMIN_PASSWORD=… node tests/Browser/locale.mjs
 *
 * NOTE: contact is throttled 5/min and admin login 6/min - back-to-back
 * runs trip the limiter and fail with "no success flash" / login timeouts.
 * Run `php artisan cache:clear` between rapid re-runs.
 *
 * Requires the app on BASE_URL (default http://localhost:8000). Drives real
 * Chrome like a visitor + operator:
 * 1. Locale chrome - /fr and /es pages render translated UI, html lang,
 *    hreflang alternates and locale-prefixed nav links.
 * 2. Language switcher preserves the current path across locales.
 * 3. Contact form posts from /fr/contact and lands back on /fr/contact with
 *    the localized success message.
 * 4. Admin saves a French product name → it renders on the live French
 *    catalogue, English stays canonical - then the translation is cleared
 *    again so the run is non-destructive.
 */
import { browserPageOptions, launchBrowser } from './support.mjs';

const BASE = process.env.BASE_URL ?? 'http://localhost:8000';
const EMAIL = process.env.NYMAK_ADMIN_EMAIL ?? 'admin@nymakpharma.com';
const PASSWORD = process.env.NYMAK_ADMIN_PASSWORD;
if (!PASSWORD) throw new Error('Set NYMAK_ADMIN_PASSWORD');

const stamp = Date.now().toString(36);
const marker = `UATFR-${stamp}`;
const results = [];
const step = async (name, fn) => {
    try { await fn(); results.push(['PASS', name]); console.log('PASS', name); }
    catch (e) { results.push(['FAIL', name, e.message]); console.log('FAIL', name, '\n   ', e.message.split('\n')[0]); }
};
const expect = (cond, msg) => { if (!cond) throw new Error(msg); };
const expect_text = async (page, text) => {
    await page.getByText(text, { exact: false }).first().waitFor({ timeout: 5000 });
};
const until = async (fn, msg) => {
    const deadline = Date.now() + 5000;
    while (Date.now() < deadline) {
        if (await fn()) return;
        await new Promise((r) => setTimeout(r, 120));
    }
    throw new Error(msg);
};

const browser = await launchBrowser();
const page = await browser.newPage(browserPageOptions({ viewport: { width: 1360, height: 900 } }));
const errors = [];
page.on('pageerror', (e) => errors.push(e.message));

// ── Locale chrome ───────────────────────────────────────────────────
await step('English page serves English chrome, unprefixed', async () => {
    await page.goto(`${BASE}/products`);
    expect(await page.locator('html').getAttribute('lang') === 'en', 'html lang not en');
    await page.locator('header').getByRole('link', { name: 'Products', exact: true }).first().waitFor();
});

await step('French page serves French chrome under /fr', async () => {
    await page.goto(`${BASE}/fr/products`);
    expect(await page.locator('html').getAttribute('lang') === 'fr', 'html lang not fr');
    await page.locator('header').getByRole('link', { name: 'Produits', exact: true }).first().waitFor();
});

await step('Spanish page serves Spanish chrome under /es', async () => {
    await page.goto(`${BASE}/es/products`);
    expect(await page.locator('html').getAttribute('lang') === 'es', 'html lang not es');
    await page.locator('header').getByRole('link', { name: 'Productos', exact: true }).first().waitFor();
});

await step('hreflang alternates exist for all locales + x-default', async () => {
    const links = await page.locator('link[rel="alternate"][hreflang]').evaluateAll(
        (els) => els.map((el) => [el.getAttribute('hreflang'), el.getAttribute('href')]));
    const langs = Object.fromEntries(links);
    for (const l of ['en', 'fr', 'es', 'x-default']) expect(langs[l], `missing hreflang ${l}`);
    for (const l of ['en', 'fr', 'es', 'x-default']) expect(/^https?:\/\//.test(langs[l]), `hreflang ${l} is not absolute`);
    expect(langs['en'].endsWith('/products'), 'en alternate wrong');
    expect(langs['fr'].includes('/fr/products'), 'fr alternate wrong');
    expect(langs['es'].includes('/es/products'), 'es alternate wrong');
});

await step('static-page titles and descriptions are localized', async () => {
    await page.goto(`${BASE}/fr/blog`);
    expect((await page.title()).includes('export pharmaceutique'), `French blog title wrong: ${await page.title()}`);
    const frDesc = await page.locator('meta[name="description"]').getAttribute('content');
    expect(frDesc.includes('Analyses sur l’export pharmaceutique'), 'French blog description wrong');

    await page.goto(`${BASE}/es/contact`);
    expect((await page.title()).includes('Compañía farmacéutica'), `Spanish contact title wrong: ${await page.title()}`);
    const esDesc = await page.locator('meta[name="description"]').getAttribute('content');
    expect(esDesc.includes('Contacte con una compañía farmacéutica'), 'Spanish contact description wrong');
});

await step('nav links stay inside the current locale', async () => {
    await page.goto(`${BASE}/fr/products`);
    await page.locator('header a[href^="/fr"]').first().waitFor();
    const hrefs = await page.locator('header a[href]').evaluateAll((els) => els.map((el) => el.getAttribute('href')));
    const internal = hrefs.filter((h) => h && h.startsWith('/') && !h.startsWith('//'));
    expect(internal.length > 3, 'not enough internal links to verify');
    const bad = internal.filter((h) => !h.startsWith('/fr') || h.startsWith('/fr/fr'));
    expect(bad.length === 0, `links escaped or duplicated /fr: ${bad.join(', ')}`);
});

// ── Language switcher ───────────────────────────────────────────────
await step('language switcher preserves the current path', async () => {
    await page.goto(`${BASE}/fr/about`);
    // The switcher is a dropdown - open it, then pick the locale link.
    // aria-label is translated, so the hook is the data attribute.
    await page.locator('header [data-locale-switcher]').first().click();
    await page.getByRole('link', { name: 'Español' }).first().click();
    await page.waitForURL(/\/es\/about/);
    expect(await page.locator('html').getAttribute('lang') === 'es', 'did not land on es');
    await page.locator('header [data-locale-switcher]').first().click();
    await page.getByRole('link', { name: 'English' }).first().click();
    await page.waitForURL(/\/about$/);
    expect(await page.locator('html').getAttribute('lang') === 'en', 'did not land back on en');
});

// ── Contact form under a locale ─────────────────────────────────────
await step('contact form posts to the French thank-you page', async () => {
    await page.goto(`${BASE}/fr/contact`);
    await page.locator('#f-name').fill('Jean UAT');
    await page.locator('#f-company').fill('Distrib Test');
    await page.locator('#f-email').fill('uat-fr@example.com');
    await page.locator('#f-phone').fill('+33 600 000 000');
    await page.locator('#f-country').fill('France');
    await page.locator('#f-subject').fill('Demande UAT');
    await page.locator('#f-message').fill('Bonjour, ceci est un test UAT depuis la page française.');
    const cb = page.locator('form input[type="checkbox"]').first();
    if (await cb.count()) await cb.check();
    // The app intentionally discards submissions completed in under three
    // seconds as bot-like; behave like a human filling the form.
    await page.waitForTimeout(3200);
    await page.evaluate(() => {
        window.__nymakEvents = [];
        window.nymakTrack = (event, params) => window.__nymakEvents.push({ event, params });
    });
    await page.getByRole('button', { name: /envoyer|send|soumettre/i }).first().click();
    await until(async () => page.url().includes('/fr/thank-you') &&
        (await page.locator('body').innerText()).includes('Merci'), 'did not reach the French thank-you page');
    const events = await page.evaluate(() => window.__nymakEvents || []);
    expect(events.filter((x) => x.event === 'generate_lead').length === 1,
        `expected exactly one generate_lead event, got ${JSON.stringify(events)}`);
});

// ── Admin edits a translation → live render ─────────────────────────
let productEditUrl = null;
let productPath = null;
let originalFrenchName = '';
await step('admin saves a French product name (restored after)', async () => {
    await page.goto(`${BASE}/admin/login`);
    await page.getByLabel(/email/i).fill(EMAIL);
    await page.getByLabel(/password/i).fill(PASSWORD);
    await page.getByRole('button', { name: /sign in|log in/i }).click();
    await page.waitForURL(/\/admin\/dashboard/);

    // The approved catalogue is table-only, so verify the translation where
    // visitors actually see product names: the localized full catalogue.
    let live = null, editHref = null;
    const res = await page.context().request.get(`${BASE}/admin/products?page=1`);
    const html = await res.text();
    const m = html.match(/data-page="app"[^>]*>([\s\S]*?)<\/script>/);
    const d = JSON.parse(m[1]);
    const p = (d.props.products?.data ?? []).find((x) => x.category?.slug && x.slug);
    if (p) {
        live = `/product/${p.category.slug}/products`;
        editHref = `/admin/products/${p.slug}/edit`;
    }
    expect(live, 'no editable catalogue product found');
    productPath = `/fr${live}`;

    await page.goto(`${BASE}${editHref}`);
    await page.waitForURL(/\/admin\/products\/[^/]+\/edit/);
    productEditUrl = page.url();

    const fr = page.locator('[id="f-i18n.fr.name"]').first();
    await fr.waitFor({ timeout: 5000 });
    originalFrenchName = await fr.inputValue();
    await fr.fill(marker);
    await page.getByRole('button', { name: /save|update/i }).first().click();
    await until(async () => (await page.locator('body').innerText()).match(/saved|success|updated/i), 'no save confirmation');

    await page.goto(`${BASE}${productPath}`);
    await until(async () => (await page.locator('body').innerText()).includes(marker), 'French name not rendered');
});

await step('English page still shows the canonical name', async () => {
    if (!productPath) throw new Error('no product path from previous step');
    const enPath = productPath.replace(/^\/fr/, '');
    await page.goto(`${BASE}${enPath}`);
    const body = await page.locator('body').innerText();
    expect(!body.includes(marker), 'English page leaked the French name');
});

await step('restored: the original French name is put back', async () => {
    if (!productEditUrl) throw new Error('no edit url');
    await page.goto(productEditUrl);
    const fr = page.locator('[id="f-i18n.fr.name"]').first();
    await fr.fill(originalFrenchName);
    await page.getByRole('button', { name: /save|update/i }).first().click();
    await until(async () => (await page.locator('body').innerText()).match(/saved|success|updated/i), 'no save confirmation');
    await page.goto(`${BASE}${productPath}`);
    const body = await page.locator('body').innerText();
    expect(!body.includes(marker), 'French name still rendered after restore');
});

await step('sitemap carries the three locale variants', async () => {
    const res = await page.request.get(`${BASE}/sitemap.xml`);
    const xml = await res.text();
    expect(xml.includes('/fr/about'), 'sitemap missing /fr urls');
    expect(xml.includes('/es/about'), 'sitemap missing /es urls');
    expect(xml.includes('hreflang="x-default"'), 'sitemap missing x-default');
});

const badErrors = errors.filter((e) => !/tawk|embed\.tawk/i.test(e));
if (badErrors.length) console.log('PAGE ERRORS:', badErrors);

const failed = results.filter(([s]) => s === 'FAIL');
console.log(`\n${results.length - failed.length}/${results.length} passed`);
await browser.close();
process.exit(failed.length || badErrors.length ? 1 : 0);
