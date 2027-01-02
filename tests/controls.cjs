'use strict';
const { chromium }=require(process.env.PLAYWRIGHT_MODULE || 'playwright');
const assert=require('node:assert/strict');
const fs=require('node:fs');
const base='http://127.0.0.1:5000';
let checks=0;
function check(ok,label){assert.ok(ok,label);console.log('PASS '+label);checks++;}
(async()=>{
    const browser=await chromium.launch();
    const page=await browser.newPage({viewport:{width:1440,height:1000},reducedMotion:'reduce'});
    const errors=[];
    page.on('pageerror',e=>errors.push(e.message));
    page.setDefaultTimeout(20000);
    fs.mkdirSync('ui-artifacts',{recursive:true});
    async function login(target,email,password){
        await target.goto(base+'/login');
        await target.locator('[name=email]').fill(email);
        await target.locator('[name=password]').fill(password);
        await target.locator('.login button[type=submit]').click();
        await target.waitForURL(base+'/');
    }
    async function snap(name){
        await page.evaluate(()=>document.fonts.ready);
        check(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1),'no overflow '+name);
        await page.screenshot({path:'ui-artifacts/'+name+'.png'});
    }
    try{
        await login(page,'ui.manager@example.test','UI-test-only-2027!');
        await page.locator('#notification-bell').click();
        await page.waitForSelector('#notice-list .inbox-item');
        check(await page.locator('#notification-panel').isVisible(),'notification bell opens inbox');
        await snap('notifications-desktop');
        const before=await page.locator('#notice-list .is-unread').count();
        check(before>0,'unread items shown');
        await page.locator('#notice-list').getByRole('button',{name:'Mark read',exact:true}).first().click();
        await page.waitForFunction(n=>document.querySelectorAll('#notice-list .is-unread').length<n,before);
        check(true,'mark read updates notification state');
        await page.locator('[data-notice-filter=unread]').click();
        await page.waitForFunction(()=>document.getElementById('notice-list').getAttribute('aria-busy')==='false');
        await page.locator('#notice-read-all').click();
        await page.waitForFunction(()=>document.getElementById('notification-badge').hidden);
        check(true,'mark all clears unread badge');
        await page.keyboard.press('Escape');
        // Native dialog close events are queued, not synchronous with key dispatch.
        await page.waitForFunction(()=>!document.getElementById('notification-panel').open && document.getElementById('notification-bell').getAttribute('aria-expanded')==='false');
        check(true,'notification Escape restores collapsed state');
        await page.goto(base+'/staff');
        await snap('staff-desktop');
        const form=page.locator('[data-staff-form]');
        await form.locator('[name=name]').fill('Browser Accountant');
        await form.locator('[name=email]').fill('browser.accountant@example.test');
        await form.locator('[name=profile]').selectOption('accountant');
        await form.locator('[name=password]').fill('Browser-accountant-2027!');
        await form.locator('[name=password_confirmation]').fill('Browser-accountant-2027!');
        await form.locator('[name=actor_password]').fill('UI-test-only-2027!');
        await form.getByRole('button',{name:'Create staff account'}).click();
        await page.waitForSelector('.success-notice');
        check((await page.locator('.success-notice').textContent()).includes('created'),'manager creates accountant');
        await page.goto(base+'/print-settings');
        await page.locator('[name=pharmacy_name]').fill('Fictional Browser Test Pharmacy');
        await page.locator('[name=address]').fill('Test address — not a real business');
        await page.locator('[name=confirmed]').check();
        await page.locator('[name=actor_password]').fill('UI-test-only-2027!');
        await page.getByRole('button',{name:'Save print identity'}).click();
        await page.waitForSelector('.success-notice');
        await page.goto(base+'/sales');
        const href=await page.locator('a[href^="/sales/"]').first().getAttribute('href');
        await page.goto(base+href);
        await page.getByRole('link',{name:'Print A4 receipt',exact:true}).click();
        check(await page.locator('.letterhead').isVisible(),'official A4 letterhead');
        await snap('official-a4-receipt');
        await page.emulateMedia({media:'print'});
        check(await page.locator('.print-toolbar').isHidden(),'print controls excluded from paper');
        check(await page.locator('.document-table tbody tr').count()>0,'print contains sale lines');
        await page.emulateMedia({media:'screen'});
        await page.goto(base+'/print'+href+'?format=thermal');
        await snap('official-thermal-receipt');
        check(await page.locator('body').getAttribute('class').then(c=>c.includes('format-thermal')),'80mm format selected');
        await page.goto(base+'/finance?print=1');
        await snap('official-finance');
        check((await page.textContent('body')).includes('Trial balance'),'financial print includes full trial balance');
        for(const width of [390,320]){
            await page.setViewportSize({width,height:844});
            for(const path of ['/notifications','/staff','/print-settings']){
                await page.goto(base+path);await snap(path.slice(1)+'-'+width);
            }
        }
        await page.setViewportSize({width:1440,height:1000});
        await page.goto(base+'/');
        await page.getByRole('button',{name:'Sign out',exact:true}).click();
        await page.waitForURL(base+'/login');
        await login(page,'browser.accountant@example.test','Browser-accountant-2027!');
        check(await page.locator('#navigation a[href="/finance"]').count()===1 && await page.locator('#navigation a[href="/staff"]').count()===0,'role-aware navigation');
        check((await page.goto(base+'/staff')).status()===403,'accountant cannot access staff administration');
        await page.goto(base+'/finance');
        check(await page.locator('form[action="/finance/close"]').count()===0,'accountant cannot close periods in UI');
        // Use independent browser contexts to verify that a manager's changes
        // revoke an already signed-in staff session, not just future logins.
        const admin=await browser.newPage({viewport:{width:1440,height:1000}});
        admin.setDefaultTimeout(20000);
        admin.on('pageerror',e=>errors.push(e.message));
        await login(admin,'ui.manager@example.test','UI-test-only-2027!');
        async function editAccount(){
            await admin.goto(base+'/staff');
            await admin.locator('tbody tr').filter({hasText:'browser.accountant@example.test'}).getByRole('link',{name:'Edit access'}).click();
            return admin.locator('[data-staff-form]');
        }
        let edit=await editAccount();
        await edit.locator('.permissions-panel summary').click();
        await edit.locator('input[value="finance.cash"]').check();
        await edit.locator('input[value="inventory.view"]').check();
        await edit.locator('[name=actor_password]').fill('UI-test-only-2027!');
        await edit.getByRole('button',{name:'Save access changes'}).click();
        await admin.waitForSelector('.success-notice');
        await page.goto(base+'/finance');
        await page.waitForURL(base+'/login');
        check(true,'permission changes revoke an existing staff session');
        await login(page,'browser.accountant@example.test','Browser-accountant-2027!');
        check(await page.locator('h1').textContent()==='My workspace','restricted inventory data is not leaked on the combined dashboard');
        await page.goto(base+'/finance');
        check(await page.locator('form[action="/finance/cash"]').count()===0,'denied cash permission removes the cash-entry form');
        check((await page.goto(base+'/inventory')).status()===403,'per-user inventory restriction is enforced on direct URLs');
        edit=await editAccount();
        await edit.locator('[name=is_active]').selectOption('0');
        await edit.locator('[name=actor_password]').fill('UI-test-only-2027!');
        await edit.getByRole('button',{name:'Save access changes'}).click();
        await admin.waitForSelector('.success-notice');
        await page.goto(base+'/finance');
        await page.waitForURL(base+'/login');
        check(true,'deactivation revokes an existing staff session');
        await page.locator('[name=email]').fill('browser.accountant@example.test');
        await page.locator('[name=password]').fill('Browser-accountant-2027!');
        await page.locator('.login button[type=submit]').click();
        await page.waitForSelector('#form-errors');
        check(page.url()===base+'/login','deactivated staff cannot sign in again');
        check(errors.length===0,'no browser exceptions: '+errors.join('; '));
        console.log('PASS controls browser suite complete: '+checks+' checks');
    }catch(error){
        await page.screenshot({path:'ui-artifacts/controls-failure.png',fullPage:true}).catch(()=>{});
        throw error;
    }finally{await browser.close();}
})().catch(e=>{console.error(e);process.exitCode=1;});
