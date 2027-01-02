'use strict';
// No automatic previews, draft storage, telemetry or credentials in preview requests.
(() => {
    const form = document.getElementById('rx-template-form');
    if (!form) return;
    const dialog = document.getElementById('rx-preview-dialog');
    const panel = document.getElementById('rx-preview-panel');
    const host = document.getElementById('rx-preview-host');
    const state = document.getElementById('rx-preview-state');
    const error = document.getElementById('rx-preview-error');
    const recovery = document.getElementById('rx-preview-recovery');
    const refresh = document.getElementById('rx-preview-refresh');
    const designState = document.getElementById('rx-design-state');
    const customFont = form.elements.custom_font;
    const presets = JSON.parse(form.dataset.presets);
    let controller, serial = 0, submitting = false, needsToken = false;
    let dirty = form.dataset.hasErrors === '1', opener = null, errorField = null;
    function reveal(field) {
        for (let parent = field?.parentElement; parent; parent = parent.parentElement) {
            if (parent.tagName === 'DETAILS') parent.open = true;
        }
    }
    function syncCustomFont() {
        const enabled = [form.elements.title_font.value, form.elements.body_font.value].includes('custom');
        customFont.disabled = !enabled;
        customFont.required = enabled;
    }
    function markDirty() {
        dirty = true;
        designState.textContent = 'Unsaved changes';
        designState.dataset.dirty = 'true';
    }
    function cancelPreview() {
        ++serial;
        controller?.abort();
        controller = null;
        // Removing the browsing context stops print layout, scripts and font work as well as hiding it.
        host.replaceChildren();
        panel.dataset.stale = 'true';
        panel.removeAttribute('aria-busy');
        refresh.disabled = false;
    }
    function expired(response) {
        return response.status === 401 || response.status === 419 ||
            (response.url && new URL(response.url, location.origin).pathname === '/login');
    }
    function sessionError() {
        needsToken = true;
        recovery.hidden = false;
        return new Error('Your session expired. Sign in in another tab, then select Refresh preview. Your edits remain here.');
    }
    function showPreview() {
        if (!dialog.open) {
            opener = document.activeElement;
            dialog.showModal();
            document.body.classList.add('studio-preview-open');
        }
    }
    async function preview() {
        if (submitting) return;
        syncCustomFont();
        showPreview();
        cancelPreview();
        const run = serial;
        const requestController = new AbortController();
        controller = requestController;
        const signal = requestController.signal;
        const timeout = setTimeout(() => requestController.abort(), 15000);
        const current = () => run === serial && dialog.open && !submitting;
        state.textContent = 'Loading preview…';
        panel.setAttribute('aria-busy', 'true');
        refresh.disabled = true;
        error.hidden = true;
        recovery.hidden = true;
        errorField = null;
        try {
            if (needsToken) {
                const fresh = await fetch(location.href, {credentials: 'same-origin', cache: 'no-store', signal, headers: {Accept: 'text/html'}});
                if (!current()) return;
                if (expired(fresh)) throw sessionError();
                if (!fresh.ok) throw new Error('Your session could not refresh. Check your access in another tab; your edits remain here.');
                const parsed = new DOMParser().parseFromString(await fresh.text(), 'text/html');
                if (!current()) return;
                const token = parsed.querySelector('#rx-template-form [name="_token"]')?.value;
                if (!token) throw new Error('This editor is no longer available. Check your access before saving.');
                // Never replace the draft or its optimistic-lock version when recovering a session.
                form.elements._token.value = token;
                needsToken = false;
            }
            const data = new FormData(form);
            ['actor_password', 'identity_confirmed', 'name', 'version', 'is_active', 'is_default'].forEach(key => data.delete(key));
            const response = await fetch('/prescription-templates/preview', {
                method: 'POST', body: data, credentials: 'same-origin', cache: 'no-store',
                headers: {Accept: 'application/json'}, signal
            });
            if (!current()) return;
            if (expired(response)) throw sessionError();
            if (!response.ok) {
                const body = await response.json().catch(() => ({}));
                if (!current()) return;
                Object.keys(body.errors || {}).forEach(name => {
                    const field = [...form.elements].find(field => field.name === name && field.type !== 'hidden');
                    if (field) { field.setAttribute('aria-invalid', 'true'); reveal(field); errorField ||= field; }
                });
                const messages = Object.values(body.errors || {}).flat().filter(value => typeof value === 'string');
                throw new Error(messages.join(' ') || (response.status === 403 ? 'Your account cannot preview templates. Check your permissions.' : 'Preview unavailable. Close it to continue editing, or try again.'));
            }
            if (!response.headers.get('content-type')?.includes('text/html')) throw new Error('Unexpected preview response. Your edits remain here; try again.');
            const html = await response.text();
            if (!current()) return;
            const parsed = new DOMParser().parseFromString(html, 'text/html');
            if (!parsed.querySelector('body.rx-document[data-mode="preview"]')) throw new Error('The server did not return a template preview. Your edits remain here; check your session and try again.');
            const frame = document.createElement('iframe');
            frame.id = 'rx-preview-frame';
            frame.title = 'Prescription template print preview';
            frame.setAttribute('sandbox', 'allow-scripts allow-same-origin allow-modals');
            frame.referrerPolicy = 'no-referrer';
            frame.srcdoc = html;
            host.replaceChildren(frame);
            panel.dataset.stale = 'false';
            state.textContent = 'Preview loaded — check the layout and font warnings below. Nothing has been saved.';
        } catch (exception) {
            if (!current()) return;
            error.textContent = exception.name === 'AbortError' ? 'Preview timed out. Your edits remain here. Check the connection and try again.' : exception.message;
            error.hidden = false;
            state.textContent = 'Preview needs attention';
        } finally {
            clearTimeout(timeout);
            if (run === serial) { panel.removeAttribute('aria-busy'); refresh.disabled = false; }
        }
    }
    function edited(event) {
        if (submitting) return;
        const name = event.target.name;
        if (['actor_password', 'identity_confirmed', '_token'].includes(name)) return;
        markDirty();
        form.elements.identity_confirmed.checked = false;
        event.target.removeAttribute('aria-invalid');
        if (['title_font', 'body_font'].includes(name)) syncCustomFont();
        // Deliberately no fetch, iframe or document layout while typing or selecting settings.
    }
    form.addEventListener('input', edited);
    form.addEventListener('change', edited);
    form.elements.preset.addEventListener('change', () => {
        const preset = presets[form.elements.preset.value];
        if (!preset || submitting) return;
        ['accent', 'secondary', 'layout', 'sidebar'].forEach(key => { form.elements[key].value = preset[key]; });
    });
    form.addEventListener('submit', event => {
        if (event.defaultPrevented) return;
        if (submitting) { event.preventDefault(); return; }
        syncCustomFont();
        const invalid = [...form.elements].filter(field => field.willValidate && !field.validity.valid);
        if (invalid.length) {
            event.preventDefault();
            invalid.forEach(reveal);
            invalid[0].focus();
            invalid[0].reportValidity();
            return;
        }
        if (needsToken) {
            event.preventDefault();
            showPreview();
            error.textContent = sessionError().message;
            error.hidden = false;
            state.textContent = 'Sign in before saving';
            return;
        }
        submitting = true;
        cancelPreview();
    });
    document.querySelectorAll('[data-preview-open]').forEach(button => {
        if (typeof dialog.showModal !== 'function') return;
        button.hidden = false;
        button.addEventListener('click', preview);
    });
    document.querySelectorAll('[data-preview-close]').forEach(button => button.addEventListener('click', () => dialog.close()));
    refresh.addEventListener('click', preview);
    dialog.addEventListener('close', () => {
        cancelPreview();
        document.body.classList.remove('studio-preview-open');
        const target = errorField || opener, correctingError = Boolean(errorField);
        errorField = null;
        if (target?.isConnected) { reveal(target); target.focus({preventScroll: !correctingError}); }
    });
    window.addEventListener('beforeunload', event => {
        if (dirty && !submitting) { event.preventDefault(); event.returnValue = ''; }
    });
    window.addEventListener('pagehide', cancelPreview);
    window.addEventListener('pageshow', event => {
        submitting = false;
        syncCustomFont();
        if (event.persisted && dialog.open) dialog.close();
    });
    syncCustomFont();
    if (dirty) markDirty();
    form.dataset.studioEnhanced = 'true';
})();
