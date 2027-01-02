'use strict';
const {chromium}=require(process.env.PLAYWRIGHT_MODULE||'playwright');
const {studioDriver}=require('./studio-driver.cjs');
const assert=require('node:assert/strict'),fs=require('node:fs');
(async()=>{
 const browser=await chromium.launch(),context=await browser.newContext({viewport:{width:1500,height:1000},reducedMotion:'reduce'}),page=await context.newPage();
 page.setDefaultTimeout(20000);page.on('dialog',d=>d.accept());const errors=[],requests=[];let checks=0;
 page.on('pageerror',e=>errors.push(e.message));page.on('request',r=>requests.push(r.url()));const ui=studioDriver(page);
 const check=(ok,label)=>{assert.ok(ok,label);checks++;console.log('PASS '+label);};fs.mkdirSync('font-artifacts',{recursive:true});
 const shot=name=>page.screenshot({path:'font-artifacts/'+name+'.png',fullPage:false});
 try{
  await page.goto('http://127.0.0.1:5000/login');await page.locator('[name=email]').fill('ui.manager@example.test');await page.locator('[name=password]').fill('UI-test-only-2027!');await page.locator('.login button[type=submit]').click();await page.waitForURL('http://127.0.0.1:5000/');
  await page.goto('http://127.0.0.1:5000/prescription-templates/create?preset=classic');await page.locator('[data-live-ready=true]').waitFor();
  await ui.fill('name','Local fonts fixture');await ui.fill('name_en','Synthetic clinic');await ui.fill('name_fa','کلینیک نمونه');
  await page.waitForFunction(()=>document.querySelector('[data-live-text=name_fa]').textContent==='کلینیک نمونه');
  check(await page.locator('[data-live-text=name_en]').textContent()==='Synthetic clinic','clinic identity updates live');
  for(const [key,family] of [['vazirmatn','RxVazirmatn'],['lalezar','RxLalezar'],['titr_web','RxTitrWeb']]){
   await ui.select('title_font',key);await ui.select('body_font',key);
   await page.waitForFunction(k=>document.getElementById('studio-live-page').dataset.titleFont===k&&document.getElementById('studio-live-panel').dataset.fontsReady==='true',key);
   check(await page.evaluate(async family=>(await document.fonts.load('400 18px '+family,'نام کلینیک')).some(face=>face.status==='loaded'),family),key+' downloads and renders an actual app font');
   check(await page.locator('#live-font-sample').evaluate((node,f)=>getComputedStyle(node).fontFamily.includes(f),family),key+' is applied to live sample');await shot('live-'+key);
   const response=await ui.preview();check(response.status()===200,key+' full print response succeeds');
   await page.frameLocator('#rx-preview-frame').locator('body.rx-ready').waitFor();
   check(await page.frameLocator('#rx-preview-frame').locator('#rx-font-warning').isHidden(),key+' prints without substitution');await ui.close();
  }
  const before=requests.filter(url=>url.endsWith('/prescription-templates/preview')).length;
  await ui.fill('name_fa','ویرایش زنده');await ui.select('preset','clinic');await ui.select('paper','a5');
  await page.waitForFunction(()=>document.getElementById('studio-live-page').dataset.layout==='stacked');
  check(await page.locator('[data-live-text=name_fa]').textContent()==='ویرایش زنده','text and preset update without reloading');
  await ui.fill('accent','#335577');await ui.select('sidebar','none');
  await page.waitForFunction(()=>document.getElementById('studio-live-page').dataset.sidebar==='none');
  check(await page.locator('#studio-live-page').evaluate(node=>getComputedStyle(node).getPropertyValue('--live-accent').trim())==='#335577','colour updates live');
  check(await page.locator('.live-clinical').isHidden(),'clinical column updates live');
  await ui.fill('watermark_text','<img src=x>');await ui.fill('watermark_opacity','8');
  await page.waitForFunction(()=>document.querySelector('[data-live-text=watermark_text]').textContent==='<img src=x>');
  check(await page.locator('[data-live-text=watermark_text] img').count()===0,'user text is not interpreted as HTML');
  await page.waitForTimeout(900);
  check(requests.filter(url=>url.endsWith('/prescription-templates/preview')).length===before,'live edits send zero full-preview requests');
  check(requests.filter(url=>/\.(woff2?|ttf)(\?|$)/.test(url)).every(url=>new URL(url).origin==='http://127.0.0.1:5000'),'all browser font requests are same-origin');
  await ui.select('title_font','lalezar');await ui.select('body_font','vazirmatn');
  await ui.check('identity_confirmed');await ui.fill('actor_password','UI-test-only-2027!');await ui.save();await page.locator('.success-notice').waitFor();
  check(await ui.form.locator('[name=title_font]').inputValue()==='lalezar','saved design retains app-font choice');
  for(const width of [320,390,768]){await page.setViewportSize({width,height:900});await page.waitForTimeout(100);check(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1),'live editor fits '+width+'px');await shot('live-editor-'+width);}
  await page.setViewportSize({width:1500,height:1000});await shot('live-editor-final');
  check(errors.length===0,'no browser exceptions: '+errors.join('; '));console.log('PASS font and live design browser suite complete: '+checks+' checks');
 }catch(e){await shot('failure').catch(()=>{});fs.writeFileSync('font-artifacts/failure.txt',String(e.stack));throw e;}finally{await browser.close();}
})().catch(e=>{console.error(e);process.exitCode=1;});
