import assert from 'node:assert/strict';
import { randomUUID } from 'node:crypto';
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

async function withPatient(action) {
    const context = await browser.newContext({ viewport: { width: 390, height: 844 } });
    try {
        // A generated test pattern exercises capture and cleanup without a
        // physical camera, a person, or anything resembling an actual ID.
        await context.addInitScript(() => {
            if (!navigator.mediaDevices) return;
            navigator.mediaDevices.getUserMedia = async ({ video }) => {
                const canvas = document.createElement('canvas');
                canvas.width = 640;
                canvas.height = 480;
                const ctx = canvas.getContext('2d');
                const card = video?.facingMode?.ideal === 'environment';
                function paint() {
                    ctx.fillStyle = card ? '#175c80' : '#873930';
                    ctx.fillRect(0, 0, 640, 480);
                    ctx.fillStyle = '#fff';
                    ctx.font = '28px sans-serif';
                    ctx.fillText(card ? 'SYNTHETIC PATTERN A' : 'SYNTHETIC PATTERN B', 48, 240);
                }
                paint();
                const stream = canvas.captureStream(10);
                const timer = setInterval(() => {
                    if (stream.getTracks().some(track => track.readyState === 'live')) paint();
                    else clearInterval(timer);
                }, 100);
                return stream;
            };
        });
        const page = await context.newPage();
        page.setDefaultTimeout(20000);
        await page.goto(origin);
        await action(page);
        assert.equal(await page.locator('#error').isVisible(), false);
        assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1));
    } finally {
        await context.close();
    }
}

async function submit(page, form, path, method, expectedStatus) {
    const response = page.waitForResponse(result =>
        new URL(result.url()).pathname === path && result.request().method() === method
    );
    await form.getByRole('button', { name: /register|sign in|save profile|save health profile/i }).click();
    assert.equal((await response).status(), expectedStatus, path);
}

try {
    await withPatient(async page => {
        await page.getByRole('button', { name: 'Create a patient account' }).click();
        const form = page.locator('#content [data-form="auth"]');
        await form.locator('[name=name]').fill('Synthetic Registration');
        await form.locator('[name=email]').fill('browser-' + randomUUID() + '@sinichi.test');
        await form.locator('[name=password]').fill(password);
        await form.locator('[name=password_confirmation]').fill(password);
        await submit(page, form, '/api/register', 'POST', 201);
        await page.getByRole('heading', { name: 'Verify email', exact: true }).waitFor();
        assert.equal(await page.locator('#content [data-form="onboard"]').count(), 0);
    });

    await withPatient(async page => {
        const login = page.locator('#content [data-form="auth"]');
        await login.locator('[name=email]').fill('browser-onboarding@sinichi.test');
        await login.locator('[name=password]').fill(password);
        await submit(page, login, '/api/login', 'POST', 200);
        const profile = page.locator('#workspace[aria-busy="false"] [data-form="onboard"]');
        await profile.locator('[name=birth_date]').fill('1995-06-01');
        await profile.locator('[name=phone]').fill('00000000000');
        await profile.locator('[name=address]').fill('Synthetic address');
        await profile.locator('[name=consent]').check();
        await submit(page, profile, '/api/profile', 'PUT', 200);
        const health = page.locator('#workspace[aria-busy="false"] [data-health-form]');
        await health.locator('[name=history]').fill('Synthetic history for browser verification.');
        await submit(page, health, '/api/health-profile', 'PUT', 200);
        await page.getByRole('heading', { name: 'Identity verification', exact: true }).waitFor();
        assert.equal(await page.locator('#content [data-request]').count(), 0);
        await page.reload();
        await page.getByRole('heading', { name: 'Identity verification', exact: true }).waitFor();
        assert.equal(await page.locator('#content [data-request]').count(), 0);
        const capture = page.locator('[data-capture]');
        for (const kind of ['card', 'selfie']) {
            await capture.locator('[data-start-' + kind + ']').click();
            await capture.getByRole('button', { name: 'Capture', exact: true }).click();
            await capture.locator('[data-' + kind + '-preview]').waitFor();
            assert.equal(await capture.locator('video').evaluate(video => video.srcObject), null);
        }
        await capture.locator('[name=acknowledgment]').check();
        const pending = page.waitForResponse(result =>
            new URL(result.url()).pathname === '/api/identity' && result.request().method() === 'POST'
        );
        await capture.getByRole('button', { name: 'Submit for review' }).click();
        assert.equal((await pending).status(), 201);
        await page.getByText('Submitted. Waiting for administrator review.', { exact: true }).waitFor();
        await page.reload();
        await page.getByText('Submitted. Waiting for administrator review.', { exact: true }).waitFor();
        assert.equal(await page.locator('#content [data-request]').count(), 0);
    });
    console.log('PHP patient browser checks passed: signup verification gate, profile, health profile, synthetic capture, and persistent pending identity gate.');
} finally {
    await browser.close();
}
