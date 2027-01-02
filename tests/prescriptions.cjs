'use strict';
const {chromium}=require(process.env.PLAYWRIGHT_MODULE||'playwright');
const assert=require('node:assert/strict'),fs=require('node:fs');
const base='http://127.0.0.1:5000'; let checks=0;
const check=(ok,label)=>{assert.ok(ok,label);console.log('PASS '+label);checks++;};
(async()=>{
 const browser=await chromium.launch();
 const context=await browser.newContext({viewport:{width:1440,height:1000},reducedMotion:'reduce'});
 const page=await context.newPage();page.setDefaultTimeout(20000);
 const exceptions=[];page.on('pageerror',error=>exceptions.push(error.message));
 page.on('dialog',dialog=>dialog.accept());
 fs.mkdirSync('prescription-artifacts',{recursive:true});
 async function newCopy(reference){
  await page.goto(base+'/pos');
  const search=page.getByRole('searchbox',{name:'Search or scan',exact:true});await search.fill('AF-1001');await search.press('Enter');
  await page.locator('#include-rx').check();await page.locator('[name=rx]').fill(reference);
  await page.locator('#exact-cash').click();await page.locator('#checkout').click();await page.locator('#confirm-sale').click();
  await page.waitForURL(/\/sales\/\d+$/);await page.getByRole('link',{name:'Prepare prescription copy'}).click();
  await page.locator('#rx-use-code:not([hidden])').waitFor();return page.url();
 }
 try{
  await page.goto(base+'/login');await page.locator('[name=email]').fill('ui.manager@example.test');
  await page.locator('[name=password]').fill('UI-test-only-2027!');await page.locator('.login button[type=submit]').click();await page.waitForURL(base+'/');
  const url=await newCopy('RX-FORM-BROWSER-ONE');
  check(/^PAT-RX-\d+$/.test(await page.locator('[name=patient_code]').inputValue()),'visit code suggested automatically');
  await page.locator('#rx-save').click();await page.locator('#rx-errors:not([hidden])').waitFor();
  check(await page.locator('#rx-errors li').count()===4,'all four missing entries reported together');
  await page.locator('#rx-errors a').filter({hasText:'In step 2'}).click();
  check(await page.locator('[data-rx-directions]').first().evaluate(el=>el===document.activeElement),'missing-directions link focuses actual medicine');
  const provider='Synthetic <provider> — نمونه';const original='Copied test text only.\nمتن آزمایشی';
  await page.locator('[name=prescriber]').fill(provider);
  await page.locator('[name=issued]').fill(await page.locator('[name=issued]').getAttribute('max'));
  await page.locator('[data-rx-directions]').first().fill(original);
  await page.locator('[name=template_id]').selectOption('');
  await page.locator('#rx-optional summary').click();await page.locator('[name="clinical[notes]"]').fill('Synthetic note');
  await page.locator('[name=confirmed]').check();await page.locator('#rx-save').click();
  check(await page.locator('#rx-error-template_id').isVisible(),'optional record / print mismatch explained before sending');
  check(await page.locator('[data-rx-directions]').first().inputValue()===original,'client errors do not erase directions');
  await page.locator('[name="clinical[notes]"]').fill('');
  for(const width of [390,320]){
   await page.setViewportSize({width,height:850});
   check(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1),'form fits '+width+'px without horizontal page overflow');
   await page.screenshot({path:'prescription-artifacts/form-'+width+'.png',fullPage:true});
  }
  await page.setViewportSize({width:1440,height:1000});
  const matcher=/\/prescriptions\/\d+$/;
  await page.route(matcher,route=>route.request().method()==='POST'?route.fulfill({status:422,contentType:'application/json',body:JSON.stringify({errors:{issued:['Synthetic server validation error']}})}):route.continue());
  await page.locator('[name=confirmed]').check();await page.locator('#rx-save').click();
  await page.locator('#rx-errors').getByText('Synthetic server validation error',{exact:true}).waitFor();
  check(await page.locator('[name=prescriber]').inputValue()===provider && await page.locator('[data-rx-directions]').first().inputValue()===original,'server validation retains typed Unicode text');
  check(!(await page.locator('[name=confirmed]').isChecked()) && await page.locator('#rx-save').isEnabled(),'failed save unlocks controls and asks for a fresh confirmation');
  await page.unroute(matcher);
  await page.route(matcher,route=>route.request().method()==='POST'?route.fulfill({status:503,body:'Synthetic service failure'}):route.continue());
  await page.locator('[name=confirmed]').check();await page.locator('#rx-save').click();
  await page.locator('#rx-errors a[target="_blank"]').waitFor();
  check(await page.locator('[data-rx-directions]').first().inputValue()===original,'ambiguous network/server result retains entries and gives record-check link');
  await page.unroute(matcher);
  let posts=0;page.on('request',request=>{if(request.url()===url&&request.method()==='POST')posts++;});
  await page.locator('[name=confirmed]').check();
  await page.locator('#rx-copy-form').evaluate(form=>{form.requestSubmit();form.requestSubmit();});
  await page.locator('.paper').waitFor();
  check(posts===1,'double submit sends exactly one save request');
  check((await page.locator('.paper').textContent()).includes('Saved and locked'),'successful save has clear locked state');
  check(await page.locator('.directions').first().textContent()===original,'saved copy keeps exact directions');
  check(await page.evaluate(()=>!JSON.stringify(localStorage).includes('Copied test text') && !JSON.stringify(sessionStorage).includes('Copied test text')),'clinical text not put into browser storage');
  await page.goto(base+'/');await page.getByRole('button',{name:'Sign out',exact:true}).click();await page.waitForURL(base+'/login');
  await page.locator('[name=email]').fill('ui.cashier@example.test');await page.locator('[name=password]').fill('UI-test-only-2027!');
  await page.locator('.login button[type=submit]').click();await page.waitForURL(base+'/');
  check(await page.locator('nav a[href="/prescriptions"]').count()===1,'cashier sees Prescriptions navigation without admin rights');
  check((await page.goto(url)).status()===404,'cashier cannot open another staff prescription by URL');
  check((await page.goto(url+'?print=1')).status()===404,'cashier cannot print another staff prescription by URL');
  check((await page.goto(base+'/staff')).status()===403,'prescription access does not grant staff administration');
  check((await page.goto(base+'/prescription-templates')).status()===403,'prescription access does not grant template identity administration');
  await page.goto(base+'/pos');
  const restricted=await page.locator('.add').evaluateAll(buttons=>buttons.filter(button=>Number(JSON.parse(button.dataset.product).restricted)).map(button=>button.disabled));
  check(restricted.length>0 && restricted.every(Boolean),'cashier copy access leaves restricted medicines blocked in point of sale');
  const cashierUrl=await newCopy('RX-FORM-CASHIER-COPY');
  check(await page.locator('input[type=password]').count()===0,'copy entry has no admin-password requirement');
  await page.locator('[name=prescriber]').fill('Cashier copied synthetic prescriber');
  await page.locator('[name=issued]').fill(await page.locator('[name=issued]').getAttribute('max'));
  await page.locator('[data-rx-directions]').first().fill('Cashier copied test text');await page.locator('[name=confirmed]').check();
  await page.locator('#rx-save').click();await page.locator('.paper').waitFor();
  check((await page.locator('.paper').textContent()).includes('Cashier copied test text'),'cashier saves own copy without admin approval');
  check((await page.goto(cashierUrl+'?print=1')).status()===200,'cashier prints own saved copy');
  const nojsUrl=await newCopy('RX-FORM-BROWSER-NOJS');
  const nojsContext=await browser.newContext({javaScriptEnabled:false,storageState:await context.storageState(),viewport:{width:1200,height:900},reducedMotion:'reduce'});
  // Native clicks still execute and the resulting checked state / POST is asserted.
  // Skip animation-frame actionability checks in the deliberately script-disabled context.
  const nojs=await nojsContext.newPage();nojs.setDefaultTimeout(20000);await nojs.goto(nojsUrl);
  await nojs.locator('[name=prescriber]').fill('No JavaScript synthetic prescriber');
  await nojs.locator('[name=issued]').fill(await nojs.locator('[name=issued]').getAttribute('max'));
  await nojs.locator('[name=confirmed]').check({force:true});
  const [invalid]=await Promise.all([nojs.waitForResponse(r=>r.url()===nojsUrl&&r.request().method()==='POST'),nojs.locator('#rx-save').click({force:true})]);
  await nojs.waitForLoadState();check(invalid.status()===422,'ordinary HTML POST validates without JavaScript');
  check(await nojs.locator('[name=prescriber]').inputValue()==='No JavaScript synthetic prescriber','no-JavaScript error preserves previous values');
  check(await nojs.locator('#rx-error-directions').isVisible(),'no-JavaScript direction error visible beside medicine section');
  await nojs.locator('[data-rx-directions]').first().fill('No JavaScript copied test text');await nojs.locator('[name=confirmed]').check({force:true});
  await nojs.locator('#rx-save').click({force:true});await nojs.locator('.paper').waitFor();
  check((await nojs.locator('.paper').textContent()).includes('No JavaScript copied test text'),'no-JavaScript save succeeds');
  await nojsContext.close();
  check(exceptions.length===0,'no JavaScript exceptions: '+exceptions.join('; '));
  console.log('PASS prescription form browser suite complete: '+checks+' checks');
 }catch(error){await page.screenshot({path:'prescription-artifacts/failure.png',fullPage:true}).catch(()=>{});throw error;}
 finally{await browser.close();}
})().catch(error=>{console.error(error);process.exitCode=1;});
