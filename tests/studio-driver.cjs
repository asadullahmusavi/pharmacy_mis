'use strict';
// Browser helpers use real disclosure and dialog controls; no forced clicks or modified form values.
exports.studioDriver = page => {
    const form = page.locator('#rx-template-form');
    const dialog = page.locator('#rx-preview-dialog');
    async function close() {
        if (await dialog.count() && await dialog.evaluate(node => node.open)) {
            await dialog.getByRole('button', {name: 'Close preview', exact: true}).click();
            await dialog.waitFor({state: 'hidden'});
            await page.locator('#rx-preview-frame').waitFor({state: 'detached'});
        }
    }
    async function field(name) {
        await close();
        const control = form.locator('[name="' + name + '"]:not([type=hidden])');
        const groups = control.locator('xpath=ancestor::details');
        for (let i = 0; i < await groups.count(); i++) {
            const group = groups.nth(i);
            if (!(await group.evaluate(node => node.open))) await group.locator(':scope > summary').click();
        }
        return control;
    }
    return {
        form, close, field,
        fill: async (name, value) => (await field(name)).fill(value),
        select: async (name, value) => (await field(name)).selectOption(value),
        check: async name => (await field(name)).check(),
        save: async () => { await close(); await form.getByRole('button', {name: 'Save template', exact: true}).click(); },
        preview: async () => {
            const response = page.waitForResponse(r => r.url().endsWith('/prescription-templates/preview') && r.request().method() === 'POST');
            if (await dialog.evaluate(node => node.open)) await page.locator('#rx-preview-refresh').click();
            else await page.locator('#rx-preview-button').click();
            return response;
        }
    };
};
