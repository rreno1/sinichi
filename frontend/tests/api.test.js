import test from 'node:test';
import assert from 'node:assert/strict';
import {csrfToken,api} from '../assets/js/shared/api.js';
import {payerLabel,serviceLabel} from '../assets/js/shared/dom.js';
test('extracts and decodes only the CSRF cookie',()=>{assert.equal(csrfToken('session=abc; XSRF-TOKEN=a%3Db%3D'),'a=b=');assert.equal(csrfToken('session=abc'),'');});
test('rejects absolute API paths',async()=>{await assert.rejects(api('//example.com'),/Invalid API path/);});
test('maps known patient-facing labels',()=>{assert.equal(payerLabel('philhealth'),'PhilHealth');assert.equal(serviceLabel('after_hours'),'After-hours visit');});

test('rejects path traversal and malformed cookie encoding',async()=>{
    await assert.rejects(api('/../sanctum/csrf-cookie'),/Invalid API path/);
    assert.equal(csrfToken('XSRF-TOKEN=%ZZ'),'');
});
test('reuses a valid CSRF cookie and does not replay a rejected mutation',async()=>{
    const previousFetch=globalThis.fetch;
    const descriptor=Object.getOwnPropertyDescriptor(globalThis,'document');
    Object.defineProperty(globalThis,'document',{configurable:true,value:{cookie:'XSRF-TOKEN=valid'}});
    const calls=[];
    globalThis.fetch=async(path,options)=>{
        calls.push([path,options]);
        return new Response(JSON.stringify({message:'expired'}),{status:419});
    };
    try{
        await assert.rejects(api('/encounters/1/demo-authorize','POST',{network:'visa'}),e=>e.status===419);
        assert.equal(calls.length,1);
        assert.equal(calls[0][1].headers['X-XSRF-TOKEN'],'valid');
    }finally{
        globalThis.fetch=previousFetch;
        if(descriptor)Object.defineProperty(globalThis,'document',descriptor);else delete globalThis.document;
    }
});
