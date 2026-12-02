import { chromium } from 'playwright-core';
import path from 'node:path';

const BASE = 'http://127.0.0.1:8001';
const OUT = path.resolve('storage/app/verify');
const CHROME = 'C:/Program Files/Google/Chrome/Application/chrome.exe';
const results = { consoleErrors: [], checks: {} };

const browser = await chromium.launch({ executablePath: CHROME, headless: true });
const context = await browser.newContext({ viewport: { width: 1280, height: 900 } });
const page = await context.newPage();

page.on('console', (msg) => {
    if (msg.type() === 'error') results.consoleErrors.push(msg.text());
});
page.on('pageerror', (err) => results.consoleErrors.push(String(err)));

async function shot(name) {
    await page.screenshot({ path: path.join(OUT, `${name}.png`), fullPage: true });
}

async function login() {
    await page.goto(`${BASE}/login`, { waitUntil: 'networkidle' });
    const token = await page.locator('meta[name="csrf-token"]').getAttribute('content');
    const res = await context.request.post(`${BASE}/dev/login-as/SUPER_ADMIN`, { form: { _token: token } });
    if (!res.ok()) throw new Error(`dev login failed: ${res.status()}`);
    await page.goto(`${BASE}/dashboard`, { waitUntil: 'networkidle' });
}

await login();
results.checks.loggedIn = await page.locator('main#main-content').count() === 1;

// ---------- 1. Modal focus trap + restore (1280) ----------
await page.goto(`${BASE}/members`, { waitUntil: 'networkidle' });
await shot('members-1280');
await page.getByRole('button', { name: 'Tambah Anggota' }).click();
const dialog = page.locator('[role="dialog"]');
await dialog.waitFor({ state: 'visible' });

const initialFocus = await page.evaluate(() => document.activeElement?.id || document.activeElement?.tagName);
results.checks.modalInitialFocus = initialFocus;

const inside = async () => page.evaluate(() => {
    const el = document.activeElement;
    return !!el && !!el.closest('[role="dialog"]');
});
let trapped = true;
for (let i = 0; i < 14; i++) {
    await page.keyboard.press('Tab');
    if (!(await inside())) { trapped = false; break; }
}
results.checks.modalFocusTrap = trapped;
await shot('modal-1280');

await page.getByRole('button', { name: 'Tutup', exact: true }).click();
await dialog.waitFor({ state: 'hidden' });
results.checks.modalFocusRestored = await page.evaluate(() => (document.activeElement?.textContent || '').includes('Tambah Anggota'));

// ---------- 2. Teller confirmation sheet + toast ----------
await page.goto(`${BASE}/teller`, { waitUntil: 'networkidle' });
await shot('teller-1280');
await page.fill('#teller-account-search', '1010100001');
await page.getByRole('button', { name: 'Pilih' }).first().waitFor({ state: 'visible', timeout: 10000 });
await page.getByRole('button', { name: 'Pilih' }).first().click();
await page.waitForTimeout(800);
await page.fill('#teller-amount', '150000');
await page.fill('#teller-description', 'Setoran demo verifikasi');
await page.getByRole('button', { name: 'Tinjau transaksi' }).click();
await dialog.waitFor({ state: 'visible' });
results.checks.confirmInitialFocus = await page.evaluate(() => document.activeElement?.textContent?.trim().slice(0, 40));
await shot('teller-confirm-1280');

await page.getByRole('button', { name: /Konfirmasi & proses/ }).click();
await page.getByText('Transaksi berhasil disimpan.').waitFor({ state: 'visible', timeout: 15000 });
results.checks.toastVisible = true;
await shot('toast-1280');

await page.getByRole('link', { name: 'Cetak bukti' }).click();
await page.waitForURL(/\/teller\/slip\//);
const slipUrl = page.url();
await page.waitForLoadState('networkidle');
await shot('slip-1280');
await page.emulateMedia({ media: 'print' });
await shot('slip-print-1280');
await page.pdf({ path: path.join(OUT, 'slip-print.pdf'), format: 'A4', printBackground: true });
await page.emulateMedia({ media: 'screen' });

// ---------- 3. Financing wizard (1280) ----------
await page.goto(`${BASE}/financing/apply`, { waitUntil: 'networkidle' });
await shot('wizard-1-1280');
await page.selectOption('#financing-member', { index: 1 });
await page.selectOption('#financing-product', { index: 1 });
await page.fill('#financing-account', 'PB-DEMO-0001');
await page.getByRole('button', { name: 'Lanjut' }).click();
await page.locator('#financing-principal').waitFor({ state: 'visible' });
await page.fill('#financing-principal', '10000000');
await page.fill('#financing-margin', '2000000');
await page.fill('#financing-tenor', '12');
await page.waitForTimeout(600);
await shot('wizard-2-1280');
await page.getByRole('button', { name: 'Lanjut' }).click();
await page.getByText('3. Ringkasan akad').waitFor({ state: 'visible' });
await shot('wizard-3-1280');

// ---------- 4. Responsive sweep ----------
async function overflow() {
    return page.evaluate(() => document.documentElement.scrollWidth - window.innerWidth);
}

for (const [w, h] of [[768, 1024], [360, 800]]) {
    await page.setViewportSize({ width: w, height: h });

    await page.goto(`${BASE}/dashboard`, { waitUntil: 'networkidle' });
    results.checks[`dashboardOverflow${w}`] = await overflow();
    await shot(`dashboard-${w}`);

    await page.goto(`${BASE}/financing/apply`, { waitUntil: 'networkidle' });
    results.checks[`wizardOverflow${w}`] = await overflow();
    await shot(`wizard-1-${w}`);

    await page.goto(`${BASE}/teller`, { waitUntil: 'networkidle' });
    results.checks[`tellerOverflow${w}`] = await overflow();
    await shot(`teller-${w}`);

    await page.goto(slipUrl, { waitUntil: 'networkidle' });
    results.checks[`slipOverflow${w}`] = await overflow();
    await shot(`slip-${w}`);
}

await browser.close();
console.log(JSON.stringify(results, null, 2));
