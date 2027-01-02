'use strict';
const { chromium }=require(process.env.PLAYWRIGHT_MODULE||'playwright');
const assert=require('node:assert/strict'), fs=require('node:fs');
const base='http://127.0.0.1:5000';let checks=0;
const check=(ok,label)=>{assert.ok(ok,label);console.log('PASS '+label);checks++;};
(async()=>{
 const browser=await chromium.launch();
 const context=await browser.newContext({viewport:{width:1500,height:1100},reducedMotion:'reduce'});
 const page=await context.newPage();page.setDefaultTimeout(20000);
 // These deliberate navigations discard editor drafts after inspecting the preview.
 page.on('dialog',dialog=>dialog.type()==='beforeunload'?dialog.accept():dialog.dismiss());
 const errors=[];page.on('pageerror',e=>errors.push(e.message));fs.mkdirSync('rx-artifacts',{recursive:true});
 async function login(email='ui.manager@example.test'){
  await page.goto(base+'/login');await page.locator('[name=email]').fill(email);
  await page.locator('[name=password]').fill('UI-test-only-2027!');
  await page.locator('.login button[type=submit]').click();await page.waitForURL(base+'/');
 }
 async function ready(){await page.waitForSelector('body.rx-ready');check(await page.locator('[data-layout-error]').count()===0,'pagination ready without clipping warning');}
 async function shot(name){await page.screenshot({path:'rx-artifacts/'+name+'.png',fullPage:false});}
 async function refreshPreview(){
  const response=page.waitForResponse(r=>r.url()===base+'/prescription-templates/preview' && r.request().method()==='POST');
  await page.getByRole('button',{name:'Refresh preview'}).click();return await response;
 }
 try{
  await login();await page.goto(base+'/prescription-templates');
  check(await page.locator('.rx-preset-card').count()===5,'five built-in designs');await shot('template-library');
  await page.getByRole('link',{name:/Classic green/}).click();
  const form=page.locator('#rx-template-form');
  await form.locator('[name=name]').fill('Example bilingual pad');
  await form.locator('[name=name_en]').fill('Example Clinic — DEMO');
  await form.locator('[name=name_fa]').fill('کلینیک نمونه');
  await form.locator('[name=subtitle_en]').fill('Illustrative clinic letterhead\nNot a real provider');
  await form.locator('[name=subtitle_fa]').fill('نمونهٔ طراحی سربرگ\nمشخصات واقعی درج نشده است');
  await form.locator('[name=title_size]').fill('20');await form.locator('[name=is_default]').selectOption('1');
  await page.getByRole('button',{name:'Refresh preview'}).click();
  const preview=page.frameLocator('#rx-preview-frame');
  await preview.locator('body.rx-ready').waitFor();
  check((await preview.locator('h1').allTextContents()).some(t=>t.includes('کلینیک')),'live preview renders Dari');
  const customFont=form.locator('[name=custom_font]');
  check(await customFont.isDisabled(),'custom font inactive for listed fonts');
  check(await customFont.getAttribute('autocomplete')==='off','custom font opts out of unrelated autofill');
  await form.locator('[name=title_font]').selectOption('custom');
  check(await customFont.isEnabled() && await customFont.evaluate(el=>el.required),'heading custom font enables required family');
  await customFont.fill('autofill@example.test');
  check((await refreshPreview()).status()===422,'active custom font rejects an email');
  await page.waitForFunction(()=>document.getElementById('rx-preview-error').textContent.includes('not an email address'));
  await customFont.fill('B Titr');
  check((await refreshPreview()).status()===200,'valid heading custom font previews');
  await preview.locator('body[data-title-font="custom"].rx-ready').waitFor();
  await form.locator('[name=body_font]').selectOption('custom');
  await form.locator('[name=title_font]').selectOption('titr');
  check(await customFont.isEnabled(),'body custom font keeps family enabled');
  check(await customFont.inputValue()==='B Titr','switching slots preserves a custom font draft');
  check((await refreshPreview()).status()===200,'valid body custom font previews');
  await preview.locator('body[data-body-font="custom"].rx-ready').waitFor();
  await form.locator('[name=body_font]').selectOption('titr');
  check(await customFont.isDisabled() && !(await customFont.evaluate(el=>el.required)),'Titr selection disables optional family');
  await customFont.evaluate(el=>{el.value='autofill@example.test';});
  const namedPreview=await refreshPreview();
  check(namedPreview.status()===200 && !namedPreview.request().postData().includes('name="custom_font"'),'unused autofill excluded from successful preview');
  await preview.locator('body[data-title-font="titr"][data-body-font="titr"].rx-ready').waitFor();
  check(await page.locator('#rx-preview-error').isHidden(),'preview recovers after switching away from invalid custom font');
  await form.locator('[name=title_font]').selectOption('vazirmatn');await form.locator('[name=body_font]').selectOption('vazirmatn');
  check((await refreshPreview()).status()===200,'standard preview restored before saving');
  await preview.locator('body[data-title-font="vazirmatn"][data-body-font="vazirmatn"].rx-ready').waitFor();
  await shot('template-editor');
  await form.locator('[name=identity_confirmed]').check();
  await form.locator('[name=actor_password]').fill('UI-test-only-2027!');
  await form.getByRole('button',{name:'Save template',exact:true}).click();await page.waitForSelector('.success-notice');
  const templateId=page.url().match(/prescription-templates\/(\d+)/)[1];check(Boolean(templateId),'template saved');
  check(await customFont.inputValue()==='' && await customFont.isDisabled(),'saved template does not retain unrelated autofill');
  await page.goto(base+'/prescription-templates/'+templateId+'/print');await ready();
  check(await page.locator('#rx-font-warning').isHidden(),'Vazirmatn loaded locally');
  await page.locator('.rx-sheet').screenshot({path:'rx-artifacts/classic-a4-preview.png'});
  await page.pdf({path:'rx-artifacts/classic-a4-preview.pdf',preferCSSPageSize:true,printBackground:true});
  check(await page.locator('.rx-sheet').count()===1,'blank A4 pad is one page');
  await page.goto(base+'/prescription-templates/'+templateId+'/edit');
  await form.locator('[name=paper]').selectOption('a5');await form.locator('[name=title_size]').fill('16');
  await form.locator('[name=body_size]').fill('9');await form.locator('[name=sidebar]').selectOption('right');
  await form.locator('[name=identity_confirmed]').check();await form.locator('[name=actor_password]').fill('UI-test-only-2027!');
  await form.getByRole('button',{name:'Save template',exact:true}).click();await page.waitForSelector('.success-notice');
  await page.goto(base+'/prescription-templates/'+templateId+'/print');await ready();
  await page.locator('.rx-sheet').screenshot({path:'rx-artifacts/classic-a5-preview.png'});
  await page.pdf({path:'rx-artifacts/classic-a5-preview.pdf',preferCSSPageSize:true,printBackground:true});
  check(await page.locator('.rx-sidebar-right').count()===1,'A5 right clinical column');
  await page.goto(base+'/pos');
  await page.getByRole('searchbox',{name:'Search or scan',exact:true}).fill('AF-1001');
  await page.getByRole('searchbox',{name:'Search or scan',exact:true}).press('Enter');
  await page.locator('#include-rx').check();await page.locator('[name=rx]').fill('TEMPLATE-BROWSER-REF');
  await page.locator('#exact-cash').click();await page.locator('#checkout').click();await page.locator('#confirm-sale').click();
  await page.waitForURL(/\/sales\/\d+$/);await page.getByRole('link',{name:'Prepare prescription copy'}).click();const copyUrl=page.url();
  check(await page.locator('[name=template_id]').inputValue()===templateId,'default template preselected');
  await page.locator('[name=patient_code]').fill('DEMO-001');
  await page.locator('[name=prescriber]').fill('Demonstration prescriber — not real');
  await page.locator('[name=issued]').fill(new Date().toISOString().slice(0,10));
  await page.locator('textarea[name^="directions["]').first().fill('Only original text. متن نقل‌شده از نسخهٔ اصلی. '.repeat(15));
  await page.getByText('Optional patient / clinical record — copy from the original',{exact:true}).click();
  await page.locator('[name="clinical[notes]"]').fill('Long note test — no medical instructions. متن آزمایشی. '.repeat(32));
  await page.locator('[name=confirmed]').check();await page.getByRole('button',{name:'Save verified copy'}).click();
  await page.getByRole('link',{name:'Print verified dispensing copy'}).click();await ready();
  check(await page.locator('.rx-sheet').count()>1,'long bilingual content spans numbered pages');
  check(await page.evaluate(()=>[...document.querySelectorAll('#rx-source .rx-text')].map(x=>x.textContent).join('')===[...document.querySelectorAll('#rx-pages .rx-text')].map(x=>x.textContent).join('')),'every original text character preserved');
  await page.pdf({path:'rx-artifacts/multipage-verified-demo.pdf',preferCSSPageSize:true,printBackground:true});
  await page.locator('.rx-sheet').first().screenshot({path:'rx-artifacts/verified-demo-first-page.png'});
  await page.goto(base+'/prescription-templates/'+templateId+'/edit');
  await form.locator('[name=name_en]').fill('Later revised identity');await form.locator('[name=identity_confirmed]').check();
  await form.locator('[name=actor_password]').fill('UI-test-only-2027!');await form.getByRole('button',{name:'Save template',exact:true}).click();await page.waitForSelector('.success-notice');
  await page.goto(copyUrl+'?print=1');await ready();
  const text=await page.locator('#rx-pages').textContent();check(text.includes('Example Clinic — DEMO')&&!text.includes('Later revised identity'),'verified reprint preserves original design');
  for(const width of [390,320]){
   await page.setViewportSize({width,height:850});await page.goto(base+'/prescription-templates/'+templateId+'/edit');
   await preview.locator('body.rx-ready').waitFor();
   check(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1),'editor fits '+width+'px');await shot('editor-'+width);
  }
  await page.setViewportSize({width:1500,height:1100});await page.goto(base+'/prescription-templates/'+templateId+'/edit');
  await form.locator('[name=title_font]').selectOption('titr');await page.getByRole('button',{name:'Refresh preview'}).click();
  await preview.locator('body[data-title-font="titr"].rx-ready').waitFor();
  check(await preview.locator('#rx-font-warning').isVisible(),'missing Titr produces a fallback warning');
  await page.goto(base+'/');await page.getByRole('button',{name:'Sign out',exact:true}).click();await page.waitForURL(base+'/login');
  await login('ui.cashier@example.test');check((await page.goto(base+'/prescription-templates')).status()===403,'cashier denied template editor');
  check(errors.length===0,'no browser exceptions: '+errors.join('; '));
  console.log('PASS prescription template browser suite complete: '+checks+' checks');
 }catch(e){await page.screenshot({path:'rx-artifacts/failure.png',fullPage:true}).catch(()=>{});fs.writeFileSync('rx-artifacts/failure.txt',String(e.stack));throw e;}
 finally{await browser.close();}
})().catch(e=>{console.error(e);process.exitCode=1;});
