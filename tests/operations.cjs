'use strict';
const {chromium} = require(process.env.PLAYWRIGHT_MODULE || 'playwright');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const base='http://127.0.0.1:5000'; let count=0;
const check=(ok,label)=>{assert.ok(ok,label);count++;console.log('PASS '+label);};
(async()=>{
    const browser=await chromium.launch();
    const context=await browser.newContext({viewport:{width:1440,height:1000},reducedMotion:'reduce'});
    const page=await context.newPage(); page.setDefaultTimeout(15000);
    const errors=[];page.on('pageerror',e=>errors.push(e.message));
    async function visit(path){const res=await page.goto(base+path,{waitUntil:'networkidle'});check(res.status()===200,'HTTP 200 '+path);return res;}
    async function post(path,data){const csrf=await page.locator('meta[name=csrf-token]').getAttribute('content');return context.request.post(base+path,{data:{_token:csrf,...data},headers:{Accept:'application/json'},maxRedirects:0});}
    try{
        await visit('/login');await page.locator('[name=email]').fill('ui.manager@example.test');await page.locator('[name=password]').fill('UI-test-only-2027!');await page.locator('.login button[type=submit]').click();await page.waitForURL(base+'/');
        check((await post('/shelves',{code:'B-02',name:'Browser test shelf',is_active:1})).status()===302,'manager creates shelf');
        await visit('/inventory/1/manage');
        await page.locator('form[action$="/metadata"] [name=generic_name]').fill('Acetaminophen');
        await page.locator('form[action$="/metadata"] [name=shelf_id]').selectOption({label:'B-02 · Browser test shelf'});
        await page.getByRole('button',{name:'Save drug details',exact:true}).click();await page.waitForSelector('.success-notice');
        check((await post('/inventory/1/barcodes',{code:'4006381333931',kind:'gtin',confirm_unit:1})).status()===302,'register EAN with sale-unit confirmation');
        check((await post('/inventory/2/barcodes',{code:'4006381333931',kind:'gtin',confirm_unit:1})).status()===422,'duplicate barcode mapping rejected by HTTP');
        await page.keyboard.press('Control+k');await page.locator('#find[open]').waitFor();
        await page.locator('#find input').fill('Acetaminophen');await page.locator('#drug-matches a').first().waitFor();
        check((await page.locator('#drug-matches').textContent()).includes('B-02'),'global search includes generic name and shelf');
        await page.screenshot({path:'ui-artifacts/operations-search.png',fullPage:false});
        await page.locator('#drug-matches a').first().click();await page.waitForURL(/\/pos\?product=1/);
        check(await page.locator('#lines input[type=number]').count()===0,'global search opens drug without adding a sale');
        const search=page.getByRole('searchbox',{name:'Search or scan',exact:true});
        await search.fill('4006381333932');await search.press('Enter');await page.waitForFunction(()=>document.querySelector('#cart-message').textContent.includes('check digit'));
        check(await page.locator('#lines input[type=number]').count()===0,'bad scan cannot add medicine');
        await search.fill('4006381333931');await search.press('Enter');await page.waitForSelector('#lines input[type=number]');
        check(await page.locator('#lines input[type=number]').inputValue()==='1','keyboard scanner resolves registered EAN');
        check((await page.locator('#lines').textContent()).includes('Pick lot'),'scanned picking details are displayed');
        await page.screenshot({path:'ui-artifacts/operations-scanning.png',fullPage:false});
        await search.fill('4006381333931');await search.press('Enter');await page.waitForFunction(()=>document.querySelector('#lines input[type=number]').value==='2');
        check(await page.locator('#lines [name$="[scan]"]').inputValue()==='4006381333931','repeat scan increments one line and preserves identifier');
        await page.locator('#exact-cash').click();await page.locator('#checkout').click();await page.locator('#confirm-sale').click();await page.waitForURL(/\/sales\/\d+$/);
        check(page.url().includes('/sales/'),'scanned sale posts through normal confirmed checkout');
        await visit('/pos');await page.evaluate(()=>{Object.defineProperty(window,'BarcodeDetector',{value:undefined,configurable:true});});
        await page.getByRole('button',{name:'Camera / image scan',exact:true}).click();await page.locator('#start-camera').click();await page.waitForFunction(()=>document.querySelector('#scan-status').textContent.includes('not supported'));
        check((await page.locator('#scan-status').textContent()).includes('USB/Bluetooth scanner'),'unsupported camera offers a concrete fallback');
        check(await page.locator('#scan-camera').isVisible(),'unsupported camera leaves a usable scanner dialog');
        await page.locator('#scan-camera [data-close]').first().click();
        for(const width of [1440,768,390,320]){
            await page.setViewportSize({width,height:900});
            for(const path of ['/inventory/1/manage','/shelves','/stock-losses','/drug-recovery','/roles','/staff','/attendance']){
                await visit(path);check(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1),'no page overflow '+width+' '+path);
                if(width===1440 && ['/shelves','/stock-losses','/roles','/staff'].includes(path))await page.screenshot({path:'ui-artifacts/operations-'+path.slice(1)+'.png',fullPage:true});
            }
        }
        await page.setViewportSize({width:1440,height:1000});await visit('/roles');
        await page.locator('[name=name]').fill('Browser cashier role');
        await page.locator('[name="permissions[]"][value="sales.create"]').check();
        check(await page.locator('[name="permissions[]"][value="inventory.view"]').isChecked(),'permission editor automatically includes prerequisites');
        await page.locator('[name="permissions[]"][value="attendance.self"]').check();
        await page.locator('[name=actor_password]').fill('UI-test-only-2027!');
        await page.getByRole('button',{name:'Review permission role',exact:true}).click();await page.locator('#ops-confirm[open]').waitFor();
        await page.locator('#ops-confirm-post').click();await page.waitForSelector('.success-notice');
        check((await page.locator('main').textContent()).includes('Browser cashier role'),'role saved after explicit confirmation');
        await visit('/inventory');
        check((await post('/inventory',{sku:'BROWSER-DUMMY',name:'Browser unused dummy',unit:'Test unit',price:1,minimum:0,restricted:0})).status()===302,'create unused dummy drug');
        await visit('/drug-recovery?state=unused&q=BROWSER-DUMMY');
        await page.getByRole('link',{name:'Manage drug',exact:true}).click();
        const life=page.locator('form[action$="/lifecycle"]');
        await life.locator('[name=operation]').selectOption('delete');await life.locator('[name=confirm_sku]').fill('BROWSER-DUMMY');await life.locator('[name=reason]').fill('Remove unused browser fixture');await life.locator('[name=actor_password]').fill('UI-test-only-2027!');
        await life.getByRole('button',{name:'Review record action'}).click();await page.locator('#ops-confirm[open]').waitFor();
        await page.locator('#ops-confirm [data-close]').click();check(await life.locator('[name=confirm_sku]').inputValue()==='BROWSER-DUMMY','cancel deletion preserves inputs without deleting');
        await life.getByRole('button',{name:'Review record action'}).click();await page.locator('#ops-confirm-post').click();await page.waitForURL(base+'/drug-recovery');
        check((await page.locator('.success-notice').textContent()).includes('completed'),'unused drug deletion completes after confirmation');
        await visit('/attendance');await page.getByRole('button',{name:'Clock in',exact:true}).click();await page.waitForSelector('.success-notice');
        await page.getByRole('button',{name:'Clock out',exact:true}).click();await page.waitForSelector('.success-notice');check(await page.getByRole('button',{name:'Clock in',exact:true}).isDisabled(),'completed daily shift cannot be accidentally reopened');
        const noJs=await browser.newContext({javaScriptEnabled:false,storageState:await context.storageState(),viewport:{width:390,height:844},reducedMotion:'reduce'});
        const plain=await noJs.newPage();await plain.goto(base+'/drug-recovery');await plain.locator('[name=state]').selectOption('unused');await plain.getByRole('button',{name:'Apply lifecycle filter'}).click();await plain.waitForURL(/state=unused/);check(true,'lifecycle filters work without JavaScript');await noJs.close();
        await page.getByRole('button',{name:'Sign out',exact:true}).click();await page.waitForURL(base+'/login');
        await page.locator('[name=email]').fill('ui.cashier@example.test');await page.locator('[name=password]').fill('UI-test-only-2027!');await page.locator('.login button[type=submit]').click();await page.waitForURL(base+'/');
        check(await page.locator('#navigation a[href="/roles"]').count()===0,'cashier has no role administration link');
        check((await context.request.get(base+'/roles')).status()===403,'cashier direct role URL denied');
        check((await context.request.get(base+'/drug-recovery')).status()===403,'cashier direct deletion URL denied');
        check((await post('/inventory/1/lifecycle',{operation:'delete',confirm_sku:'AF-1001',reason:'Forged request',actor_password:'UI-test-only-2027!'})).status()===403,'forged cashier deletion POST denied');
        check((await context.request.get(base+'/catalog/search?q=AF-1001')).status()===200,'cashier inventory search allowed');
        await visit('/attendance');check(!(await page.locator('main').textContent()).includes('UI Manager'),'cashier attendance excludes manager records');
        check(errors.length===0,'no operations browser exceptions: '+errors.join('; '));
        console.log('PASS pharmacy operations browser complete: '+count+' checks');
    }catch(error){await page.screenshot({path:'ui-artifacts/operations-failure.png',fullPage:true}).catch(()=>{});fs.writeFileSync('ui-artifacts/operations-failure.txt',String(error.stack));throw error;}
    finally{await browser.close();}
})().catch(error=>{console.error(error);process.exitCode=1;});
