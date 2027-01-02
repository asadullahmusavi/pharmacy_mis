'use strict';
// Page-local enhancement. No patient data is written to browser storage or analytics.
(() => {
    const form = document.getElementById('rx-copy-form');
    if (!form) return;
    const summary = document.getElementById('rx-errors');
    const save = document.getElementById('rx-save');
    const confirmed = form.elements.confirmed;
    const directions = [...form.querySelectorAll('[data-rx-directions]')];
    const clinical = [...form.querySelectorAll('[name^="clinical["]')];
    const fields = new Map([...form.elements].filter(field => field.name && field.type !== 'hidden')
        .map(field => [field.name.replace(/\[([^\]]+)\]/g, '.$1'), field]));
    let busy = false, dirty = false, locked = directions.length === 0, needsToken = false, errors = {};
    form.noValidate = true;
    const target = key => fields.get(key) || (key === 'directions' ? directions[0] || document.getElementById('rx-directions') :
        key === 'clinical' ? clinical[0] : null);
    const focus = field => {
        if (!field) return;
        field.closest('details')?.setAttribute('open', '');
        field.focus();
        field.scrollIntoView({block:'center', behavior:'auto'});
    };
    const hasClinical = () => clinical.some(field => field.value.trim() !== '');
    const included = () => directions.filter(field => field.value.trim() !== '');

    function showErrors(messages, moveFocus = true, message = 'Your entries are still here. Correct these fields and check the confirmation again.') {
        errors = messages;
        fields.forEach(field => field.removeAttribute('aria-invalid'));
        form.querySelectorAll('[data-rx-error-for]').forEach(node => { node.textContent = ''; node.hidden = true; });
        const list = summary.querySelector('ul');
        list.replaceChildren();
        summary.querySelector('p').textContent = message;
        Object.entries(messages).forEach(([key, values]) => {
            const field = target(key);
            const texts = Array.isArray(values) ? values.map(String) : [String(values)];
            const inline = [...form.querySelectorAll('[data-rx-error-for]')].find(node => node.dataset.rxErrorFor === key);
            if (inline) { inline.textContent = texts.join(' '); inline.hidden = false; }
            if (field) field.setAttribute('aria-invalid', 'true');
            texts.forEach(text => {
                const item = document.createElement('li');
                if (field) {
                    const link = document.createElement('a'); link.href = '#' + field.id; link.textContent = text;
                    link.addEventListener('click', event => { event.preventDefault(); focus(field); }); item.append(link);
                } else item.textContent = text;
                list.append(item);
            });
        });
        summary.hidden = Object.keys(messages).length === 0;
        if (!summary.hidden && moveFocus) { summary.focus(); summary.scrollIntoView({block:'center'}); }
    }

    function validate() {
        const messages = {};
        fields.forEach((field, key) => {
            if (field.disabled || ['button','submit','checkbox'].includes(field.type)) return;
            const value = field.value.trim(), label = field.dataset.rxLabel || 'This field';
            if (field.required && !value) messages[key] = [({
                patient_code:'Keep the suggested patient / visit code, or enter the existing code from your register.',
                prescriber:'Enter the doctor / prescriber name exactly as written on the original.',
                issued:'Choose the issue date written on the original prescription. Do not guess the date.'
            })[key] || label + ' is required.'];
            else if (field.validity.badInput || field.validity.typeMismatch) messages[key] = ['Enter a valid value for ' + label.toLowerCase() + '.'];
            else if (field.validity.rangeOverflow) messages[key] = ['The original issue date cannot be later than the sale date (' + field.max + ').'];
            else if (field.maxLength > 0 && field.value.length > field.maxLength) messages[key] = [label + ' is too long. The limit is ' + field.maxLength + ' characters; do not shorten clinical instructions to bypass it.'];
        });
        if (!included().length) messages.directions = [directions.length
            ? 'In step 2, copy the exact original directions for at least one medicine. Blank medicines are not included on the copy.'
            : 'No dispensed medicines are linked to this sale. Check the sale before preparing a copy.'];
        if (hasClinical() && !form.elements.template_id.value) messages.template_id = ['You entered optional patient / clinical details. Choose a designed print template in step 3 so those details appear, or clear the optional fields.'];
        if (form.elements.template_id.selectedOptions[0]?.disabled) messages.template_id = ['This print design is no longer available. Choose an active design or the standard layout.'];
        if (!confirmed.checked) messages.confirmed = ['Check the confirmation box after comparing the details with the original prescription.'];
        return messages;
    }

    function reflect() {
        const selected = included();
        document.getElementById('rx-item-count').textContent = selected.length + ' of ' + directions.length + ' medicines included';
        document.getElementById('rx-template-notice').hidden = Boolean(form.elements.template_id.value);
        const required = ['patient_code','prescriber','issued'].filter(key => {
            const field = fields.get(key); return field.value.trim() && field.validity.valid;
        }).length + Number(selected.length > 0);
        const ready = required === 4 && (!hasClinical() || Boolean(form.elements.template_id.value));
        document.getElementById('rx-progress').textContent = (ready
            ? 'Required entries are filled. Compare them with the original before saving.'
            : required + ' of 4 required entries filled: patient code, prescriber, date and medicine directions.') +
            ' ' + selected.length + ' of ' + directions.length + ' medicines will appear; blank medicines are excluded.';
        const content = document.getElementById('rx-review-content'); content.replaceChildren();
        const add = (label, value) => {
            const row = document.createElement('div'); row.className = 'rx-review-row';
            const title = document.createElement('b'); title.textContent = label;
            const text = document.createElement('p'); text.dir = 'auto'; text.textContent = value || 'Not entered';
            row.append(title,text); content.append(row);
        };
        ['patient_code','prescriber','issued'].forEach(key => add(fields.get(key).dataset.rxLabel,fields.get(key).value));
        add('Print design',form.elements.template_id.selectedOptions[0]?.textContent || 'Not selected');
        selected.forEach(field => add(field.dataset.rxLabel,field.value));
        clinical.filter(field => field.value.trim()).forEach(field => add(field.dataset.rxLabel,field.value));
    }

    function edited(event) {
        dirty = true;
        if (event.target !== confirmed) confirmed.checked = false;
        const key = event.target.name?.replace(/\[([^\]]+)\]/g, '.$1');
        const remaining = {...errors}; delete remaining[key];
        if (key?.startsWith('directions.')) delete remaining.directions;
        if ((key?.startsWith('clinical.') || key === 'template_id') && (!hasClinical() || form.elements.template_id.value)) delete remaining.template_id;
        showErrors(remaining,false); reflect();
    }
    form.addEventListener('input',edited);
    form.addEventListener('change',edited);
    const code = document.getElementById('rx-use-code'); code.hidden = false;
    code.addEventListener('click',() => {
        form.elements.patient_code.value = form.dataset.suggestedCode;
        form.elements.patient_code.dispatchEvent(new Event('input',{bubbles:true})); focus(form.elements.patient_code);
    });
    document.getElementById('rx-review').hidden = false;
    window.addEventListener('beforeunload',event => {
        if (dirty || busy) { event.preventDefault(); event.returnValue = ''; }
    });

    function recovery(message, login = false) {
        showErrors({_form:[message]},true,'Your entries remain on this page. Do not close or refresh this tab until you have checked the save status.');
        const item = document.createElement('li'), link = document.createElement('a');
        link.href = login ? '/login' : form.action; link.target = '_blank'; link.rel = 'noopener noreferrer';
        link.textContent = login ? 'Sign in in another tab, then return here and try Save again.' : 'Open this prescription in another tab to check whether it was saved.';
        item.append(link); summary.querySelector('ul').append(item);
    }

    form.addEventListener('submit',async event => {
        event.preventDefault();
        if (busy || locked) return;
        const messages = validate();
        if (Object.keys(messages).length) { confirmed.checked = false; showErrors(messages); return; }
        busy = true;
        form.setAttribute('aria-busy','true');
        const original = [...form.elements].map(field => [field,field.disabled]);
        const controller = new AbortController(), timeout = setTimeout(() => controller.abort(),25000);
        save.textContent = 'Saving…';
        try {
            // Reacquire a CSRF token after signing in in a second tab, without losing this form.
            if (needsToken) {
                const fresh = await fetch(form.action,{credentials:'same-origin',cache:'no-store',signal:controller.signal,headers:{Accept:'text/html'}});
                if (fresh.status === 401 || fresh.status === 419 || new URL(fresh.url).pathname === '/login') {
                    recovery('Your session has expired. Sign in in another tab; then return to this form.',true); return;
                }
                if (!fresh.ok) { recovery('The session could not be refreshed. Check the saved record before retrying.'); return; }
                const documentCopy = new DOMParser().parseFromString(await fresh.text(),'text/html');
                const token = documentCopy.querySelector('#rx-copy-form [name="_token"]')?.value;
                if (!token) { recovery('This copy may already be saved, or your access changed. Check the record before continuing.'); return; }
                form.elements._token.value = token; needsToken = false;
            }
            const data = new FormData(form);
            original.forEach(([field]) => { field.disabled = true; });
            const response = await fetch(form.action,{method:'POST',credentials:'same-origin',cache:'no-store',signal:controller.signal,
                headers:{Accept:'application/json','X-Requested-With':'XMLHttpRequest'},body:data});
            if (response.status === 401 || response.status === 419) {
                needsToken = true; recovery('Your session has expired. Sign in in another tab; then return to this form.',true); return;
            }
            if (response.status === 409) {
                locked = true; recovery('This copy is already saved and locked. Review the saved copy; your current entries may differ.'); return;
            }
            if (response.status === 403) { recovery('Your account no longer has permission to save this copy. Ask a manager to check your access.'); return; }
            const body = response.headers.get('content-type')?.includes('application/json') ? await response.json() : null;
            if (response.status === 422 && body?.errors) {
                confirmed.checked = false; showErrors(body.errors); return;
            }
            if (!response.ok || !body?.redirect) { recovery('The save result could not be confirmed. Check the saved record before trying again.'); return; }
            const destination = new URL(body.redirect,location.origin);
            if (destination.href !== new URL(form.action).href) throw new Error('Unexpected redirect');
            dirty = false; busy = false; location.assign(destination.href);
        } catch {
            recovery('The connection was interrupted or timed out. The save may have completed; check the record before trying again.');
        } finally {
            clearTimeout(timeout); busy = false; form.removeAttribute('aria-busy');
            original.forEach(([field,disabled]) => { field.disabled = disabled; });
            save.disabled = locked; save.textContent = locked ? 'Copy unavailable for editing' : 'Save verified copy';
        }
    });
    try { errors = JSON.parse(summary.dataset.rxErrors || '{}'); } catch { errors = {}; }
    reflect();
    if (Object.keys(errors).length) { dirty = true; showErrors(errors); }
})();
