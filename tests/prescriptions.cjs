'use strict';
const {chromium}=require(process.env.PLAYWRIGHT_MODULE||'playwright');
const assert=require('node:assert/strict'),fs=require('node:fs');
const base='http://127.0.0.1:5000';let checks=0;
const check=(ok,label)=>{assert.ok(ok,label);console.log('PASS '+label);checks++;};
(async()=>{
 const browser=await chromium.launch();
 const context=await browser.newContext({viewport:{width:1440,height:1000},reducedMotion:'reduce'});
 const page=await context.newPage();page.setDefaultTimeout(20000);
 const exceptions=[];page.on('pageerror',e=>exceptions.push(e.message));page.on('dialog',d=>d.accept());
 fs.mkdirSync('prescription-artifacts',{recursive:true});
 async function login(email){await page.goto(base+'/login');await page.locator('[name=email]').fill(email);await page.locator('[name=password]').fill('UI-test-only-2027!');await page.locator('.login button[type=submit]').click();await page.waitForURL(base+'/');}
 async function newSale(reference=null){
  await page.goto(base+'/pos');const search=page.getByRole('searchbox',{name:'Search or scan',exact:true});await search.fill('AF-1001');await search.press('Enter');
  if(reference){await page.locator('#include-rx').check();await page.locator('[name=rx]').fill(reference);}
  await page.locator('#exact-cash').click();await page.locator('#checkout').click();await page.locator('#confirm-sale').click();await page.waitForURL(/\/sales\/\d+$/);return page.url().split('/').pop();
 }
 async function newCopy(reference){await newSale(reference);await page.getByRole('link',{name:'Prepare prescription copy'}).click();await page.locator('#rx-use-code:not([hidden])').waitFor();return page.url();}
 async function fillRequired(provider='Synthetic test prescriber',text='Copied test text only.\nمتن آزمایشی'){
  await page.locator('[name=prescriber]').fill(provider);await page.locator('[name=issued]').fill(await page.locator('[name=issued]').getAttribute('max'));await page.locator('[data-rx-directions]').first().fill(text);
 }
 try{
  await login('ui.manager@example.test');await page.goto(base+'/prescriptions');
  check(await page.getByRole('link',{name:'Create from an existing sale',exact:true}).count()===1,'register provides an obvious start action');
  await page.getByRole('link',{name:'Barchi examples & sample prints',exact:true}).click();
  check(await page.locator('[data-example]').count()===3,'three source-backed facility examples available');
  for(const key of ['barchi-opd','kateb-hospital','noor-eye-clinic']){
   await page.goto(base+'/prescriptions/examples/'+key+'/print');await page.evaluate(()=>document.fonts.ready);
   const text=await page.locator('.document-sheet').textContent();
   check(text.includes('NOT A PRESCRIPTION')&&text.includes('Not issued, approved or endorsed'),'sample stays clearly nonclinical: '+key);
   check(await page.locator('[data-print]').isVisible(),'working print control: '+key);
   await page.pdf({path:'prescription-artifacts/'+key+'-sample.pdf',preferCSSPageSize:true,printBackground:true});
   await page.locator('.document-sheet').screenshot({path:'prescription-artifacts/'+key+'-sample.png'});
  }
  const url=await newCopy('RX-FORM-BROWSER-ONE');
  check(await page.locator('[data-entry-version="2"]').count()===1,'updated form version renders');
  check(/^PAT-RX-\d+$/.test(await page.locator('[name=patient_code]').inputValue()),'visit code suggested automatically');
  check(await page.locator('#rx-facilities option').count()===3,'Barchi reference suggestions in real entry form');
  await page.locator('#rx-save').click();await page.locator('#rx-errors:not([hidden])').waitFor();
  check(await page.locator('#rx-errors li').count()===4,'all four missing entries reported together');
  await page.locator('#rx-errors a').filter({hasText:'In step 2'}).click();
  check(await page.locator('[data-rx-directions]').first().evaluate(el=>el===document.activeElement),'directions error focuses actual medicine');
  const provider='Synthetic <provider> — نمونه',original='Copied test text only.\nمتن آزمایشی';await fillRequired(provider,original);
  await page.locator('[name=template_id]').selectOption('');await page.locator('#rx-optional summary').click();await page.locator('[name="clinical[notes]"]').fill('Synthetic note');
  await page.locator('[name=prescriber]').fill('');await page.locator('[name=confirmed]').check();await page.locator('#rx-save').click();
  check(await page.locator('#rx-error-prescriber').isVisible(),'missing prescriber explained without erasing optional details');
  check(await page.locator('#rx-error-template_id').isHidden(),'standard print accepts optional clinical fields');
  check(await page.locator('[data-rx-directions]').first().inputValue()===original,'client errors retain directions');
  await page.locator('[name=prescriber]').fill(provider);
  for(const width of [390,320]){
   await page.setViewportSize({width,height:850});check(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1),'form fits '+width+'px');
   await page.screenshot({path:'prescription-artifacts/form-'+width+'.png',fullPage:true});
  }
  await page.setViewportSize({width:1440,height:1000});await page.screenshot({path:'prescription-artifacts/form-desktop.png',fullPage:true});
  const matcher=/\/prescriptions\/\d+$/;
  await page.route(matcher,route=>route.request().method()==='POST'?route.fulfill({status:422,contentType:'application/json',body:JSON.stringify({errors:{issued:['Synthetic server validation error']}})}):route.continue());
  await page.locator('[name=confirmed]').check();await page.locator('#rx-save').click();await page.locator('#rx-errors').getByText('Synthetic server validation error',{exact:true}).waitFor();
  check(await page.locator('[name=prescriber]').inputValue()===provider&&await page.locator('[data-rx-directions]').first().inputValue()===original,'server errors retain Unicode input');
  check(!(await page.locator('[name=confirmed]').isChecked())&&await page.locator('#rx-save').isEnabled(),'invalid save unlocks controls and resets confirmation');
  await page.unroute(matcher);
  await page.route(matcher,route=>route.request().method()==='POST'?route.fulfill({status:503,body:'Synthetic failure'}):route.continue());
  await page.locator('[name=confirmed]').check();await page.locator('#rx-save').click();await page.locator('#rx-errors a[target="_blank"]').waitFor();
  check(await page.locator('[data-rx-directions]').first().inputValue()===original,'uncertain save retains entries and provides recovery link');await page.unroute(matcher);
  let posts=0;page.on('request',r=>{if(r.url()===url&&r.method()==='POST')posts++;});await page.locator('[name=confirmed]').check();
  await page.locator('#rx-copy-form').evaluate(f=>{f.requestSubmit();f.requestSubmit();});await page.locator('.paper').waitFor();
  check(posts===1,'double submit sends one save request');check((await page.locator('.paper').textContent()).includes('Saved and locked'),'clear saved state');
  check(await page.locator('.directions').first().textContent()===original,'saved original text unchanged');
  check(await page.evaluate(()=>!JSON.stringify(localStorage).includes('Copied test text')&&!JSON.stringify(sessionStorage).includes('Copied test text')),'clinical text absent from browser storage');
  await page.goto(base+'/');await page.getByRole('button',{name:'Sign out',exact:true}).click();await page.waitForURL(base+'/login');await login('ui.cashier@example.test');
  check(await page.locator('nav a[href="/prescriptions"]').count()===1,'cashier sees prescription navigation');
  check((await page.goto(url)).status()===404,'cashier cannot read another staff copy');check((await page.goto(url+'?print=1')).status()===404,'cashier cannot print another staff copy');
  check((await page.goto(base+'/staff')).status()===403,'clinical access grants no staff administration');check((await page.goto(base+'/prescription-templates')).status()===403,'clinical access grants no template identity administration');
  await page.goto(base+'/pos');const restricted=await page.locator('.add').evaluateAll(buttons=>buttons.filter(b=>Number(JSON.parse(b.dataset.product).restricted)).map(b=>b.disabled));
  check(restricted.length>0&&restricted.every(Boolean),'restricted medicines still blocked for cashier');
  const bill=await newSale();await page.goto(base+'/prescriptions/start?bill='+bill);await page.locator('#copy-sale').selectOption(bill);
  await page.getByRole('button',{name:'Continue to patient & medicines',exact:true}).click();await page.locator('#rx-copy-form').waitFor();const attached=page.url();
  check((await page.locator('.rx-intro').textContent()).includes('LOCAL-SALE-'),'existing sale gets internal reference when original number is unavailable');
  check(await page.locator('input[type=password]').count()===0,'entry requires no admin password');
  await fillRequired('Synthetic cashier prescriber','Synthetic standard print text');await page.locator('[name=template_id]').selectOption('');
  await page.locator('[name="clinical[patient_name]"]').fill('Sample patient — not real');await page.locator('[name="clinical[facility]"]').fill('Barchi National 100-Bed Hospital');
  await page.locator('[name=confirmed]').check();await page.locator('#rx-save-print').click();await page.waitForURL(attached+'?print=1');
  const standard=await page.locator('.document-sheet').textContent();
  check(standard.includes('Sample patient — not real')&&standard.includes('Barchi National 100-Bed Hospital')&&standard.includes('Synthetic standard print text'),'cashier save-and-print includes patient, source facility and directions in standard layout');
  check(standard.includes('not the dispensing issuer'),'source hospital is not impersonated as dispensing issuer');
  const nojsUrl=await newCopy('RX-FORM-BROWSER-NOJS');
  const nojsContext=await browser.newContext({javaScriptEnabled:false,storageState:await context.storageState(),viewport:{width:1200,height:900},reducedMotion:'reduce'});
  const nojs=await nojsContext.newPage();nojs.setDefaultTimeout(20000);await nojs.goto(nojsUrl);
  await nojs.locator('[name=prescriber]').fill('No JavaScript synthetic prescriber');await nojs.locator('[name=issued]').fill(await nojs.locator('[name=issued]').getAttribute('max'));
  await nojs.locator('[name=confirmed]').check({force:true});
  const [invalid]=await Promise.all([nojs.waitForResponse(r=>r.url()===nojsUrl&&r.request().method()==='POST'),nojs.locator('#rx-save').click({force:true})]);await nojs.waitForLoadState();
  check(invalid.status()===422,'ordinary HTML POST validates without JavaScript');check(await nojs.locator('[name=prescriber]').inputValue()==='No JavaScript synthetic prescriber','no-JavaScript error retains input');
  check(await nojs.locator('#rx-error-directions').isVisible(),'no-JavaScript error is next to medicines');
  await nojs.locator('[data-rx-directions]').first().fill('No JavaScript copied test text');await nojs.locator('[name="clinical[facility]"]').fill('Kateb Curative Hospital');
  await nojs.locator('[name=confirmed]').check({force:true});await nojs.locator('#rx-save-print').click({force:true});await nojs.waitForURL(nojsUrl+'?print=1');
  check((await nojs.locator('.document-sheet').textContent()).includes('Kateb Curative Hospital'),'no-JavaScript save-and-print includes optional source facility');await nojsContext.close();
  check(exceptions.length===0,'no browser exceptions: '+exceptions.join('; '));
  console.log('PASS prescription form browser suite complete: '+checks+' checks');
 }catch(error){await page.screenshot({path:'prescription-artifacts/failure.png',fullPage:true}).catch(()=>{});throw error;}
 finally{await browser.close();}
})().catch(error=>{console.error(error);process.exitCode=1;});
