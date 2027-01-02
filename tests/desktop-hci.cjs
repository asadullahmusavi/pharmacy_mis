'use strict';
const {chromium} = require(process.env.PLAYWRIGHT_MODULE || 'playwright');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const base = 'http://127.0.0.1:5000';
const out = 'ui-artifacts';
let checks = 0;
const check = (ok,label) => {assert.ok(ok,label); checks++; console.log('PASS '+label);};
(async () => {
    fs.mkdirSync(out,{recursive:true});
    const browser = await chromium.launch();
    const context = await browser.newContext({viewport:{width:1440,height:1000},reducedMotion:'reduce'});
    const page = await context.newPage(); page.setDefaultTimeout(15000);
    const errors = []; page.on('pageerror',e => errors.push(e.message));
    async function visit(path) {
        const response = await page.goto(base+path,{waitUntil:'networkidle'});
        check(response.status()===200,'HTTP 200 '+path);
        await page.evaluate(() => document.fonts.ready);
    }
    async function login(role) {
        await visit('/login');
        await page.locator('[name=email]').fill('ui.'+role+'@example.test');
        await page.locator('[name=password]').fill('UI-test-only-2027!');
        await page.locator('.login button[type=submit]').click();
        await page.waitForURL(base+'/');
    }
    async function fits(label) {
        check(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth+1),'no page overflow '+label);
    }
    async function display(value) {
        await page.getByRole('button',{name:'Display settings',exact:true}).click();
        await page.locator('#desktop-display[open]').waitFor();
        await page.locator('[name=desktop-density][value='+value+']').check();
        await page.locator('#desktop-display').getByRole('button',{name:'Done',exact:true}).click();
    }
    try {
        await login('manager');
        await page.locator('.bento-dashboard').waitFor();
        check(await page.locator('link[href="/desktop.css?v=1"]').getAttribute('media')==='screen','desktop layer is screen-only');
        check(await page.locator('.bento-dashboard > .metrics:first-child').count()===1,'summary cards precede welcome content in reading order');
        check(await page.locator('#navigation [aria-current=page]').isVisible(),'current navigation item is visible on entry');
        check(await page.locator('.account').evaluate(n => {const r=n.getBoundingClientRect();return r.top>=0 && r.bottom<=innerHeight+1;}),'account controls remain inside the desktop frame');
        const admin = page.locator('#navigation .nav-group').filter({has:page.locator('summary').filter({hasText:/^Administration$/})});
        check(!await admin.evaluate(n => n.open),'infrequent administration links start collapsed');
        await admin.locator('summary').focus(); await page.keyboard.press('Enter');
        check(await admin.getByRole('link',{name:'Template studio',exact:true}).isVisible(),'keyboard opens a navigation section');
        check(await admin.locator('summary').evaluate(n => getComputedStyle(n).outlineStyle!=='none'),'navigation disclosure has visible keyboard focus');
        await page.keyboard.press('Enter');
        await page.screenshot({path:out+'/desktop-hci-overview.png',fullPage:true});
        await page.getByRole('button',{name:'Keyboard help',exact:true}).click();
        check(await page.locator('#desktop-help').isVisible(),'shortcut reference opens');
        await page.keyboard.press('Escape');
        check(!await page.locator('#desktop-help').isVisible(),'Escape closes help without navigating');
        await visit('/staff');
        check(await page.locator('#navigation a[href="/staff"]').isVisible(),'current employee section opens automatically');
        await visit('/inventory');
        const row = page.locator('[data-filter]').first();
        const comfortableHeight = await row.evaluate(n => n.getBoundingClientRect().height);
        const originalCount = await page.locator('[data-filter]').count();
        await display('compact');
        check(await page.locator('body').getAttribute('data-density')==='compact','compact preference applied');
        check(await row.evaluate(n => n.getBoundingClientRect().height)<comfortableHeight,'compact mode reduces table spacing');
        check(await page.locator('[data-filter]').count()===originalCount,'density does not hide inventory records');
        check(await row.locator('td').first().evaluate(n => parseFloat(getComputedStyle(n).fontSize)>=13),'compact table text remains readable');
        await page.reload({waitUntil:'networkidle'});
        check(await page.locator('body').getAttribute('data-density')==='compact','display preference survives reload');
        await page.screenshot({path:out+'/desktop-hci-inventory-compact.png',fullPage:true});
        await page.getByRole('button',{name:'Display settings',exact:true}).click();
        await page.screenshot({path:out+'/desktop-hci-display.png',fullPage:false});
        await page.locator('#reset-density').click();
        await page.locator('#desktop-display').getByRole('button',{name:'Done',exact:true}).click();
        check(await page.locator('body').getAttribute('data-density')==='comfortable','display reset restores comfortable mode');
        await page.screenshot({path:out+'/desktop-hci-inventory.png',fullPage:true});
        await visit('/pos');
        await page.getByRole('button',{name:'Add Paracetamol 500 mg',exact:true}).click();
        const quantity = page.locator('#lines input[type=number]').first();
        await quantity.fill('2'); await page.locator('#exact-cash').click();
        await display('compact');
        check(await quantity.inputValue()==='2' && await page.locator('[name=paid]').inputValue()==='50','density change preserves unfinished basket and payment');
        await display('comfortable');
        await page.locator('.search').focus(); await page.keyboard.press('Control+k');
        await page.locator('#find input').fill('AF-1001'); await page.locator('#drug-matches a').first().waitFor();
        await page.keyboard.press('ArrowDown');
        check(await page.locator('#drug-matches a').first().evaluate(n => n===document.activeElement),'arrow key moves into drug results');
        await page.keyboard.press('ArrowUp');
        check(await page.locator('#find input').evaluate(n => n===document.activeElement),'up arrow returns to the search field');
        await page.keyboard.press('Escape');
        check(!await page.locator('#find').isVisible(),'single Escape closes a populated search dialog');
        check(await quantity.inputValue()==='2','search cancellation preserves the sale');
        await page.evaluate(() => window.scrollTo(0,0));
        await page.screenshot({path:out+'/desktop-hci-pos.png',fullPage:false});
        const ratios = await page.evaluate(() => {
            const luminance = css => css.match(/[\d.]+/g).slice(0,3).map(Number).map(v => {v/=255;return v<=.04045?v/12.92:((v+.055)/1.055)**2.4;}).reduce((sum,v,i)=>sum+v*[.2126,.7152,.0722][i],0);
            const ratio = (a,b) => {const x=luminance(a),y=luminance(b);return (Math.max(x,y)+.05)/(Math.min(x,y)+.05);};
            const panel=getComputedStyle(document.querySelector('.pos-products'));
            const helper=getComputedStyle(document.querySelector('.pos-products .helper'));
            const submit=getComputedStyle(document.querySelector('#checkout'));
            return {body:ratio(panel.color,panel.backgroundColor),helper:ratio(helper.color,panel.backgroundColor),primary:ratio(submit.color,submit.backgroundColor)};
        });
        for (const [name,ratio] of Object.entries(ratios)) check(ratio>=4.5,name+' text color pair meets 4.5:1 ('+ratio.toFixed(2)+')');
        check(await page.locator('.pos-products .add:not(:disabled)').evaluateAll(nodes => nodes.every(n => {const r=n.getBoundingClientRect();return r.width>=36 && r.height>=36;})),'product add controls have practical pointer targets');
        check(await page.locator('.pos-products .add:disabled').first().evaluate(n => {
            const disabled=getComputedStyle(n), active=getComputedStyle(document.querySelector('.pos-products .add:not(:disabled)'));
            return disabled.borderTopStyle==='dashed' && disabled.backgroundColor!==active.backgroundColor && disabled.cursor==='not-allowed';
        }),'unavailable drugs have distinct disabled button styling');
        await page.locator('#checkout').click(); await page.locator('#review[open]').waitFor();
        await page.locator('#review').getByRole('button',{name:'Back to edit',exact:true}).click();
        check(await quantity.inputValue()==='2','review cancellation retains quantities');
        // Layout stress is DOM-only and never posts fictitious stock or sales.
        await page.locator('#lines').evaluate(n => {for(let i=0;i<25;i++){const row=document.createElement('div');row.className='item';row.textContent='Layout-only basket row '+i;n.append(row);}});
        check(await page.locator('#lines').evaluate(n => n.scrollHeight>n.clientHeight),'long basket scrolls within its own region');
        check(await page.locator('#checkout').evaluate(n => {const r=n.getBoundingClientRect();return r.top>=0 && r.bottom<=innerHeight;}),'payment review remains visible with a long desktop basket');
        check(await page.locator('.pos-catalog-list').evaluate(n => n.scrollHeight>n.clientHeight),'long product catalog scrolls independently');
        await visit('/');
        for (const [width,height] of [[1920,1080],[1366,768],[1280,800],[1024,768],[768,1024],[390,844],[320,844]]) {
            await page.setViewportSize({width,height});
            for (const path of ['/','/inventory','/pos']) {await visit(path);await fits(width+'x'+height+' '+path);}
            if (width===1366) await page.screenshot({path:out+'/desktop-hci-pos-1366.png',fullPage:true});
            if (width===390) await page.screenshot({path:out+'/desktop-hci-pos-mobile.png',fullPage:true});
        }
        await page.setViewportSize({width:1440,height:1000});
        for (const [path,name] of [['/roles','roles'],['/staff','staff'],['/shelves','shelves'],['/stock-losses','losses'],['/sales','sales']]) {
            await visit(path); await fits(name); await page.screenshot({path:out+'/desktop-hci-'+name+'.png',fullPage:true});
        }
        await page.emulateMedia({media:'print'});
        check(await page.locator('.topbar').evaluate(n => getComputedStyle(n).display==='none'),'desktop command bar does not print');
        check(await page.locator('body').evaluate(n => getComputedStyle(n).paddingLeft==='0px'),'desktop rail spacing does not enter printed pages');
        await page.emulateMedia({media:'screen'});
        const storageState=await context.storageState();
        const noJs=await browser.newContext({javaScriptEnabled:false,storageState,viewport:{width:390,height:844},reducedMotion:'reduce'});
        const plain=await noJs.newPage();await plain.goto(base+'/');
        check(await plain.locator('#navigation').isVisible(),'mobile navigation remains available without JavaScript');
        await plain.locator('#navigation summary').filter({hasText:/^People & access$/}).click();
        await plain.locator('#navigation').getByRole('link',{name:'Staff & permissions',exact:true}).click();
        await plain.waitForURL(base+'/staff');
        check(await plain.getByRole('heading',{name:'Staff & permissions',exact:true}).isVisible(),'native disclosure navigation works without JavaScript');
        check(await plain.getByRole('button',{name:'Display settings',exact:true}).count()===0,'no dead display control is exposed without JavaScript');
        await noJs.close();
        const blocked=await browser.newContext({storageState,viewport:{width:1440,height:1000},reducedMotion:'reduce'});
        await blocked.addInitScript(() => {for(const name of ['getItem','setItem']) Object.defineProperty(Storage.prototype,name,{value:()=>{throw new Error('Storage disabled for test');}});});
        const fallback=await blocked.newPage();await fallback.goto(base+'/inventory');
        await fallback.getByRole('button',{name:'Display settings',exact:true}).click();await fallback.locator('[name=desktop-density][value=compact]').check();
        check(await fallback.locator('body').getAttribute('data-density')==='compact','display changes still work when browser storage is blocked');
        check((await fallback.locator('#density-status').textContent()).includes('unavailable'),'storage failure gives accurate feedback');
        await blocked.close();
        const touchContext=await browser.newContext({storageState,hasTouch:true,viewport:{width:1440,height:1000},reducedMotion:'reduce'});
        const touch=await touchContext.newPage();await touch.goto(base+'/inventory');
        const touchPadding=await touch.locator('[data-filter] td').first().evaluate(n=>getComputedStyle(n).paddingTop);
        await touch.getByRole('button',{name:'Display settings',exact:true}).click();await touch.locator('[name=desktop-density][value=compact]').check();
        check(await touch.evaluate(()=>matchMedia('(pointer:coarse)').matches) && await touch.locator('[data-filter] td').first().evaluate(n=>getComputedStyle(n).paddingTop)===touchPadding,'wide touch displays retain comfortable row spacing');
        check(await touch.locator('.search').evaluate(n=>n.getBoundingClientRect().height>=44),'touch search target stays at least 44px high');
        await touchContext.close();
        await page.getByRole('button',{name:'Sign out',exact:true}).click();await page.waitForURL(base+'/login');await login('cashier');
        check(await page.locator('#navigation a[href="/roles"]').count()===0 && await page.locator('#navigation a[href="/finance"]').count()===0,'grouped navigation does not introduce restricted links');
        check(await page.locator('#navigation a[href="/pos"]').isVisible(),'cashier daily task stays immediately available');
        check(errors.length===0,'no desktop JavaScript exceptions: '+errors.join('; '));
        fs.writeFileSync(out+'/desktop-hci-results.json',JSON.stringify({checks,passed:true,ratios},null,2));
        console.log('PASS desktop HCI browser complete: '+checks+' checks');
    } catch (error) {
        await page.screenshot({path:out+'/desktop-hci-failure.png',fullPage:true}).catch(()=>{});
        fs.writeFileSync(out+'/desktop-hci-failure.txt',String(error.stack));throw error;
    } finally {await browser.close();}
})().catch(error => {console.error(error);process.exitCode=1;});
