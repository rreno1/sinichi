import assert from 'node:assert/strict';
import { totp } from './totp.mjs';
import { chromium } from 'playwright';

const origin = process.env.E2E_FRONTEND_ORIGIN || 'http://localhost:4173';
const password = process.env.DEMO_PASSWORD;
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
        } finally {
            await context.close();
        }
    }
} finally {
    await browser.close();
}
