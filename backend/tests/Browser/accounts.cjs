const { chromium } = require('playwright');
const fs = require('node:fs');
const assert = require('node:assert/strict');
const base = 'http://127.0.0.1:8194';
const mailbox = process.env.SINICHI_SMOKE_MAILBOX;
if (!mailbox) throw new Error('Set a local test mailbox path');
async function mail(recipient, pattern) {
  for (let i = 0; i < 45; ++i) {
    if (fs.existsSync(mailbox)) {
      const match = fs.readFileSync(mailbox,'utf8').trim().split('\n').map(x=>JSON.parse(x))
        .filter(x=>x.to.includes(recipient)).map(x=>x.body.match(pattern)).filter(Boolean).at(-1);
      if (match) return match[1];
    }
    await new Promise(r=>setTimeout(r,350));
  }
  throw Error('Expected SMTP message did not arrive');
}
(async () => {
 const browser = await chromium.launch({ executablePath:process.env.SINICHI_CHROMIUM || undefined,headless:true,args:['--no-sandbox'] });
 try {
   for (const [width, colorScheme] of [[320,'light'],[390,'dark'],[768,'light'],[884,'dark'],[1440,'dark']]) {
     const page = await browser.newPage({viewport:{width,height:820},colorScheme});
     await page.goto(base+'/register');
     assert.equal(await page.locator('h1').textContent(),'Create your account');
     assert.equal(await page.evaluate(()=>document.documentElement.scrollWidth <= innerWidth),true);
     assert.ok(await page.locator('.auth-card').evaluate(x=>parseFloat(getComputedStyle(x).borderRadius))>=20);
     assert.equal(await page.locator('.auth-aside').isVisible(),width>=928,'Only the mobile form is shown on narrow screens');
     assert.equal(await page.locator('.auth-safety').isVisible(),true,'Emergency guidance remains visible at every width');
     assert.equal(await page.getByLabel('Email address').evaluate(x=>x.getBoundingClientRect().height>=44),true);
     const primary=page.getByRole('button',{name:'Send verification code'});
     assert.equal(await primary.evaluate(x=>x.getBoundingClientRect().height>=44),true);
     const contrast=await primary.evaluate(x=>{
       const s=getComputedStyle(x);
       const l=c=>c.match(/\d+/g).slice(0,3).map(n=>Number(n)/255)
         .map(n=>n<=.04045?n/12.92:((n+.055)/1.055)**2.4)
         .reduce((sum,n,i)=>sum+n*[.2126,.7152,.0722][i],0);
       const a=l(s.backgroundColor),b=l(s.color);
       return (Math.max(a,b)+.05)/(Math.min(a,b)+.05);
     });
     assert.ok(contrast>=4.5,'Primary action should meet normal-text contrast');
     await page.keyboard.press('Tab');
     assert.equal(await page.evaluate(()=>document.activeElement.textContent.trim()),'Skip to content');
     await page.close();
   }
   const page = await browser.newPage({viewport:{width:390,height:780},isMobile:true,hasTouch:true});
   page.setDefaultTimeout(10000);
   const email = 'test-'+Date.now()+'@example.test';
   const pw = 'First browser phrase 123';
   const next = 'New browser passphrase 789';
   await page.goto(base+'/register');
   await page.getByLabel('Full name').fill('Synthetic Browser Patient');
   await page.getByLabel('Email address').fill(email);
   await page.getByLabel('Password',{exact:true}).fill(pw);
   await page.getByRole('button',{name:'Show password',exact:true}).first().click();
   assert.equal(await page.locator('#password').getAttribute('type'),'text');
   await page.getByRole('button',{name:'Hide password',exact:true}).click();
   await page.getByLabel('Confirm password').fill(pw);
   await page.getByRole('button',{name:'Send verification code'}).click();
   await page.waitForURL('**/verify-email');
   await page.reload();
   const code=await mail(email,/verification code is\s+\**(\d{6})/i);
   await page.getByLabel('Verification code').fill(code);
   await page.getByRole('button',{name:'Verify email'}).click();
   await page.waitForURL('**/login');
   assert.match(await page.getByRole('status').innerText(),/Email confirmed/);
   await page.getByLabel('Email address').fill(email);
   await page.getByLabel('Password',{exact:true}).fill(pw);
   await page.getByRole('button',{name:'Sign in',exact:true}).click();
   await page.waitForURL('**/onboarding');
   const stylesheet = /\/css\/account\.css(?:\?|$)/;
   await page.route(stylesheet, async route => {
     await new Promise(resolve => setTimeout(resolve, 450));
     await route.continue();
   });
   await page.reload();
   assert.equal(await page.locator('h1').textContent(),'About you');
   await page.waitForFunction(() => performance.getEntriesByName('first-contentful-paint').length > 0);
   const timing = await page.evaluate(() => ({
     cssEnd: performance.getEntriesByType('resource').find(x => new URL(x.name).pathname.endsWith('/css/account.css'))?.responseEnd,
     firstPaint: performance.getEntriesByName('first-contentful-paint')[0].startTime,
   }));
   assert.ok(timing.cssEnd >= 400, 'Slow CSS was not applied in the test');
   assert.ok(timing.firstPaint + 8 >= timing.cssEnd, 'Content painted before its stylesheet finished');
   assert.equal(await page.locator('[aria-current="step"]').innerText(), '1\nAbout you');
   assert.equal(await page.locator('[data-account-menu]').evaluate(x => x.open), false);
   await page.unroute(stylesheet);
   await page.getByLabel('Date of birth').fill('1990-05-11');
   await page.getByRole('button',{name:'Save draft'}).click();
   await page.waitForURL('**/onboarding/1');
   await page.reload();
   assert.equal(await page.getByLabel('Date of birth').inputValue(),'1990-05-11');
   await page.getByRole('button',{name:'Continue',exact:true}).click();
   await page.waitForURL('**/onboarding/2');
   await page.getByLabel('Known allergies').fill('Not sure');
   await page.getByRole('button',{name:'Continue',exact:true}).click();
   await page.waitForURL('**/onboarding/3');
   assert.equal(await page.getByText('Not sure',{exact:true}).count(),1);
   await page.getByRole('button',{name:'Save profile'}).click();
   await page.waitForURL('**/dashboard');
   for (const width of [320,390,768,884,1440]) {
     await page.setViewportSize({width,height:780});
     assert.equal(await page.evaluate(()=>document.documentElement.scrollWidth <= innerWidth), true);
     assert.equal(await page.getByRole('button',{name:'See a Doctor Now'}).isDisabled(), true);
     assert.equal(await page.getByRole('button',{name:'Schedule a Doctor'}).isDisabled(), true);
     const aligned = await page.evaluate(() => {
       const nav = document.querySelector('.navbar').getBoundingClientRect();
       const content = document.querySelector('main').getBoundingClientRect();
       return Math.abs(nav.left - content.left) < 1 && Math.abs(nav.width - content.width) < 1;
     });
     assert.equal(aligned, true, 'The navbar and content should align');
     const cards = await page.locator('.care-option').evaluateAll(nodes=>nodes.map(n=>n.getBoundingClientRect().top));
     assert.equal(cards[0]===cards[1],width>=672,'Care cards stack on narrow layouts');
   }
   await page.setViewportSize({width:390,height:780});
   const menu = page.getByLabel('Profile menu');
   await menu.focus();
   await page.keyboard.press('Enter');
   await page.getByRole('link',{name:'Medical profile',exact:true}).waitFor();
   await page.keyboard.press('Escape');
   assert.equal(await page.locator('[data-account-menu]').evaluate(x => x.open), false);
   assert.equal(await menu.evaluate(x => x === document.activeElement), true);
   await menu.click();
   await page.locator('#history-title').tap();
   assert.equal(await page.locator('[data-account-menu]').evaluate(x => x.open), false);
   await menu.click();
   await page.getByRole('link',{name:'Medical profile',exact:true}).click();
   await page.waitForURL('**/profile');
   assert.equal(await page.getByText('Not sure',{exact:true}).count(),1);
   await menu.click();
   await page.getByRole('button',{name:'Sign out'}).click();
   await page.waitForURL('**/login');
   await page.getByRole('link',{name:'Forgot password?'}).click();
   await page.getByLabel('Email address').fill(email);
   await page.getByRole('button',{name:'Send reset link'}).click();
   const link=await mail(email, /(http:\/\/127\.0\.0\.1:8194\/reset-password\/[^\s<)]+)/i);
   await page.goto(link);
   await page.getByLabel('New password',{exact:true}).fill(next);
   await page.getByLabel('Confirm password').fill(next);
   await page.getByRole('button',{name:'Save new password'}).click();
   await page.waitForURL('**/login');
   await page.getByLabel('Email address').fill(email);
   await page.getByLabel('Password',{exact:true}).fill(next);
   await page.getByRole('button',{name:'Sign in',exact:true}).click();
   await page.waitForURL('**/dashboard');
   console.log('Chromium verified: 5 widths and light/dark; real local SMTP registration and recovery; profile draft, review, dashboard, slow-CSS paint order, keyboard menu, logout and new-password login.');
 } finally { await browser.close(); }
})().catch(e=>{console.error(e); process.exitCode=1});
