import assert from 'node:assert/strict';
import { chromium } from 'playwright';

const origin = process.env.E2E_FRONTEND_ORIGIN || 'http://localhost:4173';
const executablePath = process.env.E2E_CHROMIUM_EXECUTABLE;
const browser = await chromium.launch({
    ...(executablePath ? { executablePath } : { channel: 'chrome' }),
    headless: true,
    args: ['--no-sandbox', '--disable-dev-shm-usage'],
});

try {
    for (const viewport of [{ width: 1440, height: 900 }, { width: 390, height: 844 }]) {
        const context = await browser.newContext({ viewport });
        try {
            const page = await context.newPage();
            const errors = [];
            page.on('pageerror', error => errors.push(error.message));
            const session = page.waitForResponse(response => new URL(response.url()).pathname === '/api/me');
            await page.goto(origin);
            assert.equal((await session).status(), 401);
            assert.equal(await page.title(), 'Account access | Sinichi');
            const form = page.locator('body[data-session="guest"] #content [data-form="auth"]');
            await form.waitFor({ state: 'visible' });
            assert.equal(await page.locator('#error').isVisible(), false);
            assert.equal(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1), true);
            assert.deepEqual(errors, []);
            console.log(`PHP guest sign-in mounted at ${viewport.width}px`);
        } finally {
            await context.close();
        }
    }
} finally {
    await browser.close();
}
