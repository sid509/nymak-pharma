/**
 * Real-browser regression coverage for the conversion dataLayer taxonomy.
 *
 *   BASE_URL=https://beta.nymakpharma.com node tests/Browser/analytics-conversions.mjs
 *
 * Uses the public site exactly as a visitor would, while replacing the local
 * nymakTrack handoff with a capture function so beta does not need a GTM
 * container or pollute production analytics.
 */
import { browserPageOptions, launchBrowser } from './support.mjs';

const BASE = process.env.BASE_URL ?? 'http://localhost:8000';
const results = [];
const step = async (name, fn) => {
    try { await fn(); results.push(['PASS', name]); console.log('PASS', name); }
    catch (e) { results.push(['FAIL', name, e.message]); console.log('FAIL', name, '\n   ', e.message.split('\n')[0]); }
};
const expect = (cond, msg) => { if (!cond) throw new Error(msg); };
const until = async (fn, msg) => {
    const deadline = Date.now() + 7000;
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

const arm = async () => {
    await page.evaluate(() => {
        window.__nymakEvents = [];
        const previous = window.nymakTrack;
        window.nymakTrack = (event, params = {}) => {
            window.__nymakEvents.push({ event, params });
            if (previous) previous(event, params);
        };
        document.addEventListener('click', (event) => {
            const anchor = event.target.closest?.('a');
            const href = anchor?.getAttribute('href') || '';
            if (href.startsWith('tel:') || href.startsWith('mailto:') || href.includes('wa.me') || /\.pdf([?#]|$)/i.test(href)) {
                event.preventDefault();
            }
        }, { capture: true });
    });
};
const events = () => page.evaluate(() => window.__nymakEvents || []);
const expectEvent = async (event, predicate, detail) => {
    const matches = (await events()).filter((x) => x.event === event);
    expect(matches.some(predicate), `missing ${event} ${detail}: ${JSON.stringify(await events())}`);
};

await step('home certificate preview emits view_certification', async () => {
    await page.goto(`${BASE}/`);
    await page.getByRole('button', { name: /view certificate/i }).first().waitFor({ timeout: 15000 });
    await arm();
    const trigger = page.getByRole('button', { name: /view certificate/i }).first();
    let previewOpened = false;
    for (let attempt = 0; attempt < 3 && !previewOpened; attempt += 1) {
        await trigger.click();
        try {
            await page.getByRole('dialog').waitFor({ timeout: 1500 });
            previewOpened = true;
        } catch {
            // A very fast first click can precede React hydration; a real visitor simply clicks again.
        }
    }
    expect(previewOpened, 'certificate preview did not open');
    await expectEvent('view_certification', (x) =>
        x.params?.location === 'home_hero' && /who[-\s]?gmp/i.test(x.params?.certification_name || ''), 'for home hero WHO-GMP');
    await page.keyboard.press('Escape');
});

await step('quality certificate scan opens a view link and emits view_certification', async () => {
    await page.goto(`${BASE}/quality-certifications`);
    const scan = page.locator('main figure a[aria-label^="View"]').first();
    await scan.waitFor();
    await arm();
    await scan.click();
    await expectEvent('view_certification', (x) =>
        x.params?.location === 'quality_certificates' && Boolean(x.params?.certification_name), 'for quality certificate scan');
});

await step('header phone and email links emit click_phone and click_email', async () => {
    await page.goto(`${BASE}/`);
    await arm();
    await page.locator('header a[href^="tel:"]').first().click();
    await page.locator('header a[href^="mailto:"]').first().click();
    await expectEvent('click_phone', (x) => x.params?.location === 'header', 'from header');
    await expectEvent('click_email', (x) => x.params?.location === 'header', 'from header');
});

await step('footer contact and brochure links emit conversion events', async () => {
    await page.goto(`${BASE}/`);
    await arm();
    await page.locator('footer a[href^="tel:"]').first().click();
    await page.locator('footer a[href^="mailto:"]').first().click();
    await page.locator('footer a[href$=".pdf"]').first().click();
    await expectEvent('click_phone', (x) => x.params?.location === 'footer', 'from footer');
    await expectEvent('click_email', (x) => x.params?.location === 'footer', 'from footer');
    await expectEvent('download_brochure', (x) => x.params?.location === 'footer' && /\.pdf$/i.test(x.params?.file_path || ''), 'from footer');
});

await step('floating WhatsApp and brochure actions emit conversion events', async () => {
    await page.goto(`${BASE}/`);
    await arm();
    await page.locator('a.fixed[href*="wa.me"]').first().click();
    await page.locator('.fab-brochure').first().click();
    await expectEvent('click_whatsapp', (x) => x.params?.location === 'floating', 'from floating action');
    await expectEvent('download_brochure', (x) => x.params?.location === 'floating', 'from floating action');
});

await step('contact-page contact and brochure links emit conversion events', async () => {
    await page.goto(`${BASE}/contact`);
    await arm();
    await page.locator('main aside a[href^="tel:"]').first().click();
    await page.locator('main aside a[href^="mailto:"]').first().click();
    await page.locator('main aside a[href*="wa.me"]').first().click();
    await page.locator('main aside a[href$=".pdf"]').first().click();
    await expectEvent('click_phone', (x) => x.params?.location === 'contact_page', 'from contact page');
    await expectEvent('click_email', (x) => x.params?.location === 'contact_page', 'from contact page');
    await expectEvent('click_whatsapp', (x) => x.params?.location === 'contact_page', 'from contact page');
    await expectEvent('download_brochure', (x) => x.params?.location === 'contact_page', 'from contact page');
});

await step('successful enquiry emits exactly one generate_lead on thank-you', async () => {
    await page.goto(`${BASE}/contact`);
    await page.locator('#f-name').fill('Analytics UAT');
    await page.locator('#f-company').fill('Conversion Test Ltd');
    await page.locator('#f-email').fill('analytics-uat@example.com');
    await page.locator('#f-phone').fill('+44 7000 000000');
    await page.locator('#f-country').fill('United Kingdom');
    await page.locator('#f-subject').fill('Analytics conversion UAT');
    await page.locator('#f-message').fill('This is an analytics conversion regression test submitted on the beta environment.');
    const privacy = page.locator('form input[type="checkbox"]').first();
    if (await privacy.count()) await privacy.check();
    await page.waitForTimeout(3200);
    await arm();
    await page.locator('form button[type="submit"]').first().click();
    await until(async () => page.url().includes('/thank-you'), 'did not reach the thank-you page');
    const leads = (await events()).filter((x) => x.event === 'generate_lead');
    expect(leads.length === 1, `expected exactly one generate_lead, got ${JSON.stringify(leads)}`);
    expect(leads[0].params?.method === 'form' && leads[0].params?.page_path === '/thank-you',
        `unexpected generate_lead params ${JSON.stringify(leads[0])}`);
});

await step('no uncaught browser errors', async () => {
    expect(errors.length === 0, `browser errors: ${errors.join(' | ')}`);
});

await browser.close();
const failed = results.filter((r) => r[0] === 'FAIL');
console.log(`\n${results.length - failed.length}/${results.length} analytics conversion browser checks passed`);
if (failed.length) process.exit(1);
