'use strict';
const {chromium}=require(process.env.PLAYWRIGHT_MODULE||'playwright');
const assert=require('node:assert/strict'),fs=require('node:fs');
const {studioDriver}=require('./studio-driver.cjs');
const base='http://127.0.0.1:5000';let checks=0;
const check=(ok,label)=>{assert.ok(ok,label);console.log('PASS '+label);checks++;};
(async()=>{
 const browser=await chromium.launch();
 const context=await browser.newContext({viewport:{width:1500,height:1000},reducedMotion:'reduce'});
 const page=await context.newPage();page.setDefaultTimeout(20000);const ui=studioDriver(page);
 const errors=[];let leaveWarnings=0,previewRequests=0;
 page.on('pageerror',error=>errors.push(error.message));
 page.on('request',r=>{if(r.url()===base+'/prescription-templates/preview')previewRequests++;});
 page.on('dialog',async dialog=>{if(dialog.type()==='beforeunload'){leaveWarnings++;await dialog.accept();}else await dialog.dismiss();});
 fs.mkdirSync('quality-artifacts',{recursive:true});
 const shot=name=>page.screenshot({path:'quality-artifacts/'+name+'.png',fullPage:false});
 const noOverflow=()=>page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1);
 async function previewReady(){await page.waitForFunction(()=>document.getElementById('rx-preview-panel')?.dataset.stale==='false');await page.frameLocator('#rx-preview-frame').locator('body.rx-ready').waitFor();}
 try{
  await page.goto(base+'/login');await page.locator('[name=email]').fill('ui.manager@example.test');await page.locator('[name=password]').fill('UI-test-only-2027!');await page.locator('.login button[type=submit]').click();await page.waitForURL(base+'/');
  check(await page.locator('#navigation').getByRole('link',{name:'Template studio',exact:true}).count()===1,'manager can discover Template studio');
  await page.goto(base+'/prescription-templates/create?preset=classic');await page.locator('[data-studio-enhanced=true]').waitFor();
  await page.waitForTimeout(900);
  check(previewRequests===0&&await page.locator('iframe').count()===0,'initial editor loads zero preview requests and zero iframes');
  check(await page.locator('.studio-extra[open]').count()===0,'advanced settings are collapsed by default');
  await shot('lightweight-editor-desktop');
  await ui.fill('name','Quality pad_%!');await ui.fill('name_en','QUALITY DEMO — NOT A PROVIDER');
  await ui.form.locator('[name=name_fa]').pressSequentially('نمونه',{delay:25});await page.waitForTimeout(900);
  check(previewRequests===0&&await page.locator('iframe').count()===0,'typing never requests or builds a print preview');
  await ui.fill('actor_password','UI-test-only-2027!');
  const response=await ui.preview();await previewReady();
  check(previewRequests===1,'one explicit click requests one preview');
  check(!response.request().postData().includes('name="actor_password"')&&!response.request().postData().includes('UI-test-only-2027!'),'preview never sends manager password');
  check(!(await page.locator('#rx-preview-frame').getAttribute('srcdoc')).includes('UI-test-only-2027!'),'password absent from preview document');
  check(await page.locator('#rx-design-state').textContent()==='Unsaved changes','preview does not mark changes saved');
  await shot('on-demand-preview-desktop');await page.keyboard.press('Escape');
  await page.locator('#rx-preview-dialog').waitFor({state:'hidden'});await page.locator('#rx-preview-frame').waitFor({state:'detached'});
  check(await page.locator('iframe').count()===0,'Escape destroys the preview browsing context');
  check(await page.locator('#rx-preview-button').evaluate(node=>node===document.activeElement),'closing preview restores keyboard focus');
  const before=await ui.form.locator('[name=name_en]').inputValue();
  await page.route('**/prescription-templates/preview',route=>route.fulfill({status:419,contentType:'application/json',body:'{"message":"Page expired"}'}));
  await ui.preview();await page.locator('#rx-preview-recovery').waitFor({state:'visible'});
  check(await ui.form.locator('[name=name_en]').inputValue()===before,'session failure preserves the draft');
  check(await page.locator('iframe').count()===0,'failed preview leaves no stale print document running');
  await page.unroute('**/prescription-templates/preview');await ui.preview();await previewReady();
  check(await page.locator('#rx-preview-recovery').isHidden(),'session token recovery keeps the draft and recovers preview');
  await page.route('**/prescription-templates/preview',route=>route.fulfill({status:200,contentType:'text/html',body:'<!doctype html><html><body>Sign in</body></html>'}));
  await ui.preview();await page.waitForFunction(()=>document.getElementById('rx-preview-error').textContent.includes('did not return a template preview'));
  check(await page.locator('iframe').count()===0,'login/error HTML cannot be mounted as a print preview');
  await page.unroute('**/prescription-templates/preview');await ui.close();
  // Closing while a response is pending must not re-create a hidden expensive document.
  let release,started;const gate=new Promise(resolve=>{release=resolve;});const received=new Promise(resolve=>{started=resolve;});
  await page.route('**/prescription-templates/preview',async route=>{const result=await route.fetch();started();await gate;await route.fulfill({response:result}).catch(()=>{});});
  await page.locator('#rx-preview-button').click();await received;
  await ui.close();release();await page.waitForTimeout(150);
  check(await page.locator('iframe').count()===0&&!(await page.locator('#rx-preview-dialog').evaluate(node=>node.open)),'late response cannot reopen a closed preview');
  await page.unroute('**/prescription-templates/preview');
  // Client validity inside a collapsed group is recoverable, not an unfocusable-control failure.
  await ui.fill('title_size','');await page.locator('#studio-fonts>summary').click();
  await ui.check('identity_confirmed');await ui.save();
  check(await page.locator('#studio-fonts').evaluate(node=>node.open),'invalid hidden setting automatically expands');
  check(await ui.form.locator('[name=title_size]').evaluate(node=>node===document.activeElement),'invalid setting receives keyboard focus');
  await ui.fill('title_size','20');await ui.check('identity_confirmed');await ui.save();await page.locator('.success-notice').waitFor();
  const templateId=page.url().match(/prescription-templates\/(\d+)/)[1];
  check(Boolean(templateId)&&leaveWarnings===0,'save succeeds without an unsaved-changes warning');
  check(await page.locator('iframe').count()===0,'saved editor does not immediately rebuild a preview');
  await ui.fill('name_en','UNSAVED DEMO');await page.goto(base+'/prescription-templates?q=%25');
  check(leaveWarnings===1,'leaving a changed design warns before discarding it');
  check(await page.locator('tr[data-template-status]').count()===1,'literal percent search finds the saved template');
  await page.goto(base+'/prescription-templates?q=not-a-real-template');
  check(await page.getByRole('heading',{name:'No templates match these filters'}).isVisible(),'template search has an actionable empty state');
  await page.goto(base+'/prescription-templates');await shot('compact-library-desktop');
  await page.goto(base+'/pos');await page.getByRole('searchbox',{name:'Search or scan',exact:true}).fill('AF-1001');await page.getByRole('searchbox',{name:'Search or scan',exact:true}).press('Enter');
  await page.locator('#include-rx').check();await page.locator('[name=rx]').fill('QUALITY-COPY_%!');await page.locator('#exact-cash').click();await page.locator('#checkout').click();await page.locator('#confirm-sale').click();await page.waitForURL(/\/sales\/\d+$/);
  await page.getByRole('link',{name:'Prepare prescription copy'}).click();await page.locator('[data-rx-enhanced=true]').waitFor();
  check(await page.locator('[data-rx-step-link]').count()===0,'simple prescription removes unnecessary step navigation');
  check(/^PAT-RX-\d+$/.test(await page.locator('[name=patient_code]').inputValue())&&await page.locator('[name=issued]').inputValue()==='','code is automatic but original date is never guessed');
  await page.locator('[name=prescriber]').fill('Synthetic prescriber');await page.locator('[name=issued]').fill(await page.locator('[name=issued]').getAttribute('max'));
  const directions=page.locator('[data-rx-directions]').first();await directions.fill('Synthetic test text only — not medical instructions.');
  await page.waitForFunction(()=>document.getElementById('rx-progress').dataset.ready==='true');
  check(await page.locator('[data-medicine-state]').first().textContent()==='Included on this copy','medicine inclusion remains explicit');
  check((await page.locator('[data-character-count]').first().textContent()).includes('/ 1000'),'direction character count remains visible');
  await page.locator('[name=confirmed]').check();await directions.fill('Revised synthetic text only.');
  check(!(await page.locator('[name=confirmed]').isChecked()),'editing directions clears prior verification');
  check(await page.locator('#rx-review-content').textContent()==='','closed review is not rebuilt on every keystroke');
  await page.locator('#rx-review>summary').click();
  await page.waitForFunction(()=>document.getElementById('rx-review-content').textContent.includes('Revised synthetic text only.'));
  check((await page.locator('#rx-review-content').textContent()).includes('Revised synthetic text only.'),'opening review renders the current entries');
  await shot('simple-prescription-desktop');
  await page.locator('[name=confirmed]').check();await page.getByRole('button',{name:'Save copy',exact:true}).click();await page.getByRole('heading',{name:'Verified dispensing copy',exact:true}).waitFor();
  check(await page.getByRole('link',{name:'Print verified dispensing copy',exact:true}).count()===1,'verified copy still has a print action');
  await page.goto(base+'/prescriptions?q=QUALITY-COPY_%25!&status=verified');check(await page.locator('tr[data-copy-status=verified]').count()===1,'register finds the verified copy with literal punctuation');
  for(const width of [320,390,768]){
   await page.setViewportSize({width,height:900});
   for(const [path,label] of [['/prescriptions','register'],['/prescription-templates','library'],['/prescription-templates/'+templateId+'/edit','editor']]){
    await page.goto(base+path);if(label==='editor')await page.locator('[data-studio-enhanced=true]').waitFor();
    check(await noOverflow(),label+' fits '+width+'px');await shot(label+'-'+width);
   }
   await ui.preview();await previewReady();
   check(await page.locator('#rx-preview-dialog').evaluate(node=>{const r=node.getBoundingClientRect();return r.width<=innerWidth&&r.height<=innerHeight;}),'preview is bounded at '+width+'px');await shot('preview-'+width);await ui.close();
  }
  const noJS=await browser.newContext({javaScriptEnabled:false,storageState:await context.storageState(),reducedMotion:'reduce'});
  const plain=await noJS.newPage();await plain.goto(base+'/prescriptions?q=QUALITY-COPY_%25!&status=verified');check(await plain.locator('tr[data-copy-status=verified]').count()===1,'prescription filtering works without JavaScript');
  await plain.goto(base+'/prescription-templates/create?preset=classic');
  check(await plain.locator('iframe').count()===0&&await plain.locator('#rx-preview-button').isHidden(),'no-JavaScript editor has no dead preview control');
  await plain.locator('[name=name]').fill('NoJS quality template');await plain.locator('[name=name_en]').fill('Synthetic NoJS clinic');
  await plain.locator('#studio-options>summary').click();await plain.locator('#studio-fonts>summary').click();await plain.locator('[name=title_size]').fill('99');await plain.locator('#studio-fonts>summary').click();
  await plain.locator('[name=actor_password]').fill('UI-test-only-2027!');await plain.locator('[name=identity_confirmed]').check();
  await plain.getByRole('button',{name:'Save template',exact:true}).click();await plain.locator('#form-errors').waitFor();
  check(await plain.locator('#studio-fonts').evaluate(node=>node.open),'no-JavaScript validation reveals advanced errors');
  check(await plain.locator('[name=name]').inputValue()==='NoJS quality template'&&await plain.locator('[name=actor_password]').inputValue()==='','server preserves the design but never reflashes a password');
  await plain.locator('[name=title_size]').fill('20');await plain.locator('[name=actor_password]').fill('UI-test-only-2027!');await plain.locator('[name=identity_confirmed]').check();
  await plain.getByRole('button',{name:'Save template',exact:true}).click();await plain.locator('.success-notice').waitFor();
  check(/prescription-templates\/\d+\/edit/.test(plain.url()),'template saves without JavaScript or a preview');await noJS.close();
  check(errors.length===0,'no browser exceptions: '+errors.join('; '));
  console.log('PASS workspace quality browser suite complete: '+checks+' checks');
 }catch(error){await page.screenshot({path:'quality-artifacts/failure.png',fullPage:true}).catch(()=>{});fs.writeFileSync('quality-artifacts/failure.txt',String(error.stack));throw error;}
 finally{await browser.close();}
})().catch(error=>{console.error(error);process.exitCode=1;});
