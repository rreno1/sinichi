// Synthetic-only authenticated browser exercise using two independent cookie jars.
import { chromium } from 'playwright';
import { totp } from './totp.mjs';
import assert from 'node:assert/strict';
import { mkdir } from 'node:fs/promises';
const base=process.env.E2E_FRONTEND_ORIGIN || 'http://localhost:4173';
const apiOrigin=process.env.E2E_API_ORIGIN || base;
const password=process.env.DEMO_PASSWORD;
assert.ok(password && password.length>=12,'Synthetic DEMO_PASSWORD required');
const browser=await chromium.launch({...(process.env.E2E_CHROMIUM_EXECUTABLE?{executablePath:process.env.E2E_CHROMIUM_EXECUTABLE}:{channel:'chrome'}),headless:true,args:['--no-sandbox','--use-fake-device-for-media-stream','--use-fake-ui-for-media-stream','--autoplay-policy=no-user-gesture-required']});
const artifacts=process.env.E2E_ARTIFACTS||'/tmp/sinichi-browser';
await mkdir(artifacts,{recursive:true});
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
    let releaseHistory, observeHistory;
    const historyRequested = new Promise(resolve => { observeHistory = resolve; });
    const historyGate = new Promise(resolve => { releaseHistory = resolve; });
    const holdHistory = async route => {
        observeHistory();
        const response = await route.fetch();
        await historyGate;
        await route.fulfill({response});
    };
    await doctor.route('**/api/doctor/completed-encounters*',holdHistory);
    await doctor.getByRole('button',{name:'Confirm authenticator'}).click();
    try {
        await Promise.race([historyRequested, doctor.waitForResponse('**/api/doctor/completed-encounters*', {timeout:20000})]);
        await doctor.locator('#workspace[aria-busy="true"] #workspace-loading').waitFor();
        assert.equal(await doctor.locator('#welcome').count(),0,'An authenticated workspace must not flash the public hero');
        assert.equal(await doctor.locator('#content').isVisible(),false,'Controls must not appear before initial workspace requests finish');
    } finally {
        releaseHistory();
    }
    await doctor.locator('#workspace[aria-busy="false"] #content [data-online]').waitFor();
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
    await patient.getByRole('heading',{name:'Dashboard',exact:true}).waitFor();
    await patient.getByRole('button',{name:'Patient menu'}).click();
    await patient.getByRole('link',{name:'My profile',exact:true}).click();
    await patient.getByRole('heading',{name:'Coverage',exact:true}).waitFor();
    await patient.getByRole('button',{name:'Change password',exact:true}).click();
    await patient.getByRole('heading',{name:'Account security',exact:true}).waitFor();
    await patient.getByRole('button',{name:'Back to profile',exact:true}).click();
    await patient.getByRole('heading',{name:'Coverage',exact:true}).waitFor();
    await patient.getByRole('button',{name:'Patient menu'}).click();
    await patient.getByRole('link',{name:'Dashboard',exact:true}).click();
    await patient.getByRole('button',{name:'Browse scheduled doctors'}).click();
    await patient.getByRole('dialog',{name:'Scheduled doctors'}).getByText('Upcoming Sinichi hours · Philippine time').waitFor();
    await patient.getByRole('button',{name:'Close scheduled doctors'}).click();
    await patient.getByRole('button',{name:'Request a doctor',exact:true}).click();
    await patient.locator('#workspace[aria-busy="false"] [data-form=encounter]').waitFor();
    await patient.locator('[data-form=encounter] select[name=coverage_id]').selectOption('');
    await patient.locator('[data-form=encounter] textarea[name=concern]').fill('Synthetic browser consultation only.');
    await patient.locator('[data-form=encounter] input[name=accept_price]').check();
    await noOverflow(patient);
    await patient.screenshot({path:artifacts+'/patient-dashboard.png',fullPage:true});
    await patient.locator('[data-request]').click();
    await doctor.locator('[data-accept]').click();
    const requestDialog=patient.getByRole('dialog',{name:'Request a doctor',exact:true});
    await requestDialog.getByRole('button',{name:'Review payment',exact:true}).click();
    await patient.getByRole('dialog',{name:/Billing for consultation/}).waitFor();
    const checkout=patient.locator('#care-history form').filter({has:patient.locator('select[name=network]')});
    await checkout.locator('select[name=network]').selectOption('visa');
    await checkout.locator('input[name=password]').fill(password);
    await checkout.locator('input[name=confirmed]').check();
    await checkout.getByRole('button',{name:'Simulate card authorization'}).click();
    await patient.getByText('Payment requirement satisfied. Open the private video room.',{exact:true}).waitFor();
    const history=await api(patient,'/care-status');
    const id=history.encounters.find(e=>e.status==='reserved').id;
    assert.equal((await api(patient,'/encounters/'+id+'/billing')).invoice.status,'demo_authorized');
    await patient.getByRole('button',{name:'Close billing',exact:true}).click();
    await patient.getByRole('dialog',{name:/Billing for consultation/}).waitFor({state:'hidden'});
    await requestDialog.getByRole('button',{name:'Join consultation',exact:true}).click();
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
    await doctor.locator('[data-history-refresh]').click();
    await doctor.getByRole('button',{name:'Review consultation #'+id,exact:true}).click();
    const archived=doctor.locator('[data-history-detail]');
    await archived.getByRole('heading',{name:'Original attested record'}).waitFor();
    await archived.getByText('patient_summary: Synthetic patient_summary',{exact:true}).waitFor();

    const referral=archived.locator('[data-document-form]');
    await referral.locator('[name=kind]').selectOption('referral');
    const referralFields=referral.locator('[data-referral-fields]');
    await referralFields.locator('[name=destination]').fill('Synthetic fixture facility');
    await referralFields.locator('[name=reason]').fill('Synthetic document test only.');
    await referralFields.getByLabel('Instructions',{exact:true}).fill('No actual medical instructions.');
    await referralFields.locator('[name=urgency]').selectOption('routine');
    await referral.locator('[name=password]').fill(password);
    await referral.locator('[name=confirmed]').check();
    const documentSaved=doctor.waitForResponse(response =>
        new URL(response.url()).pathname==='/api/doctor/encounters/'+id+'/documents'
        && response.request().method()==='POST'
    );
    await referral.getByRole('button',{name:'Attest document preview'}).click();
    assert.equal((await documentSaved).status(),201);
    await archived.locator('[data-document-list]').getByText('SYNTHETIC — NOT VALID FOR MEDICAL USE',{exact:true}).waitFor();

    const amend=archived.locator('[data-amendment-form]');
    await amend.locator('[name=field]').selectOption('patient_summary');
    await amend.locator('[name=correction]').fill('Synthetic appended summary correction.');
    await amend.locator('[name=reason]').fill('Synthetic record history test.');
    await amend.locator('[name=password]').fill(password);
    await amend.locator('[name=confirmed]').check();
    await amend.getByRole('button',{name:'Append amendment'}).click();
    await archived.locator('[data-amendment-list]').getByText('Correction: Synthetic appended summary correction.',{exact:true}).waitFor();
    assert.equal(await archived.getByText('patient_summary: Synthetic patient_summary',{exact:true}).count(),1);
    await patient.getByRole('button',{name:'Consultation consent / summary'}).click();
    await patient.getByText('Synthetic patient_summary',{exact:true}).waitFor();
    const patientSummary=patient.locator('[data-clinical-summary]');
    await patientSummary.getByText('SYNTHETIC — NOT VALID FOR MEDICAL USE',{exact:true}).waitFor();
    await patientSummary.getByText(/Synthetic appended summary correction/).waitFor();
    const viewPdf=patientSummary.getByRole('link',{name:'View PDF in a new tab'});
    await viewPdf.waitFor();
    assert.equal(await viewPdf.getAttribute('target'),'_blank');
    assert.equal(await viewPdf.getAttribute('download'),null);
    const pdfUrl=await viewPdf.getAttribute('href');
    const pdf=await patient.context().request.get(pdfUrl,{headers:{Accept:'text/html,application/pdf'}});
    assert.equal(pdf.status(),200);
    assert.equal(pdf.headers()['content-type'],'application/pdf');
    assert.match(pdf.headers()['content-disposition'],/^inline;/);
    assert.match(pdf.headers()['cache-control'],/no-store/);
    assert.equal((await pdf.body()).subarray(0,5).toString(),'%PDF-');
    const outsider=await browser.newContext();
    try{assert.equal((await outsider.request.get(pdfUrl,{headers:{Accept:'text/html,application/pdf'}})).status(),401);}
    finally{await outsider.close();}
    await patient.getByRole('button',{name:'Patient menu'}).click();
    await patient.locator('#logout').click();
    await patient.locator('#content [data-submit]').waitFor();
    assert.equal(await patient.locator('#content').getByText('Synthetic patient_summary',{exact:true}).count(),0);
    await doctor.locator('#logout').click();
    await doctor.locator('#content [data-submit]').waitFor();
    console.log('Authenticated two-browser consultation passed: MFA, matching, authorization, consent, fake WebRTC media, clinical attestation, simulated capture, synthetic referral and append-only summary correction, sign out.');
}finally{await browser.close();}

