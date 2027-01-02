'use strict';
const { chromium } = require(process.env.PLAYWRIGHT_MODULE || 'playwright');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const base = 'http://127.0.0.1:5000';
const out = 'ui-artifacts';
fs.mkdirSync(out, { recursive: true });
let checks = 0;
function check(condition, message) { assert.ok(condition, message); console.log('PASS ' + message); checks++; }
(async () => {
    const browser = await chromium.launch();
    const context = await browser.newContext({ viewport: { width:1440, height:1000 }, reducedMotion:'reduce' });
    const page = await context.newPage();
    page.setDefaultTimeout(15000);
    const errors = [];
    page.on('pageerror', error => errors.push(error.message));
    async function visit(path) {
        const response = await page.goto(base + path, { waitUntil:'networkidle' });
        check(response.status() === 200, 'HTTP 200 ' + path);
        await page.evaluate(() => document.fonts.ready);
    }
    async function snapshot(name) {
        check(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1), 'no page overflow ' + name);
        await page.screenshot({ path:out + '/' + name + '.png', fullPage:false });
    }
    async function login(role) {
        await visit('/login');
        await page.locator('input[name=email]').fill('ui.' + role + '@example.test');
        await page.locator('input[name=password]').fill('UI-test-only-2027!');
        await page.locator('.login button[type=submit]').click();
        await page.waitForURL(base + '/');
    }
    try {
        await login('manager');
        await snapshot('desktop-overview');
        for (const [path,name] of [['/inventory','inventory'],['/purchases','purchases'],['/finance','finance'],['/stock-ledger','stock-ledger'],['/stock','batches']]) {
            await visit(path); await snapshot('desktop-' + name);
        }
        await visit('/inventory');
        await page.getByRole('searchbox', {name:'Search products',exact:true}).fill('no-such-product-ui-test');
        check(await page.locator('#no-results').isVisible(), 'inventory no-results feedback');
        await page.getByRole('button',{name:'Clear filters',exact:true}).click();
        check((await page.locator('[data-result-count]').textContent()).includes('10 of 10'), 'clear inventory filters');
        await page.getByRole('checkbox',{name:'Low or empty stock'}).check();
        check(await page.locator('[data-filter]:visible').count() < 10, 'low-stock filter');
        await page.getByRole('button',{name:'Add product',exact:true}).click();
        const create = page.locator('#create');
        await create.locator('[name=sku]').fill('AF-1001');
        await create.locator('[name=name]').fill('Duplicate test');
        await create.locator('[name=unit]').fill('Box');
        await create.locator('[name=price]').fill('20');
        await create.getByRole('button',{name:'Add product',exact:true}).click();
        await page.waitForSelector('#create[open] [name=sku][aria-invalid=true]');
        check(await create.locator('[name=sku]').inputValue() === 'AF-1001', 'server error preserves product input');
        check(await create.locator('.field-error').count() > 0, 'server error is attached to its control');
        await create.getByRole('button',{name:'Close',exact:true}).click();
        await visit('/pos');
        await page.getByRole('searchbox',{name:'Search or scan',exact:true}).fill('AF-1001');
        await page.getByRole('searchbox',{name:'Search or scan',exact:true}).press('Enter');
        await page.waitForFunction(() => document.querySelector('#total').textContent === '25 AFN');
        check(await page.locator('#total').textContent() === '25 AFN', 'barcode adds the expected item');
        await page.locator('#exact-cash').click();
        check(await page.locator('[name=paid]').inputValue() === '25', 'exact cash equals the sale total');
        await snapshot('desktop-checkout');
        await page.locator('#checkout').click();
        await page.locator('#review').getByRole('button',{name:'Back to edit'}).click();
        check(await page.locator('#lines input[type=number]').inputValue() === '1', 'sale review cancel preserves basket');
        await page.locator('#lines input[type=number]').fill('2');
        check(await page.locator('#checkout').isDisabled(), 'underpaid basket cannot be reviewed');
        await page.locator('#exact-cash').click();
        await page.locator('#checkout').click();
        await page.locator('#confirm-sale').click();
        await page.waitForURL(/\/sales\/\d+$/);
        check(page.url().includes('/sales/'), 'checkout posts and opens receipt');
        await visit('/purchases');
        const purchase = page.locator('#purchase-form');
        await purchase.locator('[name=supplier_id]').selectOption('1');
        await purchase.locator('[name=invoice]').fill('UI-BROWSER-2001');
        let row = purchase.locator('[data-purchase-line]').first();
        const future = new Date(Date.now()+180*86400000).toISOString().slice(0,10);
        await row.locator('select').selectOption('1');
        await row.locator('[name$="[lot]"]').fill('UI-BROWSER-A');
        await row.locator('[name$="[expiry]"]').fill(future);
        await row.locator('[name$="[cost]"]').fill('10');
        await row.locator('[name$="[qty]"]').fill('2');
        await row.locator('[name$="[discount]"]').fill('5');
        await page.locator('#add-purchase-line').click();
        check(await purchase.locator('[data-purchase-line]').count() === 2, 'purchase adds a second line');
        await purchase.locator('[data-remove-line]').last().click();
        check(await purchase.locator('[data-purchase-line]').count() === 1, 'purchase removes and renumbers a line');
        await page.locator('#add-purchase-line').click();
        row = purchase.locator('[data-purchase-line]').last();
        await row.locator('select').selectOption('2');
        await row.locator('[name$="[lot]"]').fill('UI-BROWSER-B');
        await row.locator('[name$="[expiry]"]').fill(future);
        await row.locator('[name$="[cost]"]').fill('20');
        await row.locator('[name$="[qty]"]').fill('3');
        await purchase.locator('[name$="[discount]"]').last().fill('0');
        await purchase.locator('[name=freight]').fill('5');
        check((await page.locator('#purchase-preview').textContent()).includes('Total 80 AFN'), 'purchase preview includes discounts and freight');
        await purchase.getByRole('button',{name:'Review purchase',exact:true}).click();
        await page.waitForSelector('#action-review[open]');
        check((await page.locator('#action-review-details').textContent()).includes('UI-BROWSER-B'), 'purchase review includes every batch');
        await page.locator('#action-review').getByRole('button',{name:'Back to edit'}).click();
        check(await purchase.locator('[name=invoice]').inputValue() === 'UI-BROWSER-2001', 'purchase review cancel preserves invoice');
        await purchase.getByRole('button',{name:'Review purchase',exact:true}).click();
        await page.locator('#action-post').click();
        await page.waitForSelector('.success-notice');
        check((await page.locator('.success-notice').textContent()).includes('posted'), 'purchase posts after explicit confirmation');
        const invoiceRow = page.locator('#purchase-table tbody tr').filter({hasText:'UI-BROWSER-2001'});
        await invoiceRow.getByRole('button',{name:'Pay supplier'}).click();
        const pay = page.locator('dialog[open]').filter({has:page.locator('form[action="/purchases/pay"]')});
        await pay.locator('[name=amount]').fill('10');
        await pay.getByRole('button',{name:'Review payment'}).click();
        await page.waitForSelector('#action-review[open]');
        check((await page.locator('#action-review-details').textContent()).includes('UI-BROWSER-2001'), 'supplier payment review identifies the invoice');
        await page.locator('#action-post').click();
        await page.waitForSelector('.success-notice');
        check((await page.locator('.success-notice').textContent()).includes('payment posted'), 'supplier payment confirms and posts');
        await visit('/finance');
        const cash = page.locator('form[action="/finance/cash"]');
        await cash.locator('[name=amount]').fill('5');
        await cash.locator('[name=memo]').fill('UI cash review test');
        await cash.getByRole('button',{name:'Review cash entry'}).click();
        await page.locator('#action-review').getByRole('button',{name:'Back to edit'}).click();
        check(await cash.locator('[name=memo]').inputValue() === 'UI cash review test', 'cash review cancellation retains memo');
        await page.keyboard.press('Control+k');
        await page.waitForSelector('#find[open]');
        await page.keyboard.press('Escape');
        check(!await page.locator('#find').isVisible(), 'keyboard search opens and closes');
        for (const width of [390,320,768]) {
            await page.setViewportSize({width,height:844});
            for (const [path,name] of [['/','overview'],['/inventory','inventory'],['/pos','checkout'],['/purchases','purchases'],['/finance','finance'],['/stock-ledger','stock-ledger']]) {
                await visit(path); await snapshot('mobile-' + width + '-' + name);
            }
        }
        await page.setViewportSize({width:390,height:844});
        await visit('/inventory');
        await page.getByRole('button',{name:'Toggle navigation'}).click();
        check(await page.locator('#navigation').isVisible(), 'mobile navigation opens');
        await page.keyboard.press('Escape');
        check(!await page.locator('#navigation').isVisible(), 'mobile navigation closes with Escape');
        await page.getByRole('button',{name:'Sign out',exact:true}).click();
        await page.waitForURL(base + '/login');
        await page.setViewportSize({width:1440,height:1000});
        await login('cashier');
        check(await page.locator('#navigation a[href="/finance"]').count() === 0, 'cashier navigation excludes manager finance');
        const denied = await page.goto(base + '/finance');
        check(denied.status() === 403, 'cashier finance access remains forbidden');
        check(errors.length === 0, 'no browser JavaScript exceptions: ' + errors.join('; '));
        console.log('PASS UI browser suite complete: ' + checks + ' checks');
    } catch (error) {
        await page.screenshot({path:out + '/failure.png',fullPage:true}).catch(()=>{});
        fs.writeFileSync(out + '/failure.txt', String(error.stack));
        throw error;
    } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
