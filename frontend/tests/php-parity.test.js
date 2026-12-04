import test from 'node:test';
import assert from 'node:assert/strict';
import { execFileSync } from 'node:child_process';

function inlineScript(page) {
    const html = execFileSync('php', [page], { encoding: 'utf8' });
    const script = html.match(/<script nonce="[^"]+">([\s\S]*?)<\/script>/)?.[1];
    assert.ok(script, 'Expected the actual PHP page to emit inline JavaScript');
    return script;
}

function phpModule(page, declaration, next, globals, exported) {
    const script = inlineScript(page);
    const first = script.indexOf(declaration);
    const last = script.indexOf(next, first + 1);
    assert.ok(first >= 0 && last > first, 'Missing PHP module boundaries');
    return new Function(...Object.keys(globals), script.slice(first, last) + '\nreturn ' + exported)(
        ...Object.values(globals),
    );
}

test('PHP client reuses the session CSRF token and does not replay expired writes', async () => {
    const requests = [];
    const { api, csrfToken } = phpModule(
        'auth/login.php', 'const module_shared_api =', 'const module_shared_dom =',
        {
            API_ORIGIN: 'https://api.sinichi.test',
            document: { cookie: 'session=fixture; XSRF-TOKEN=abc%3D' },
            fetch: async (url, options) => {
                requests.push({ url, options });
                return new Response('{}', { status: 419 });
            },
        },
        'module_shared_api',
    );
    assert.equal(csrfToken('session=fixture; XSRF-TOKEN=abc%3D'), 'abc=');
    await assert.rejects(api('/encounters/1/demo-authorize', 'POST', { network: 'visa' }),
        error => error.status === 419);
    assert.equal(requests.length, 1);
    assert.equal(requests[0].options.headers['X-XSRF-TOKEN'], 'abc=');
    assert.equal(requests[0].options.credentials, 'include');
});

test('PHP billing form converts exact decimal inputs to centavos', () => {
    const { centavos } = phpModule(
        'admin/dashboard.php', 'const module_pages_billing_rules =',
        'const module_pages_finance =', { module_shared_api: {}, module_shared_dom: {} },
        'module_pages_billing_rules',
    );
    assert.equal(centavos('123.45'), 12345);
    assert.equal(centavos('0.01'), 1);
    assert.equal(centavos('0'), 0);
    for (const invalid of ['-1', '1.005', '']) assert.throws(() => centavos(invalid));
});
