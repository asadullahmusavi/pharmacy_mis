'use strict';
// UI regression checks against the existing isolated, synthetic ui-fixture database only.
const {chromium}=require(process.env.PLAYWRIGHT_MODULE||'playwright');
const assert=require('node:assert/strict'),fs=require('node:fs');
const base='http://127.0.0.1:5000';let checks=0;
const check=(ok,label)=>{assert.ok(ok,label);console.log('PASS '+label);checks++;};
(async()=>{
 const browser=await chromium.launch();
 const context=await browser.newContext({viewport:{width:1440,height:1000},reducedMotion:'reduce'});
 const page=await context.newPage();page.setDefaultTimeout(20000);
 const errors=[];page.on('pageerror',error=>errors.push(error.message));page.on('dialog',dialog=>dialog.accept());
 fs.mkdirSync('prescription-artifacts',{recursive:true});
 const shot=name=>page.screenshot({path:'prescription-artifacts/'+name+'.png',fullPage:true});
 async function login(role){await page.goto(base+'/login');await page.locator('[name=email]').fill('ui.'+role+'@example.test');await page.locator('[name=password]').fill('UI-test-only-2027!');await page.locator('.login button[type=submit]').click();await page.waitForURL(base+'/');}
 async function sale(){await page.goto(base+'/pos');const search=page.getByRole('searchbox',{name:'Search or scan',exact:true});await search.fill('AF-1001');await search.press('Enter');await page.locator('#exact-cash').click();await page.locator('#checkout').click();await page.locator('#confirm-sale').click();await page.waitForURL(/\/sales\/\d+$/);return page.url().split('/').pop();}
 async function copy(){const bill=await sale();await page.goto(base+'/prescriptions/start?bill='+bill);await page.locator('#copy-sale').selectOption(bill);await page.getByRole('button',{name:'Open prescription form',exact:true}).click();await page.locator('[data-rx-enhanced=true]').waitFor();return page.url();}
 async function fill(){await page.locator('[name=prescriber]').fill('Synthetic fixture <text>');await page.locator('[name=issued]').fill(await page.locator('[name=issued]').getAttribute('max'));await page.locator('[data-rx-directions]').first().fill('Synthetic transcription fixture only.\nمتن آزمایشی');}
 try{
  await login('manager');await page.goto(base+'/prescriptions');
  check(await page.getByRole('link',{name:'Create from an existing sale',exact:true}).count()===1,'register has a clear start action');
  // Preserve the existing read-only example/PDF verification without any real patient data.
  await page.goto(base+'/prescriptions/examples');const examples=await page.locator('[data-example] a[href$="/print"]').evaluateAll(nodes=>nodes.map(node=>node.getAttribute('href')));
  check(examples.length===3,'three labelled read-only examples remain available');
  for(const path of examples){
   await page.goto(base+path);await page.evaluate(()=>document.fonts.ready);const text=await page.locator('.document-sheet').textContent();
   check(text.includes('NOT A PRESCRIPTION')&&text.includes('Not issued, approved or endorsed'),'example remains clearly nonclinical');
   check(await page.locator('[data-print]').isVisible(),'example has its print control');
   const key=path.split('/').slice(-2)[0];await page.pdf({path:'prescription-artifacts/'+key+'-sample.pdf',preferCSSPageSize:true,printBackground:true});
  }
  const url=await copy();
  check(await page.locator('[data-entry-version="3"]').count()===1,'simple entry version renders');
  check(/^PAT-RX-\d+$/.test(await page.locator('[name=patient_code]').inputValue()),'visit code is prepared automatically');
  check(!(await page.locator('#rx-settings').evaluate(node=>node.open))&&!(await page.locator('#rx-optional').evaluate(node=>node.open)),'optional groups start collapsed');
  check(await page.locator('[name=prescriber]').isVisible()&&await page.locator('[name=issued]').isVisible()&&await page.locator('[data-rx-directions]').first().isVisible(),'all essential inputs are visible');
  check(await page.locator('[name=issued]').inputValue()===''&&await page.locator('[name=prescriber]').inputValue()==='','prescriber and original date are never invented');
  check(await page.locator('#rx-copy-form .actions button').first().getAttribute('id')==='rx-save-print','save and print is the primary action');
  await shot('simple-prescription-desktop');
  for(const width of [320,390,768]){await page.setViewportSize({width,height:900});check(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1),'simple form fits '+width+'px');await shot('simple-prescription-'+width);}
  await page.setViewportSize({width:1440,height:1000});await page.locator('#rx-save').click();await page.locator('#rx-errors:not([hidden])').waitFor();
  check(await page.locator('#rx-errors li').count()===4,'missing entries are reported together');
  await page.locator('#rx-errors a').filter({hasText:'In step 2'}).click();check(await page.locator('[data-rx-directions]').first().evaluate(node=>node===document.activeElement),'error link focuses medicine input');
  await fill();const original=await page.locator('[data-rx-directions]').first().inputValue();
  await page.locator('#rx-optional>summary').click();await page.locator('[name="clinical[notes]"]').fill('Synthetic note');await page.locator('#rx-optional>summary').click();
  const matcher=/\/prescriptions\/\d+$/;
  await page.route(matcher,route=>route.request().method()==='POST'?route.fulfill({status:422,contentType:'application/json',body:JSON.stringify({errors:{'clinical.notes':['Synthetic validation failure']}})}):route.continue());
  await page.locator('[name=confirmed]').check();await page.locator('#rx-save').click();await page.locator('#rx-error-clinical-notes').waitFor({state:'visible'});
  check(await page.locator('#rx-optional').evaluate(node=>node.open),'server error reveals collapsed optional field');
  check(await page.locator('[name="clinical[notes]"]').inputValue()==='Synthetic note'&&await page.locator('[data-rx-directions]').first().inputValue()===original,'validation retains optional and Unicode entries');
  check(!(await page.locator('[name=confirmed]').isChecked())&&await page.locator('#rx-save').isEnabled(),'failed validation resets confirmation and enables retry');
  await page.unroute(matcher);
  await page.locator('#rx-settings>summary').click();await page.locator('[name=patient_code]').fill('');await page.locator('#rx-settings>summary').click();await page.locator('[name=confirmed]').check();await page.locator('#rx-save').click();
  check(await page.locator('#rx-settings').evaluate(node=>node.open),'invalid code expands prepared settings');
  await page.locator('#rx-use-code').click();check(/^PAT-RX-\d+$/.test(await page.locator('[name=patient_code]').inputValue()),'suggested code can be restored');await page.locator('[name=template_id]').selectOption('');
  await page.route(matcher,route=>route.request().method()==='POST'?route.fulfill({status:503,body:'Synthetic unavailable response'}):route.continue());
  await page.locator('[name=confirmed]').check();await page.locator('#rx-save').click();await page.locator('#rx-errors a[target="_blank"]').waitFor();
  check(await page.locator('[data-rx-directions]').first().inputValue()===original,'uncertain save keeps input and offers status recovery');await page.unroute(matcher);
  let posts=0;page.on('request',request=>{if(request.url()===url&&request.method()==='POST')posts++;});await page.locator('[name=confirmed]').check();
  await page.locator('#rx-copy-form').evaluate(form=>{form.requestSubmit();form.requestSubmit();});await page.locator('.paper').waitFor();
  check(posts===1,'duplicate submit sends only one request');check((await page.locator('.paper').textContent()).includes('Saved and locked'),'saved copy is locked');check(await page.locator('.directions').first().textContent()===original,'saved text is preserved exactly');
  check(await page.evaluate(()=>!JSON.stringify(localStorage).includes('Synthetic transcription')&&!JSON.stringify(sessionStorage).includes('Synthetic transcription')),'patient draft is absent from browser storage');
  await page.goto(base+'/');await page.getByRole('button',{name:'Sign out',exact:true}).click();await page.waitForURL(base+'/login');await login('cashier');
  check((await page.goto(url)).status()===404&&(await page.goto(url+'?print=1')).status()===404,'cashier cannot read or print another staff copy');
  check((await page.goto(base+'/staff')).status()===403&&(await page.goto(base+'/prescription-templates')).status()===403,'clinical access does not grant administration');
  await page.goto(base+'/pos');const restricted=await page.locator('.add').evaluateAll(nodes=>nodes.filter(node=>Number(JSON.parse(node.dataset.product).restricted)).map(node=>node.disabled));check(restricted.length>0&&restricted.every(Boolean),'restricted sales remain blocked for cashier');
  const own=await copy();check((await page.locator('#rx-settings').textContent()).includes('LOCAL-SALE-'),'missing original reference uses explicit internal code');check(await page.locator('input[type=password]').count()===0,'copy entry needs no manager password');
  await fill();await page.locator('#rx-settings>summary').click();await page.locator('[name=template_id]').selectOption('');await page.locator('#rx-optional>summary').click();await page.locator('[name="clinical[patient_name]"]').fill('Synthetic patient');await page.locator('[name="clinical[facility]"]').fill('Synthetic source facility');
  await page.locator('[name=confirmed]').check();await page.locator('#rx-save-print').click();await page.waitForURL(own+'?print=1');const printed=await page.locator('.document-sheet').textContent();
  check(printed.includes('Synthetic patient')&&printed.includes('Synthetic source facility')&&printed.includes('not the dispensing issuer'),'save and print preserves patient and source details without impersonation');
  const nojsUrl=await copy();const plainContext=await browser.newContext({javaScriptEnabled:false,storageState:await context.storageState(),viewport:{width:1200,height:900},reducedMotion:'reduce'});const plain=await plainContext.newPage();await plain.goto(nojsUrl);
  await plain.locator('[name=prescriber]').fill('Synthetic no-JavaScript fixture');await plain.locator('[name=issued]').fill(await plain.locator('[name=issued]').getAttribute('max'));await plain.locator('[name=confirmed]').check();
  const [invalid]=await Promise.all([plain.waitForResponse(response=>response.url()===nojsUrl&&response.request().method()==='POST'),plain.locator('#rx-save').click()]);await plain.waitForLoadState();
  check(invalid.status()===422&&await plain.locator('[name=prescriber]').inputValue()==='Synthetic no-JavaScript fixture','ordinary HTML validation retains entered text');check(await plain.locator('#rx-error-directions').isVisible(),'HTML validation error appears beside medicine inputs');
  await plain.locator('[data-rx-directions]').first().fill('Synthetic plain HTML fixture text');await plain.locator('#rx-optional>summary').click();await plain.locator('[name="clinical[facility]"]').fill('Synthetic source facility');await plain.locator('[name=confirmed]').check();await plain.locator('#rx-save-print').click();await plain.waitForURL(nojsUrl+'?print=1');
  check((await plain.locator('.document-sheet').textContent()).includes('Synthetic source facility'),'no-JavaScript save and print retains optional information');await plainContext.close();
  check(errors.length===0,'no browser exceptions: '+errors.join('; '));console.log('PASS prescription form browser suite complete: '+checks+' checks');
 }catch(error){await shot('failure').catch(()=>{});fs.writeFileSync('prescription-artifacts/failure.txt',String(error.stack));throw error;}finally{await browser.close();}
})().catch(error=>{console.error(error);process.exitCode=1;});
