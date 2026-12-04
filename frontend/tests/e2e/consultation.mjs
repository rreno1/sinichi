// Synthetic-only authenticated browser exercise using two independent cookie jars.
import { chromium } from 'playwright';
import { createHmac } from 'node:crypto';
import assert from 'node:assert/strict';
import { mkdir } from 'node:fs/promises';
const base=process.env.E2E_FRONTEND_ORIGIN || 'http://localhost:4173';
const apiOrigin=process.env.E2E_API_ORIGIN || base;
const password=process.env.DEMO_PASSWORD;
assert.ok(password && password.length>=12,'Synthetic DEMO_PASSWORD required');
const browser=await chromium.launch({...(process.env.E2E_CHROMIUM_EXECUTABLE?{executablePath:process.env.E2E_CHROMIUM_EXECUTABLE}:{channel:'chrome'}),headless:true,args:['--no-sandbox','--use-fake-device-for-media-stream','--use-fake-ui-for-media-stream','--autoplay-policy=no-user-gesture-required']});
const artifacts=process.env.E2E_ARTIFACTS||'/tmp/sinichi-browser';
await mkdir(artifacts,{recursive:true});
function totp(secret){
    const alphabet='ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    let value=0,bits=0;const bytes=[];
    for(const char of secret.trim().toUpperCase().replace(/=+$/,'')){const digit=alphabet.indexOf(char);assert.ok(digit>=0);value=(value<<5)|digit;bits+=5;if(bits>=8){bits-=8;bytes.push((value>>bits)&255);}}
    const counter=Buffer.alloc(8);counter.writeBigUInt64BE(BigInt(Math.floor(Date.now()/30000)));
    const digest=createHmac('sha1',Buffer.from(bytes)).update(counter).digest(),offset=digest.at(-1)&15;
    return String((digest.readUInt32BE(offset)&0x7fffffff)%1000000).padStart(6,'0');
}
async function session(viewport){
    const context=await browser.newContext({viewport,permissions:['camera','microphone']});
    const page=await context.newPage();page.setDefaultTimeout(35000);
    page.on('dialog',d=>void d.accept());
    // Record only endpoint paths and statuses, never credentials, tokens, or response bodies.
    page.on('response',response=>{const url=new URL(response.url());if(url.pathname.startsWith('/api/')||url.pathname==='/sanctum/csrf-cookie')console.log('browser HTTP',response.request().method(),url.pathname,response.status());
        if(response.status()===422&&url.pathname.endsWith('/sync')){
            void response.json().then(data=>console.log('video validation fields',Object.keys(data.errors||{}),data.message==='Invalid signaling state.'?'invalid signaling state':'')).catch(()=>{});
        }});
    return {context,page};
}
async function signIn(page,email){
    await page.goto(base);
    await page.locator('#content input[name=email]').fill(email);
    await page.locator('#content input[name=password]').fill(password);
    const login=page.waitForResponse(r=>new URL(r.url()).pathname==='/api/login'&&r.request().method()==='POST');
    await page.locator('#content [data-submit]').click();
    assert.equal((await login).status(),200,'Browser login must succeed');
}
async function api(page,path){
    const response=await page.request.get(apiOrigin+'/api'+path,{headers:{Accept:'application/json',Referer:base+'/',Origin:base}});
    assert.equal(response.status(),200,path);
    return response.json();
}
async function noOverflow(page){
    assert.ok(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1),'Horizontal overflow');
}
try{
    const patient=(await session({width:390,height:844})).page;
    const doctor=(await session({width:1440,height:900})).page;
    await signIn(doctor,'doctor@sinichi.test');
    await doctor.getByRole('button',{name:'Generate setup key'}).waitFor();
    await doctor.locator('#content input[name=password]').fill(password);
    await doctor.getByRole('button',{name:'Generate setup key'}).click();
    const secret=await doctor.locator('#content .font-mono').textContent();
    await doctor.locator('#content input[name=code]').fill(totp(secret));
    // Hold the real history response to exercise the initial-render race.
    let releaseHistory;
    const historyGate = new Promise(resolve => { releaseHistory = resolve; });
    const holdHistory = async route => {
        const response = await route.fetch();
        await historyGate;
        await route.fulfill({response});
    };
    await doctor.route('**/api/doctor/completed-encounters*',holdHistory);
    await doctor.getByRole('button',{name:'Confirm authenticator'}).click();
    try {
        await doctor.locator('[data-online]').waitFor();
        await doctor.locator('#workspace[aria-busy="true"] #content[inert]').waitFor({state:'attached'});
    } finally {
        releaseHistory();
    }
    await doctor.locator('#workspace[aria-busy="false"] #content:not([inert])').waitFor({state:'attached'});
    await doctor.unroute('**/api/doctor/completed-encounters*',holdHistory);
    assert.equal((await api(doctor,'/security/status')).mfa_satisfied,true);
    const availability = doctor.waitForResponse(response =>
        new URL(response.url()).pathname === '/api/doctor/availability' &&
        response.request().method() === 'PUT'
    );
    await doctor.locator('[data-online]').click();
    assert.equal((await availability).status(),200,'Doctor can go online after workspace initialization');
    await doctor.getByText('Online during scheduled shift',{exact:true}).waitFor();
    await noOverflow(doctor);
    await doctor.screenshot({path:artifacts+'/doctor-dashboard.png',fullPage:true});
    await signIn(patient,'patient@sinichi.test');
    await patient.locator('#workspace[aria-busy="false"] [data-form=encounter]').waitFor();
    await patient.locator('[data-form=encounter] select[name=coverage_id]').selectOption('');
    await patient.locator('[data-form=encounter] textarea[name=concern]').fill('Synthetic browser consultation only.');
    await patient.locator('[data-form=encounter] input[name=accept_price]').check();
    await noOverflow(patient);
    await patient.screenshot({path:artifacts+'/patient-dashboard.png',fullPage:true});
    await patient.locator('[data-request]').click();
    await doctor.locator('[data-accept]').click();
    await patient.getByRole('button',{name:'Review and authorize payment'}).click();
    const checkout=patient.locator('#care-history form').filter({has:patient.locator('select[name=network]')});
    await checkout.locator('select[name=network]').selectOption('visa');
    await checkout.locator('input[name=password]').fill(password);
    await checkout.locator('input[name=confirmed]').check();
    await checkout.getByRole('button',{name:'Simulate card authorization'}).click();
    await patient.getByText('Payment requirement satisfied. Open the private video room.',{exact:true}).waitFor();
    const history=await api(patient,'/care-status');
    const id=history.encounters.find(e=>e.status==='reserved').id;
    assert.equal((await api(patient,'/encounters/'+id+'/billing')).invoice.status,'demo_authorized');
    await patient.getByRole('button',{name:'Open private video room'}).click();
    await patient.locator('[data-join-call]').click();
    await doctor.locator('[data-join-call]').click();
    await Promise.all([patient,doctor].map(page=>page.getByText('Connected — private call',{exact:true}).waitFor({timeout:90000})));
    for(const page of [patient,doctor])assert.ok(await page.locator('[data-local]').evaluate(v=>v.srcObject?.getTracks().some(t=>t.readyState==='live')));
    const clinical=doctor.locator('[data-clinical-form]');
    for(const field of ['subjective','objective','assessment','plan','provider_location','companions','remote_limitations','patient_summary'])await clinical.locator('[name='+field+']').fill('Synthetic '+field);
    await clinical.locator('[data-save-note]').click();
    await doctor.getByText('Draft saved securely.',{exact:true}).waitFor();
    const attest=doctor.locator('[data-attest-form]');
    await attest.locator('[name=password]').fill(password);
    await attest.locator('[name=confirmed]').check();
    await attest.getByRole('button',{name:'Attest and lock record'}).click();
    await doctor.getByText('Attested record — locked.',{exact:true}).waitFor();
    await doctor.locator('[data-end-call]').click();
    await doctor.locator('[data-complete-call]').click();
    await patient.getByText('completed',{exact:true}).waitFor();
    const billed=await api(patient,'/encounters/'+id+'/billing');
    assert.equal(billed.invoice.status,'demo_paid');
    assert.equal(billed.invoice.amount_centavos,30000);
    await patient.getByRole('button',{name:'Consultation consent / summary'}).click();
    await patient.getByText('Synthetic patient_summary',{exact:true}).waitFor();
    await patient.locator('#logout').click();
    await patient.locator('#content [data-submit]').waitFor();
    assert.equal(await patient.locator('#content').getByText('Synthetic patient_summary',{exact:true}).count(),0);
    await doctor.locator('#logout').click();
    await doctor.locator('#content [data-submit]').waitFor();
    console.log('Authenticated two-browser consultation passed: MFA, matching, authorization, consent, fake WebRTC media, clinical attestation, simulated capture, summary, sign out.');
}finally{await browser.close();}
