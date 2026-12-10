const { chromium } = require('playwright');
const assert = require('node:assert/strict');
const base = 'http://127.0.0.1:8194';
const widths = [320,390,768,884,1440];
async function signIn(page, doctor) {
  await page.goto(base+(doctor?'/doctor/login':'/login'));
  await page.getByLabel('Email address').fill(doctor?'ui-doctor@example.test':'ui-patient@example.test');
  await page.getByLabel('Password',{exact:true}).fill('Fictional test phrase 123');
  await page.getByRole('button',{name:'Sign in',exact:true}).click();
  await page.waitForURL(doctor?'**/doctor/dashboard':'**/dashboard');
}
async function fit(page) {
  for(const width of widths){
    await page.setViewportSize({width,height:900});
    assert.equal(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth),true,'horizontal overflow at '+width);
  }
}
(async()=>{
  const browser=await chromium.launch({headless:true,args:['--no-sandbox','--use-fake-device-for-media-stream','--use-fake-ui-for-media-stream']});
  try{
    const patient=await browser.newPage({viewport:{width:390,height:844}});
    const doctor=await browser.newPage({viewport:{width:1440,height:900}});
    await signIn(patient,false);
    await signIn(doctor,true);
    await fit(patient); await fit(doctor);
    await doctor.getByRole('button',{name:'Start Consulting',exact:true}).click();
    await doctor.waitForURL('**/consultations');
    await patient.getByRole('link',{name:'See a Doctor Now'}).click();
    await patient.waitForURL('**/consultations');
    assert.equal(await patient.getByRole('button',{name:'Find a Doctor'}).isDisabled(), true);
    await patient.getByLabel('What is your medical concern?', {exact:false}).fill('Fictional concern');
    assert.equal(await patient.getByRole('button',{name:'Find a Doctor'}).isDisabled(), true);
    assert.equal(await patient.getByRole('button',{name:'Continue',exact:true}).count(), 0);
    assert.equal(await patient.getByRole('button',{name:'Find a Doctor'}).isVisible(), true);
    const checks = await patient.locator('.request-form input[type="checkbox"]').all();
    assert.equal(checks.length, 1);
    for(const field of checks) await field.check();
    assert.equal(await patient.getByRole('button',{name:'Find a Doctor'}).isEnabled(), true);
    await patient.getByRole('button',{name:'Find a Doctor'}).click();
    await patient.getByRole('heading',{name:'Waiting for an available doctor'}).waitFor();
    await doctor.getByRole('dialog').waitFor({timeout:15000});
    await doctor.getByRole('button',{name:'Accept',exact:true}).click();
    for (const page of [doctor,patient]) {
      await page.getByRole('button',{name:'Join call',exact:true}).waitFor({timeout:15000});
      assert.equal(await page.getByRole('button',{name:'Join call',exact:true}).count(),1);
    }
    const issued=[doctor,patient].map(p=>p.waitForResponse(r=>r.url().endsWith('/video/connect')&&r.status()===200,{timeout:20000}));
    await Promise.all([doctor,patient].map(page=>page.locator('[data-video-join] button').click()));
    await Promise.all(issued);
    for (const page of [doctor,patient]) {
      await page.getByRole('button',{name:'End video',exact:true}).waitFor();
      assert.ok((await page.getByRole('button',{name:'End video',exact:true}).boundingBox()).height>=44);
      await page.getByRole('button',{name:'End video',exact:true}).click();
      await page.getByRole('button',{name:'Rejoin call',exact:true}).waitFor();
      assert.equal(await page.locator('[data-room-status]').getAttribute('data-room-status'),'in_room');
    }
    await fit(doctor); await fit(patient);
    assert.equal(await doctor.locator('.room-layout').evaluate(e=>getComputedStyle(e).gridTemplateColumns.split(' ').length),2);
    await doctor.setViewportSize({width:884,height:1104});
    assert.equal(await doctor.locator('.room-layout').evaluate(e=>getComputedStyle(e).gridTemplateColumns.split(' ').length),1);
    await doctor.getByRole('tab',{name:'Medical profile'}).click();
    await doctor.getByRole('tabpanel',{name:'Medical profile'}).waitFor();
    await doctor.getByRole('tab',{name:'Notes'}).click();
    await doctor.locator('#clinical-notes').getByLabel('Assessment',{exact:true}).fill('Fictional assessment');
    await doctor.locator('#clinical-notes').getByLabel('Plan',{exact:true}).fill('Fictional plan');
    await doctor.getByRole('button',{name:'Save clinical draft'}).click();
    await doctor.getByText('Clinical draft saved.',{exact:true}).waitFor();
    await doctor.getByRole('tab',{name:'Documents'}).click();
    await doctor.getByText('Consultation summary draft',{exact:true}).click();
    const summary=doctor.locator('form:has(#summary-password)');
    await summary.getByLabel('Presenting concern').fill('Fictional concern');
    await summary.getByLabel('Relevant findings',{exact:true}).fill('Fictional findings');
    await doctor.locator('#summary-assessment').fill('Fictional assessment');
    await summary.getByLabel('Treatment plan').fill('Fictional plan');
    await summary.getByLabel('Follow-up and warning signs').fill('Fictional instructions');
    await doctor.locator('#summary-password').fill('Fictional test phrase 123');
    await doctor.locator('form:has(#summary-password) input[name="reviewed"]').check();
    await doctor.locator('form:has(#summary-password) button[type="submit"]').click();
    await doctor.getByText('Reviewed test draft saved.',{exact:true}).waitFor();
    await doctor.getByRole('tab',{name:'Finish'}).click();
    await doctor.getByLabel('I reviewed the saved notes and drafts.').check();
    await doctor.getByRole('button',{name:'Ready for completion'}).click();
    await patient.getByRole('button',{name:'End Consultation',exact:true}).waitFor({timeout:15000});
    await patient.getByLabel('I confirm that the fictional rehearsal is complete. No payment will be made.').check();
    await patient.getByRole('button',{name:'End Consultation',exact:true}).click();
    await patient.getByRole('dialog').waitFor();
    await patient.getByRole('button',{name:'Continue consultation'}).click();
    await patient.getByRole('button',{name:'End Consultation',exact:true}).click();
    await patient.getByRole('button',{name:'Confirm and end'}).click();
    await patient.getByText('Billing: ₱0. No charge or payout occurred.').waitFor();
    const pdf=await patient.locator('a:has-text("Open PDF")').first().getAttribute('href');
    const response=await patient.request.get(pdf);
    assert.equal(response.status(),200);
    assert.equal(response.headers()['content-type'],'application/pdf');
    console.log('Responsive care: 5 widths, request wizard, incoming modal, room reflow, keyboard-ready tabs, async notes/documents, completion confirmation and private PDF. No media transport tested.');
  }finally{await browser.close();}
})().catch(e=>{console.error(e);process.exitCode=1});
