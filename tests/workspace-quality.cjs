'use strict';
const {chromium}=require(process.env.PLAYWRIGHT_MODULE||'playwright');
const assert=require('node:assert/strict'),fs=require('node:fs');
const base='http://127.0.0.1:5000';let checks=0;
const check=(ok,label)=>{assert.ok(ok,label);console.log('PASS '+label);checks++;};
(async()=>{
 const browser=await chromium.launch();
 const context=await browser.newContext({viewport:{width:1500,height:1000},reducedMotion:'reduce'});
 const page=await context.newPage();page.setDefaultTimeout(20000);
 const errors=[];let leaveWarnings=0;page.on('pageerror',e=>errors.push(e.message));
 page.on('dialog',async dialog=>{if(dialog.type()==='beforeunload'){leaveWarnings++;await dialog.accept();}else await dialog.dismiss();});
 fs.mkdirSync('quality-artifacts',{recursive:true});
 const shot=name=>page.screenshot({path:'quality-artifacts/'+name+'.png',fullPage:false});
 const noOverflow=()=>page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1);
 async function previewReady(){await page.waitForFunction(()=>document.getElementById('rx-preview-panel')?.dataset.stale==='false');await page.frameLocator('#rx-preview-frame').locator('body.rx-ready').waitFor();}
 async function refresh(){const response=page.waitForResponse(r=>r.url()===base+'/prescription-templates/preview'&&r.request().method()==='POST');await page.getByRole('button',{name:'Refresh preview',exact:true}).click();return response;}
 try{
  await page.goto(base+'/login');await page.locator('[name=email]').fill('ui.manager@example.test');await page.locator('[name=password]').fill('UI-test-only-2027!');await page.locator('.login button[type=submit]').click();await page.waitForURL(base+'/');
  check(await page.locator('#navigation').getByRole('link',{name:'Template studio',exact:true}).count()===1,'manager can discover Template studio in navigation');
  await page.goto(base+'/prescription-templates/create?preset=classic');await previewReady();
  const form=page.locator('#rx-template-form');
  await form.locator('[name=name]').fill('Quality pad_%!');await form.locator('[name=name_en]').fill('QUALITY DEMO — NOT A PROVIDER');
  await form.locator('[name=actor_password]').fill('UI-test-only-2027!');
  const response=await refresh();await previewReady();
  check(!response.request().postData().includes('name="actor_password"')&&!response.request().postData().includes('UI-test-only-2027!'),'preview never transmits manager password');
  check(await page.locator('#rx-design-state').textContent()==='Unsaved changes','editor labels unsaved changes');
  check(!(await page.locator('#rx-preview-frame').getAttribute('srcdoc')).includes('UI-test-only-2027!'),'preview does not embed manager password');
  const before=await form.locator('[name=name_en]').inputValue();
  await page.route('**/prescription-templates/preview',route=>route.fulfill({status:419,contentType:'application/json',body:'{"message":"Page expired"}'}));
  await refresh();await page.locator('#rx-preview-recovery').waitFor({state:'visible'});
  check(await form.locator('[name=name_en]').inputValue()===before,'session error preserves template edits');
  check(await page.locator('#rx-preview-stale').isVisible(),'previous preview marked stale after failure');
  await page.unroute('**/prescription-templates/preview');await refresh();await previewReady();
  check(await page.locator('#rx-preview-recovery').isHidden(),'preview refresh recovers session token without clearing edits');
  await page.route('**/prescription-templates/preview',route=>route.fulfill({status:200,contentType:'text/html',body:'<!doctype html><html><body><form>Sign in</form></body></html>'}));
  await refresh();await page.waitForFunction(()=>document.getElementById('rx-preview-error').textContent.includes('did not return a template preview'));
  check(!(await page.locator('#rx-preview-frame').getAttribute('srcdoc')).includes('<form>Sign in</form>'),'login HTML cannot replace a template preview');
  await page.unroute('**/prescription-templates/preview');await refresh();await previewReady();
  await shot('template-editor-desktop');
  await form.locator('[name=identity_confirmed]').check();await form.getByRole('button',{name:'Save template',exact:true}).click();await page.locator('.success-notice').waitFor();
  const templateId=page.url().match(/prescription-templates\/(\d+)/)[1];
  check(Boolean(templateId),'template saves after preview recovery');
  check(leaveWarnings===0,'saving does not trigger unsaved-changes warning');
  await previewReady();await form.locator('[name=name_en]').fill('UNSAVED DEMO');
  await page.goto(base+'/prescription-templates?q=%25');
  check(leaveWarnings===1,'leaving an edited template warns about unsaved changes');
  check(await page.locator('tr[data-template-status]').count()===1,'literal percent search finds saved template');
  await page.goto(base+'/prescription-templates?q=not-a-real-template');
  check(await page.getByRole('heading',{name:'No templates match these filters'}).isVisible(),'template no-results state is actionable');
  await page.goto(base+'/prescription-templates');await shot('template-library-desktop');
  await page.goto(base+'/pos');await page.getByRole('searchbox',{name:'Search or scan',exact:true}).fill('AF-1001');await page.getByRole('searchbox',{name:'Search or scan',exact:true}).press('Enter');
  await page.locator('#include-rx').check();await page.locator('[name=rx]').fill('QUALITY-COPY_%!');await page.locator('#exact-cash').click();await page.locator('#checkout').click();await page.locator('#confirm-sale').click();await page.waitForURL(/\/sales\/\d+$/);
  await page.getByRole('link',{name:'Prepare prescription copy'}).click();const copyUrl=page.url();
  check(await page.locator('[data-rx-step-link]').count()===4,'prescription offers four keyboard-accessible step links');
  check(await page.locator('#rx-readiness-meter').evaluate(el=>el.value)===1,'patient code is suggested without inventing prescriber or date');
  await page.locator('[name=prescriber]').fill('Synthetic prescriber');await page.locator('[name=issued]').fill(await page.locator('[name=issued]').getAttribute('max'));
  const directions=page.locator('[data-rx-directions]').first();await directions.fill('Synthetic UI test text only — not treatment instructions.');
  await page.waitForFunction(()=>document.getElementById('rx-readiness-meter').value===4);
  check(await page.locator('[data-medicine-state]').first().textContent()==='Included on this copy','medicine inclusion is explicit');
  check((await page.locator('[data-character-count]').first().textContent()).includes('/ 1000'),'medicine direction character counter is visible');
  await page.locator('[name=confirmed]').check();await directions.fill('Revised synthetic text only.');
  check(!(await page.locator('[name=confirmed]').isChecked()),'editing directions invalidates prior confirmation');
  await shot('prescription-entry-desktop');
  await page.locator('[name=confirmed]').check();await page.getByRole('button',{name:'Save verified copy',exact:true}).click();await page.getByRole('heading',{name:'Verified dispensing copy',exact:true}).waitFor();
  check(await page.getByRole('link',{name:'Print verified dispensing copy',exact:true}).count()===1,'saved copy exposes verified print action');
  await page.goto(base+'/prescriptions?q=QUALITY-COPY_%25!&status=verified');
  check(await page.locator('tr[data-copy-status=verified]').count()===1,'register finds the saved copy with literal punctuation');
  await shot('prescription-register-desktop');
  for(const width of [320,390,768]){
   await page.setViewportSize({width,height:900});
   for(const [path,label] of [['/prescriptions','register'],['/prescription-templates','library'],['/prescription-templates/'+templateId+'/edit','editor']]){
    await page.goto(base+path);if(label==='editor')await previewReady();
    check(await noOverflow(),label+' fits '+width+'px');await shot(label+'-'+width);
   }
  }
  // Filtering is server-side and remains useful without JavaScript.
  const noJS=await browser.newContext({javaScriptEnabled:false,storageState:await context.storageState()});
  const plain=await noJS.newPage();await plain.goto(base+'/prescriptions?q=QUALITY-COPY_%25!&status=verified');
  check(await plain.locator('tr[data-copy-status=verified]').count()===1,'prescription filtering works without JavaScript');await noJS.close();
  check(errors.length===0,'no browser exceptions: '+errors.join('; '));
  console.log('PASS workspace quality browser suite complete: '+checks+' checks');
 }catch(e){await page.screenshot({path:'quality-artifacts/failure.png',fullPage:true}).catch(()=>{});fs.writeFileSync('quality-artifacts/failure.txt',String(e.stack));throw e;}
 finally{await browser.close();}
})().catch(e=>{console.error(e);process.exitCode=1;});
