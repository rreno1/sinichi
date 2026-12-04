import assert from 'node:assert/strict';
import { totp } from './totp.mjs';
import { chromium } from 'playwright';

const origin = process.env.E2E_FRONTEND_ORIGIN || 'http://localhost:4173';
const password = process.env.DEMO_PASSWORD;
const apiOrigin = process.env.E2E_API_ORIGIN || origin;
const executablePath = process.env.E2E_CHROMIUM_EXECUTABLE;
assert.ok(password && password.length >= 12, 'Synthetic DEMO_PASSWORD required');


const browser = await chromium.launch({
    ...(executablePath ? { executablePath } : { channel: 'chrome' }),
    headless: true,
    args: ['--no-sandbox'],
});
try {
    for (const [role, heading, viewport] of [
        ['csr', 'PhilHealth and billing queue', { width: 390, height: 844 }],
        ['admin', 'Staff management', { width: 1440, height: 900 }],
    ]) {
        const context = await browser.newContext({ viewport });
        try {
            const page = await context.newPage();
            page.setDefaultTimeout(20000);
            await page.goto(origin);
            await page.locator('#content input[name=email]').fill(role + '@sinichi.test');
            await page.locator('#content input[name=password]').fill(password);
            await page.locator('#content [data-submit]').click();
            await page.getByRole('button', { name: 'Generate setup key' }).waitFor();
            await page.locator('#content input[name=password]').fill(password);
            await page.getByRole('button', { name: 'Generate setup key' }).click();
            const secret = await page.locator('#content .font-mono').textContent();
            await page.locator('#content input[name=code]').fill(totp(secret));
            await page.getByRole('button', { name: 'Confirm authenticator' }).click();
            await page.locator('#workspace[aria-busy="false"]', {
                has: page.getByRole('heading', { name: heading, exact: true }),
            }).waitFor();
            assert.equal(new URL(page.url()).pathname, '/' + role + '/dashboard.php');
            assert.equal(await page.locator('#error').isVisible(), false);
            assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1));
            console.log('Authenticated PHP workspace mounted:', role);
            if (role === 'admin') {
                const unlock = page.locator('[data-confirm-review]');
                await unlock.locator('[name=password]').fill(password);
                await unlock.getByRole('button').click();
                const row = page.locator('[data-review-list] li').filter({ hasText: 'Synthetic Evidence Patient' });
                const images = [];
                page.on('response', response => {
                    const url = new URL(response.url());
                    if (/\/api\/admin\/identity\/\d+\/image\/(card|selfie)$/.test(url.pathname)) {
                        images.push({ origin: url.origin, status: response.status(), cache: response.headers()['cache-control'] });
                    }
                });
                await row.getByRole('button', { name: 'Review', exact: true }).click();
                const detail = page.locator('[data-review-detail]');
                await detail.waitFor({ state: 'visible' });
                await page.waitForFunction(() => ['card', 'selfie'].every(kind =>
                    document.querySelector('[data-review-' + kind + ']').naturalWidth === 320
                ));
                assert.equal(images.length, 2);
                for (const image of images) {
                    assert.equal(image.origin, new URL(apiOrigin).origin);
                    assert.equal(image.status, 200);
                    assert.match(image.cache, /no-store/);
                }
                await page.getByRole('button', { name: 'Lock review' }).click();
                await detail.waitFor({ state: 'hidden' });
                assert.equal(await detail.locator('img[src]').count(), 0);
                console.log('Admin opened two synthetic evidence previews and cleared both on lock.');
            }
        } finally {
            await context.close();
        }
    }
} finally {
    await browser.close();
}
