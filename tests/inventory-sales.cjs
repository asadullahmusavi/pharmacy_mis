'use strict';
const { chromium } = require(process.env.PLAYWRIGHT_MODULE || 'playwright');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const base = 'http://127.0.0.1:5000';
let checks = 0;
const check = (condition,label) => {assert.ok(condition,label); checks++; console.log('PASS ' + label);};
(async () => {
    const browser = await chromium.launch();
    const context = await browser.newContext({viewport:{width:1440,height:1000},reducedMotion:'reduce'});
    const page = await context.newPage();
    page.setDefaultTimeout(15000);
    const errors = [];
    page.on('pageerror',error=>errors.push(error.message));
    try {
        await page.goto(base + '/login');
        await page.locator('[name=email]').fill('ui.manager@example.test');
        await page.locator('[name=password]').fill('UI-test-only-2027!');
        await page.locator('.login button[type=submit]').click();
        await page.waitForURL(base + '/');
        const overview=await page.goto(base+'/',{waitUntil:'networkidle'});
        check(overview.status()===200 && await page.locator('.bento-dashboard').isVisible(),'authenticated overview renders without an error page');
        await page.goto(base + '/inventory?plan_status=all',{waitUntil:'networkidle'});
        check(await page.locator('#stock-planning').isVisible(),'authorized inventory planning is visible');
        await page.locator('[name=plan_status]').selectOption('expiry');
        await page.getByRole('button',{name:'Apply planning filter',exact:true}).click();
        await page.waitForURL(/plan_status=expiry/);
        check(await page.locator('[name=plan_status]').inputValue()==='expiry','planning filter is server-rendered and preserved');
        for (const width of [1440,768,390,320]) {
            await page.setViewportSize({width,height:900});
            for (const path of ['/inventory?plan_status=all','/sales','/pos']) {
                const response=await page.goto(base+path,{waitUntil:'networkidle'});
                check(response.status()===200,'HTTP 200 ' + path + ' at ' + width);
                check(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1),'no overflow ' + path + ' at ' + width);
                if (width===1440 && path!=='/pos') await page.screenshot({path:'ui-artifacts/enhanced-'+(path.startsWith('/inventory')?'inventory':'sales')+'.png',fullPage:true});
            }
        }
        await page.setViewportSize({width:1440,height:1000});
        await page.goto(base+'/pos',{waitUntil:'networkidle'});
        const search=page.getByRole('searchbox',{name:'Search or scan',exact:true});
        await search.fill('NON-EXISTENT-SKU'); await search.press('Enter');
        await page.waitForFunction(() => document.querySelector('#cart-message').textContent.includes('No exact SKU'));
        check((await page.locator('#cart-message').textContent()).includes('No exact SKU'),'unmatched barcode has visible feedback');
        await search.fill('AF-1001'); await search.press('Enter');
        await page.waitForSelector('#lines [name$="[price]"]', {state:'attached'});
        check(await page.locator('#lines [name$="[price]"]').inputValue()==='25','POS submits the per-product quoted price');
        const quantity=page.locator('#lines input[type=number]');
        await quantity.fill('1.5');
        await page.locator('[name=paid]').fill('1000');
        check(await page.locator('#checkout').isDisabled(),'fractional quantities cannot be reviewed');
        await quantity.fill('1'); await page.locator('[name=paid]').fill('25.5');
        check(await page.locator('#checkout').isDisabled(),'fractional cash cannot be reviewed');
        const over=String(Number(await quantity.getAttribute('max'))+1);
        await quantity.fill(over); await page.locator('[name=paid]').fill('1000000');
        check(await page.locator('#checkout').isDisabled(),'excess quantities cannot be reviewed');
        // Bypass client checks deliberately; the server must reject and preserve the basket.
        await Promise.all([page.waitForNavigation(),page.locator('#sale').evaluate(form=>form.submit())]);
        await page.locator('#form-errors').waitFor();
        check(await quantity.inputValue()===over,'server rejection preserves the exact quantity without clamping');
        check(await page.locator('#checkout').isDisabled(),'restored overstock basket remains blocked');
        check((await page.locator('#cart-message').textContent()).includes('without reducing quantities'),'restoration explains that the basket needs review');
        const token=await page.locator('#sale [name=token]').inputValue();
        const csrf=await page.locator('meta[name=csrf-token]').getAttribute('content');
        const payload={_token:csrf,token,expected:25,paid:25,items:[{id:1,qty:1,price:25}]};
        const first=await context.request.post(base+'/sales',{data:payload,maxRedirects:0,headers:{Accept:'application/json'}});
        const second=await context.request.post(base+'/sales',{data:payload,maxRedirects:0,headers:{Accept:'application/json'}});
        check(first.status()===302 && second.status()===302 && first.headers().location===second.headers().location,'identical HTTP retries recover one receipt');
        const changed=await context.request.post(base+'/sales',{data:{...payload,paid:26},maxRedirects:0,headers:{Accept:'application/json'}});
        check(changed.status()===422,'changed payment cannot reuse a committed token');
        const receipt=first.headers().location.split('/').pop();
        await page.goto(base+'/sales');
        await page.getByRole('searchbox',{name:'Search receipts',exact:true}).fill('SAL-'+receipt.padStart(6,'0'));
        await page.getByRole('button',{name:'Apply dates',exact:true}).click();
        await page.waitForURL(/q=SAL/);
        check(await page.locator('a[href="/sales/'+receipt+'"]').count()===1,'receipt search finds the recorded sale');
        const noJs=await browser.newContext({javaScriptEnabled:false,storageState:await context.storageState(),viewport:{width:390,height:844},reducedMotion:'reduce'});
        const plain=await noJs.newPage();
        await plain.goto(base+'/inventory?plan_status=all');
        await plain.locator('[name=plan_status]').selectOption('inactive');
        await plain.getByRole('button',{name:'Apply planning filter',exact:true}).click();
        await plain.waitForURL(/plan_status=inactive/);
        check(await plain.locator('[name=plan_status]').inputValue()==='inactive','planning filters work without JavaScript');
        await noJs.close();
        check(errors.length===0,'no inventory or sales browser exceptions: '+errors.join('; '));
        console.log('PASS inventory/sales browser suite complete: '+checks+' checks');
    } catch (error) {
        await page.screenshot({path:'ui-artifacts/inventory-sales-failure.png',fullPage:true}).catch(()=>{});
        fs.writeFileSync('ui-artifacts/inventory-sales-failure.txt',String(error.stack));
        throw error;
    } finally {await browser.close();}
})().catch(error=>{console.error(error); process.exitCode=1;});
