'use strict';
// Presentation regressions only. Uses ui-fixture.php's disposable test database.
const { chromium } = require(process.env.PLAYWRIGHT_MODULE || 'playwright');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const base = 'http://127.0.0.1:5000';
const out = 'ui-artifacts';
fs.mkdirSync(out, { recursive: true });
let checks = 0;
function check(condition, message) {
    assert.ok(condition, message);
    console.log('PASS ' + message);
    checks++;
}
(async () => {
    const browser = await chromium.launch();
    const context = await browser.newContext({ viewport:{width:1440,height:1000}, reducedMotion:'reduce' });
    const page = await context.newPage();
    page.setDefaultTimeout(15000);
    const errors = [];
    page.on('pageerror', error => errors.push(error.message));
    async function visit(path) {
        const response = await page.goto(base + path, {waitUntil:'networkidle'});
        check(response.status() === 200, 'HTTP 200 ' + path);
        await page.evaluate(() => document.fonts.ready);
    }
    async function fits(label) {
        check(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1), 'no horizontal page overflow: ' + label);
        const cards = page.locator('.metrics > a, .bento-intro > section, .bento-dashboard .analytics > section, .bento-reorder');
        check(await cards.evaluateAll(nodes => nodes.every(node => node.scrollWidth <= node.clientWidth + 1)), 'card content fits: ' + label);
    }
    try {
        await visit('/login');
        await page.locator('[name=email]').fill('ui.manager@example.test');
        await page.locator('[name=password]').fill('UI-test-only-2027!');
        await page.locator('.login button[type=submit]').click();
        await page.waitForURL(base + '/');
        await page.locator('.bento-dashboard').waitFor();
        check((await context.request.get(base + '/bento.css?v=1')).status() === 200, 'local bento stylesheet is available');
        check(await page.locator('link[href="/bento.css?v=1"]').getAttribute('media') === 'screen', 'bento stylesheet excludes printed documents');
        check(await page.locator('.metrics > a').count() === 4, 'all four live summaries remain available');
        check(await page.locator('.bento-shortcuts a').count() === 4, 'manager sees four permission-scoped shortcuts');
        check(await page.locator('.bento-welcome a[href="/pos"]').isVisible(), 'primary action opens the existing point of sale');
        check(await page.locator('.bento-shortcuts a').evaluateAll(nodes => nodes.every(a => a.getBoundingClientRect().height >= 44)), 'quick access links have large touch targets');
        check(await page.locator('.bento-intro').evaluate(node => getComputedStyle(node).gridTemplateColumns.split(' ').length === 2), 'desktop introduction uses two unequal cards');
        await fits('desktop 1440');
        await page.screenshot({path:out + '/bento-desktop.png',fullPage:true});
        await page.locator('.metrics > a').first().focus();
        check(await page.locator('.metrics > a').first().evaluate(node => document.activeElement === node && getComputedStyle(node).outlineStyle !== 'none'), 'summary links retain a visible keyboard focus');
        await page.locator('.tabs a[href="/?period=30"]').click();
        await page.waitForURL(base + '/?period=30');
        check(await page.locator('.tabs a[aria-current=true]').textContent() === '30D', '30-day chart period remains selectable');
        check(await page.locator('.curve .point').count() === 30, 'all thirty chart data points remain available');
        await page.locator('.curve .point').first().focus();
        await page.waitForFunction(() => Boolean(document.querySelector('#readout').textContent.trim()));
        check((await page.locator('#readout').textContent()).includes('AFN'), 'chart values remain accessible with the keyboard');
        for (const width of [1920,1280,1024,768,390,320]) {
            await page.setViewportSize({width,height:900});
            await visit('/');
            await fits(String(width));
            if (width === 390) await page.screenshot({path:out + '/bento-mobile.png',fullPage:true});
        }
        // Large amounts and long product names must wrap, not widen the page.
        await page.locator('.metrics strong').first().evaluate(node => {node.textContent = '9,999,999,999 AFN';});
        await page.locator('#expiry .scroll').evaluate(node => {
            const item = document.createElement('div');
            item.className = 'item';
            const text = document.createElement('div');
            text.textContent = 'LongUnbrokenFictionalProductNameForResponsiveLayoutVerification';
            item.append(text);
            node.append(item);
        });
        await fits('320 with long values');
        await visit('/');
        await page.getByRole('button',{name:'Toggle navigation',exact:true}).click();
        check(await page.locator('#navigation').isVisible(), 'mobile navigation still opens');
        await page.keyboard.press('Escape');
        check(!await page.locator('#navigation').isVisible(), 'mobile navigation still closes with Escape');
        await page.emulateMedia({media:'print'});
        check(await page.locator('.bento-welcome').evaluate(node => getComputedStyle(node).backgroundColor !== 'rgb(23, 62, 50)'), 'screen-only hero background does not leak into print');
        await page.emulateMedia({media:'screen'});
        const noJs = await browser.newContext({javaScriptEnabled:false, storageState:await context.storageState(), viewport:{width:390,height:844}, reducedMotion:'reduce'});
        const plain = await noJs.newPage();
        const response = await plain.goto(base + '/');
        check(response.status() === 200, 'dashboard renders without JavaScript');
        await plain.locator('.tabs a[href="/?period=14"]').click();
        await plain.waitForURL(base + '/?period=14');
        check(await plain.locator('.tabs a[aria-current=true]').textContent() === '14D', 'period navigation works without JavaScript');
        check(await plain.locator('.bento-shortcuts a[href="/inventory"]').isVisible(), 'quick links remain available without JavaScript');
        await noJs.close();
        check(errors.length === 0, 'no browser exceptions: ' + errors.join('; '));
        console.log('PASS bento browser suite complete: ' + checks + ' checks');
        fs.writeFileSync(out + '/bento-results.json', JSON.stringify({checks, passed:true}, null, 2));
    } catch (error) {
        await page.screenshot({path:out + '/bento-failure.png',fullPage:true}).catch(() => {});
        fs.writeFileSync(out + '/bento-failure.txt', String(error.stack));
        throw error;
    } finally {
        await browser.close();
    }
})().catch(error => {console.error(error); process.exitCode = 1;});
