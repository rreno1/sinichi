import assert from 'node:assert/strict';
import { totp } from './totp.mjs';
import { randomUUID } from 'node:crypto';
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
    for (const [role, heading, viewport, onboarding = false] of [
        ['csr', 'Complete staff onboarding', { width: 390, height: 844 }, true],
        ['csr', 'PhilHealth and billing queue', { width: 390, height: 844 }],
        ['admin', 'Staff management', { width: 1440, height: 900 }],
    ]) {
        const context = await browser.newContext({ viewport });
        try {
            const page = await context.newPage();
            page.setDefaultTimeout(20000);
            await page.goto(origin);
            const email = onboarding ? 'browser-csr-onboarding@sinichi.test' : role + '@sinichi.test';
            await page.locator('#content input[name=email]').fill(email);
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
            if (onboarding) {
                assert.equal(await page.locator('[data-queue]').count(), 0);
                const form = page.locator('#workspace form').filter({
                    has: page.getByRole('button', { name: 'Complete onboarding', exact: true }),
                });
                await form.locator('[name=phone]').fill('00000000000');
                await form.locator('[name=department]').fill('Synthetic test department');
                assert.ok(await form.locator('[name=professional_registration]').isDisabled());
                await form.locator('[name=acknowledgment]').check();
                const saved = page.waitForResponse(response =>
                    new URL(response.url()).pathname === '/api/staff/onboarding'
                    && response.request().method() === 'POST'
                );
                await form.getByRole('button', { name: 'Complete onboarding', exact: true }).click();
                assert.equal((await saved).status(), 201);
                const billing = page.getByRole('heading', { name: 'PhilHealth and billing queue', exact: true });
                await billing.waitFor();
                await page.reload();
                await billing.waitFor();
                console.log('Verified synthetic CSR onboarding persists across reload.');
                continue;
            }
            if (role === 'csr') {
                const review = page.locator('[data-queue]').getByRole('button', { name: 'Review billing' });
                await review.click();
                const detail = page.locator('[data-detail]');
                const form = detail.locator('[data-billing-form]');
                await form.waitFor();
                assert.match(await detail.locator('[data-billing-patient]').textContent(), /^Synthetic Billing Patient/);
                await form.locator('[name=eligibility]').selectOption('confirmed');
                assert.equal(await form.locator('[name=clinic_code]').inputValue(), '');
                await form.locator('[name=clinic_code]').selectOption('BROWSER-SELECTED-CLINIC');
                await form.locator('[name=prior]').fill('850.00');
                await form.locator('[name=eligibility_reference]').fill('SYNTHETIC-CI-ONLY');
                await form.locator('[name=confirmed]').check();
                const saved = page.waitForResponse(response =>
                    /\/api\/csr\/billing\/\d+$/.test(new URL(response.url()).pathname)
                    && response.request().method() === 'PUT'
                );
                await form.getByRole('button', { name: 'Calculate and save draft' }).click();
                const result = await saved;
                assert.equal(result.status(), 200);
                const { draft } = await result.json();
                assert.equal(draft.estimated_charge_centavos, 5000);
                assert.equal('eligibility_reference' in draft, false);
                const estimate = detail.locator('[data-estimate]');
                await estimate.getByText(/50\.00.*Not payable/).waitFor();
                await page.locator('#workspace[aria-busy="false"]').waitFor();
                await detail.getByRole('button', { name: 'Close case' }).click();
                await review.click();
                await form.waitFor();
                assert.equal(await form.locator('[name=clinic_code]').inputValue(), 'BROWSER-SELECTED-CLINIC');
                assert.equal(await form.locator('[name=prior]').inputValue(), '850.00');
                console.log('CSR saved a non-payable synthetic estimate and reopened the same clinic and prior amount.');
                const confirmCharge = detail.getByRole('button', { name: 'Confirm covered charge before consultation' });
                const finalization = detail.locator('form').filter({ has: page.getByRole('button', { name: 'Confirm covered charge before consultation', exact: true }) });
                await finalization.locator('[name=password]').fill(password);
                await finalization.locator('[name=confirmed]').check();
                const finalized = page.waitForResponse(response =>
                    /\/api\/csr\/billing\/\d+\/finalize$/.test(new URL(response.url()).pathname)
                    && response.request().method() === 'POST'
                );
                await confirmCharge.click();
                const finalizedResult = await finalized;
                assert.equal(finalizedResult.status(), 200);
                const { invoice } = await finalizedResult.json();
                assert.equal(invoice.amount_centavos, 5000);
                assert.equal(invoice.status, 'unpaid');
                assert.equal(invoice.demo_only, true);
                await review.waitFor({ state: 'detached' });
                console.log('CSR finalized the synthetic invoice without authorizing or collecting a charge.');
            }

            if (role === 'admin') {
                const adminNav = page.getByRole('navigation', { name: 'Administration sections' });
                assert.equal(await page.locator('[data-finance-invoices]').count(), 0, 'Finance must not render on the Staff section');
                await adminNav.getByRole('link', { name: 'Billing' }).click();
                const invoices = page.locator('[data-finance-invoices]');
                const earnings = page.locator('[data-finance-earnings]');
                const unpaid = invoices.locator('li').filter({ hasText: 'philhealth · unpaid' });
                await unpaid.waitFor();
                assert.equal(await unpaid.getByRole('button', { name: 'Simulate full refund' }).count(), 0);
                for (const [list, action] of [
                    [invoices, 'Simulate full refund'],
                    [earnings, 'Review and simulate payout'],
                ]) {
                    const button = list.getByRole('button', { name: action, exact: true });
                    await button.waitFor();
                    const preview = list.locator('form').filter({ has: page.getByRole('button', { name: action, exact: true }) });
                    assert.equal(await preview.locator('[name=password]').inputValue(), '');
                    assert.ok(await preview.locator('[name=password]').evaluate(el => el.required));
                    assert.ok(await preview.locator('[name=confirmed]').evaluate(el => el.required && !el.checked));
                }
                assert.ok(await invoices.locator('form textarea[name=reason]').evaluate(el => el.required));
                console.log('Admin saw synthetic refund and payout confirmations; neither was submitted.');
                await adminNav.getByRole('link', { name: 'Identity' }).click();
                assert.ok(page.url().endsWith('#identity'));
                const unlock = page.locator('[data-confirm-review]');
                const row = page.locator('[data-review-list] li').filter({ hasText: 'Synthetic Evidence Patient' });
                const membershipUrl = /\/api\/admin\/identity\/memberships\?page=1$/;
                let releaseMembership;
                let observeMembership;
                const holdMembership = new Promise(resolve => { releaseMembership = resolve; });
                const membershipRequested = new Promise(resolve => { observeMembership = resolve; });
                await page.route(membershipUrl, async route => {
                    observeMembership();
                    await holdMembership;
                    await route.continue();
                }, { times: 1 });
                await unlock.locator('[name=password]').fill(password);
                await unlock.getByRole('button').click();
                try {
                    await Promise.race([membershipRequested, page.waitForResponse(membershipUrl).then(() => {})]);
                    assert.equal(await row.count(), 0, 'Review actions must not appear while queue loading is incomplete');
                } finally {
                    releaseMembership();
                }
                await page.locator('#workspace[aria-busy="false"]', { has: row }).waitFor();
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

                await unlock.locator('[name=password]').fill(password);
                await unlock.getByRole('button').click();
                await page.locator('#workspace[aria-busy="false"]', { has: row }).waitFor();
                await row.getByRole('button', { name: 'Review', exact: true }).click();
                const decision = detail.locator('[data-review-decision]');
                await decision.locator('[name=decision]').selectOption('resubmit');
                await decision.locator('[name=reason]').selectOption('unreadable');
                const savedDecision = page.waitForResponse(response =>
                    /\/api\/admin\/identity\/\d+\/decision$/.test(new URL(response.url()).pathname)
                    && response.request().method() === 'POST'
                );
                await decision.getByRole('button', { name: 'Save decision' }).click();
                assert.ok((await savedDecision).ok(), 'Synthetic resubmission decision should succeed');
                await detail.waitFor({ state: 'hidden' });
                await row.waitFor({ state: 'detached' });
                assert.equal(await detail.locator('img[src]').count(), 0);

                const evidenceContext = await browser.newContext({ viewport: { width: 390, height: 844 } });
                try {
                    const evidencePatient = await evidenceContext.newPage();
                    evidencePatient.setDefaultTimeout(20000);
                    await evidencePatient.goto(origin);
                    const signIn = evidencePatient.locator('#content');
                    await signIn.locator('[name=email]').fill('browser-evidence@sinichi.test');
                    await signIn.locator('[name=password]').fill(password);
                    await signIn.locator('[data-submit]').click();
                    const status = evidencePatient.getByText('Please correct your details or retake images: unreadable', { exact: true });
                    await status.waitFor();
                    await evidencePatient.reload();
                    await status.waitFor();
                } finally {
                    await evidenceContext.close();
                }
                console.log('Synthetic resubmission cleared evidence from review and persisted for the patient.');

                await adminNav.getByRole('link', { name: 'Staff' }).click();
                await page.locator('[data-review-workspace]').waitFor({ state: 'detached' });
                await page.getByRole('region', { name: 'Staff' }).and(page.locator('[aria-busy="false"]')).waitFor();
                assert.equal(await page.locator('[data-review-workspace]').count(), 0, 'Review evidence must not stay mounted outside Identity');
                const email = 'staff-browser-' + randomUUID() + '@sinichi.test';
                const invite = page.locator('[data-invite]');
                await invite.locator('[name=name]').fill('Synthetic Staff Invitation');
                await invite.locator('[name=email]').fill(email);
                await invite.locator('[name=role]').selectOption('csr');
                const issued = page.waitForResponse(response =>
                    new URL(response.url()).pathname === '/api/admin/staff' && response.request().method() === 'POST'
                );
                await invite.getByRole('button', { name: 'Create invitation' }).click();
                assert.equal((await issued).status(), 201);
                const invitation = page.locator('[data-invitation]');
                const visibleCode = invitation.locator('[data-code]');
                await invitation.waitFor();
                const code = (await visibleCode.textContent()).trim();
                assert.ok(/^[a-f0-9]{64}$/.test(code), 'Expected a synthetic invitation code');
                await invitation.locator('[data-dismiss]').click();
                assert.equal(await visibleCode.textContent(), '');

                const fresh = await browser.newContext({ viewport: { width: 390, height: 844 } });
                try {
                    const activatePage = await fresh.newPage();
                    activatePage.setDefaultTimeout(20000);
                    await activatePage.goto(origin);
                    await activatePage.getByRole('button', { name: 'Activate staff account' }).click();
                    const activation = activatePage.locator('#content form');
                    await activation.locator('[name=email]').fill(email);
                    await activation.locator('[name=code]').fill(code);
                    await activation.locator('[name=password]').fill(password);
                    await activation.locator('[name=password_confirmation]').fill(password);
                    const activated = activatePage.waitForResponse(response =>
                        new URL(response.url()).pathname === '/api/activate' && response.request().method() === 'POST'
                    );
                    await activation.getByRole('button', { name: 'Activate account' }).click();
                    const result = await activated;
                    assert.equal(result.status(), 200);
                    assert.equal((await result.json()).user.role, 'csr');
                    await activatePage.getByRole('heading', { name: 'Verify email', exact: true }).waitFor();
                    assert.equal(await activatePage.locator('#content [data-queue]').count(), 0);
                } finally {
                    await fresh.close();
                }
                console.log('Synthetic CSR invitation activated; email verification still required.');

            }
        } finally {
            await context.close();
        }
    }
} finally {
    await browser.close();
}
