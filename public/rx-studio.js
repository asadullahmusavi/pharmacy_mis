'use strict';
// Page-local drafts only: never put credentials or clinical text in browser storage.
(() => {
    const form = document.getElementById('rx-template-form');
    if (!form) return;
    const frame = document.getElementById('rx-preview-frame');
    const state = document.getElementById('rx-preview-state');
    const error = document.getElementById('rx-preview-error');
    const panel = document.getElementById('rx-preview-panel');
    const stale = document.getElementById('rx-preview-stale');
    const recovery = document.getElementById('rx-preview-recovery');
    const designState = document.getElementById('rx-design-state');
    const customFont = form.elements.custom_font;
    const presets = JSON.parse(form.dataset.presets);
    let timer, controller, serial = 0, submitting = false, needsToken = false;
    let dirty = form.dataset.hasErrors === '1';
    function syncCustomFont() {
        const enabled = [form.elements.title_font.value, form.elements.body_font.value].includes('custom');
        customFont.disabled = !enabled;
        customFont.required = enabled;
    }
    function markStale() {
        panel.dataset.stale = 'true';
        stale.hidden = false;
    }
    function markDirty() {
        dirty = true;
        designState.textContent = 'Unsaved changes';
        designState.dataset.dirty = 'true';
    }
    function cancelPreview() {
        clearTimeout(timer);
        ++serial;
        controller?.abort();
        panel.removeAttribute('aria-busy');
    }
    function sessionExpired(response) {
        return response.status === 401 || response.status === 419 ||
            (response.url && new URL(response.url, location.origin).pathname === '/login');
    }
    function sessionError() {
        needsToken = true;
        recovery.hidden = false;
        return new Error('Your session expired. Sign in in another tab, then return and refresh the preview. Your entries remain here.');
    }
    async function preview() {
        if (submitting) return;
        syncCustomFont();
        cancelPreview();
        const run = serial;
        controller = new AbortController();
        const signal = controller.signal;
        const timeout = setTimeout(() => controller?.signal === signal && controller.abort(), 15000);
        state.textContent = 'Updating…';
        panel.setAttribute('aria-busy', 'true');
        markStale();
        error.hidden = true;
        try {
            if (needsToken) {
                // Refresh only the token. Never overwrite this draft or its optimistic version.
                const fresh = await fetch(location.href, {credentials: 'same-origin', cache: 'no-store', signal, headers: {Accept: 'text/html'}});
                if (sessionExpired(fresh)) throw sessionError();
                if (!fresh.ok) throw new Error('Your session could not refresh. Check your access before saving. Your entries remain here.');
                const parsed = new DOMParser().parseFromString(await fresh.text(), 'text/html');
                if (run !== serial || submitting) return;
                const token = parsed.querySelector('#rx-template-form [name="_token"]')?.value;
                if (!token) throw new Error('The editor is no longer available. Check your access in another tab before saving.');
                form.elements._token.value = token;
                needsToken = false;
            }
            const data = new FormData(form);
            ['actor_password', 'identity_confirmed', 'name', 'version', 'is_active', 'is_default'].forEach(key => data.delete(key));
            const response = await fetch('/prescription-templates/preview', {
                method: 'POST', body: data, credentials: 'same-origin', cache: 'no-store',
                headers: {Accept: 'application/json'}, signal
            });
            if (run !== serial || submitting) return;
            if (sessionExpired(response)) throw sessionError();
            if (!response.ok) {
                const body = await response.json().catch(() => ({}));
                const messages = Object.values(body.errors || {}).flat().filter(value => typeof value === 'string');
                throw new Error(messages.join(' ') || (response.status === 403 ? 'Your account cannot preview templates. Check your permissions.' : 'Preview unavailable. Check the form and try again; your entries remain here.'));
            }
            if (!response.headers.get('content-type')?.includes('text/html')) throw new Error('An unexpected preview response was received. Your entries remain here; try Refresh preview.');
            const html = await response.text();
            if (run !== serial || submitting) return;
            const document = new DOMParser().parseFromString(html, 'text/html');
            if (!document.querySelector('body.rx-document[data-mode="preview"]')) throw new Error('The server did not return a template preview. Your entries remain here; check your session and try again.');
            frame.srcdoc = html;
            panel.dataset.stale = 'false';
            stale.hidden = true;
            recovery.hidden = true;
            state.textContent = 'Preview updated · not a save';
        } catch (exception) {
            if (run !== serial || submitting) return;
            error.textContent = exception.name === 'AbortError' ? 'Preview timed out. Your entries remain here. Check your connection and try Refresh preview.' : exception.message;
            error.hidden = false;
            state.textContent = 'Preview needs attention';
            markStale();
        } finally {
            clearTimeout(timeout);
            if (run === serial) panel.removeAttribute('aria-busy');
        }
    }
    function schedule(event) {
        if (submitting) return;
        const name = event.target.name;
        if (!['actor_password', 'identity_confirmed', '_token'].includes(name)) markDirty();
        if (['title_font', 'body_font'].includes(name)) syncCustomFont();
        if (['actor_password', 'identity_confirmed', 'is_default', 'is_active', 'name', '_token'].includes(name)) return;
        // Invalidate immediately, not after debounce: an older response must never look current.
        cancelPreview();
        markStale();
        state.textContent = 'Changes waiting for preview…';
        timer = setTimeout(preview, 650);
    }
    form.addEventListener('input', schedule);
    form.addEventListener('change', schedule);
    form.addEventListener('submit', event => {
        syncCustomFont();
        if (event.defaultPrevented) return;
        if (needsToken) {
            event.preventDefault();
            error.textContent = sessionError().message;
            error.hidden = false;
            document.getElementById('rx-preview-button').focus();
            return;
        }
        submitting = true;
        cancelPreview();
        state.textContent = 'Saving template…';
    });
    window.addEventListener('beforeunload', event => {
        if (dirty && !submitting) { event.preventDefault(); event.returnValue = ''; }
    });
    window.addEventListener('pageshow', event => {
        submitting = false;
        syncCustomFont();
        if (event.persisted) { markStale(); state.textContent = 'Refresh preview to check this restored draft'; }
    });
    form.elements.preset.addEventListener('change', () => {
        if (submitting) return;
        const preset = presets[form.elements.preset.value];
        if (!preset) return;
        ['accent', 'secondary', 'layout', 'sidebar'].forEach(key => { form.elements[key].value = preset[key]; });
        markDirty();
        preview();
    });
    document.getElementById('rx-preview-button').addEventListener('click', preview);
    if (dirty) markDirty();
    preview();
})();
