import test from 'node:test';
import assert from 'node:assert/strict';
import {csrfToken,api} from '../assets/js/shared/api.js';
import {payerLabel,serviceLabel} from '../assets/js/shared/dom.js';
test('extracts and decodes only the CSRF cookie',()=>{assert.equal(csrfToken('session=abc; XSRF-TOKEN=a%3Db%3D'),'a=b=');assert.equal(csrfToken('session=abc'),'');});
test('rejects absolute API paths',async()=>{await assert.rejects(api('//example.com'),/Invalid API path/);});
test('maps known patient-facing labels',()=>{assert.equal(payerLabel('philhealth'),'PhilHealth');assert.equal(serviceLabel('after_hours'),'After-hours visit');});
