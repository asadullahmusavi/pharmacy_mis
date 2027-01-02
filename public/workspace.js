'use strict';
// Progressive UI enhancements only. The server remains authoritative for every posting.
(() => {
    const announce = document.querySelector('#ui-announcement');
    const money = value => Number(value).toLocaleString('en-US') + ' AFN';
    const say = message => { if (announce) announce.textContent = message; };
    const menu = document.querySelector('.menu-toggle');
    document.addEventListener('click', event => {
        if (menu && menu.getAttribute('aria-expanded') === 'true' && !event.target.closest('aside')) {
            menu.setAttribute('aria-expanded', 'false');
        }
    });
    document.addEventListener('keydown', event => {
        if (event.key !== 'F2' || document.querySelector('dialog[open]')) return;
        // Do not navigate away from a form that the user is editing.
        if (location.pathname !== '/pos' && event.target.closest('form')) return;
        event.preventDefault();
        if (location.pathname === '/pos') document.querySelector('.search')?.focus();
        else location.assign('/pos');
    });
    const warning = document.querySelector('#connection-warning');
    const connection = () => { if (warning) warning.hidden = navigator.onLine; };
    window.addEventListener('online', connection);
    window.addEventListener('offline', connection);
    connection();

    // Keyboard-scrollable table regions; never force the entire page wider.
    document.querySelectorAll('.table').forEach((region, index) => {
        if (region.closest('.paper')) return;
        region.tabIndex = 0;
        region.setAttribute('role', 'region');
        region.setAttribute('aria-label', (region.closest('section, details')?.querySelector('h2, summary')?.textContent.trim() || 'Records') + ' table');
        const headers = [...region.querySelectorAll('thead th')].map(th => th.textContent.trim());
        region.querySelectorAll('tbody tr').forEach(row => {
            [...row.cells].forEach((cell, i) => { if (!cell.dataset.label) cell.dataset.label = headers[i] || ''; });
        });
    });
    const existingSearch = document.querySelector('.search');
    const low = document.querySelector('#low');
    const resultCount = document.querySelector('[data-result-count]');
    const countResults = () => {
        const rows = [...document.querySelectorAll('[data-filter]')];
        if (resultCount) resultCount.textContent = rows.filter(row => !row.hidden).length + ' of ' + rows.length + ' products';
    };
    existingSearch?.addEventListener('input', countResults);
    low?.addEventListener('change', countResults);
    document.querySelector('[data-clear-filters]')?.addEventListener('click', () => {
        if (existingSearch) existingSearch.value = '';
        if (low) low.checked = false;
        existingSearch?.dispatchEvent(new Event('input', { bubbles: true }));
        existingSearch?.focus();
    });
    countResults();
    document.querySelectorAll('[data-table-search]').forEach(input => {
        const table = document.getElementById(input.dataset.tableSearch);
        if (!table) return;
        const rows = [...table.querySelectorAll('[data-search-row]')];
        const counter = document.querySelector('[data-count-for="' + table.id + '"]');
        const empty = document.querySelector('[data-empty-for="' + table.id + '"]');
        const filter = () => {
            const term = input.value.trim().toLocaleLowerCase();
            rows.forEach(row => { row.hidden = !row.textContent.toLocaleLowerCase().includes(term); });
            const visible = rows.filter(row => !row.hidden).length;
            if (counter) counter.textContent = visible + ' of ' + rows.length + ' records on this page';
            if (empty) empty.hidden = visible !== 0 || rows.length === 0;
        };
        input.addEventListener('input', filter);
        filter();
    });

    const sale = document.querySelector('#sale');
    if (sale) {
        const basket = document.querySelector('#lines');
        const paid = sale.elements.paid;
        const count = document.querySelector('[data-cart-count]');
        const exact = document.querySelector('#exact-cash');
        const reflectBasket = () => {
            const quantities = [...basket.querySelectorAll('input[type=number]')];
            if (count) count.textContent = quantities.length + (quantities.length === 1 ? ' item' : ' items');
            const total = Number(sale.elements.expected.value);
            if (exact) exact.disabled = total <= 0 || !Number.isSafeInteger(total);
            const change = document.querySelector('#change');
            if (change) change.classList.toggle('is-due', Number(paid.value) < total);
            if (quantities.some(field => !field.validity.valid)) document.querySelector('#checkout').disabled = true;
        };
        exact?.addEventListener('click', () => {
            paid.value = sale.elements.expected.value;
            paid.dispatchEvent(new Event('input', { bubbles: true }));
            paid.focus();
        });
        sale.addEventListener('input', reflectBasket);
        new MutationObserver(reflectBasket).observe(basket, { childList: true });
        document.querySelectorAll('.add').forEach(button => button.addEventListener('click', () => {
            say('Basket updated. Review quantities and payment before completing the sale.');
            reflectBasket();
        }));
        reflectBasket();
    }

    // A single native dialog provides keyboard focus containment and Escape support.
    const review = document.querySelector('#action-review');
    const details = document.querySelector('#action-review-details');
    const post = document.querySelector('#action-post');
    const approved = new WeakSet();
    let pending = null;
    const reviewTitles = {
        '/purchases': 'Review purchase receipt', '/purchases/pay': 'Review supplier payment',
        '/withdraw': 'Review stock withdrawal', '/finance/cash': 'Review cash movement',
        '/finance/close': 'Review period closure', '/stock-ledger/write-down': 'Review inventory write-down'
    };
    const addDetail = (label, value, line = false) => {
        const row = document.createElement('div');
        row.className = 'review-entry' + (line ? ' review-line' : '');
        const key = document.createElement('span');
        const text = document.createElement('span');
        key.textContent = label;
        text.textContent = value;
        row.append(key, text);
        details.append(row);
    };
    const fieldLabel = field => {
        if (field.getAttribute('aria-label')) return field.getAttribute('aria-label');
        const label = field.labels?.[0];
        if (label) {
            const copy = label.cloneNode(true);
            copy.querySelectorAll('input,select,textarea,small,.field-error').forEach(child => child.remove());
            return copy.textContent.trim();
        }
        return field.name.replaceAll('_', ' ');
    };
    document.addEventListener('submit', event => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || !review) return;
        const path = new URL(form.action, location.href).pathname;
        if (!reviewTitles[path] || form.method.toLowerCase() !== 'post') return;
        if (approved.has(form)) { approved.delete(form); return; }
        event.preventDefault();
        event.stopPropagation();
        if (!form.reportValidity() || pending) return;
        details.replaceChildren();
        document.querySelector('#action-review-title').textContent = reviewTitles[path];
        const context = form.dataset.reference || form.closest('dialog')?.querySelector('h2')?.textContent;
        if (context) addDetail('Record', context);
        [...form.elements].forEach(field => {
            if (!field.name || field.disabled || ['hidden','submit','button','password'].includes(field.type) || field.name.startsWith('lines[')) return;
            if (['checkbox','radio'].includes(field.type) && !field.checked) return;
            const value = field.tagName === 'SELECT' ? field.selectedOptions[0]?.textContent.trim() : field.value;
            if (value !== '') addDetail(fieldLabel(field), value || '');
        });
        if (form.id === 'purchase-form') {
            form.querySelectorAll('[data-purchase-line]').forEach((row, i) => {
                const get = name => row.querySelector('[name$="[' + name + ']"]');
                const product = get('product_id').selectedOptions[0]?.textContent.trim();
                addDetail('Line ' + (i + 1), product + ' · Lot ' + get('lot').value + ' · Expiry ' + get('expiry').value +
                    ' · ' + get('qty').value + ' units × ' + money(get('cost').value) + ' · Discount ' + money(get('discount').value), true);
            });
            addDetail('Invoice summary', document.querySelector('#purchase-preview').textContent);
        }
        pending = { form, submitter: event.submitter };
        review.showModal();
        review.querySelector('.dialog-actions [data-close]')?.focus();
    }, true);
    post?.addEventListener('click', () => {
        if (!pending) return;
        const { form, submitter } = pending;
        approved.add(form);
        pending = null;
        review.close();
        form.requestSubmit(submitter && !submitter.disabled ? submitter : undefined);
        approved.delete(form);
    });
    review?.addEventListener('close', () => { pending = null; });

    // Attach server validation messages to their actual controls, including array inputs.
    const errors = document.querySelector('#form-errors');
    if (errors) {
        let messages = {};
        try { messages = JSON.parse(errors.dataset.errors); } catch { /* Summary remains readable. */ }
        let firstField = null;
        Object.entries(messages).forEach(([key, values], index) => {
            const field = [...document.querySelectorAll('input[name],select[name],textarea[name]')].find(input =>
                input.type !== 'hidden' && input.name.replace(/\[([^\]]+)\]/g, '.$1') === key &&
                (!input.closest('dialog') || input.closest('dialog').open));
            if (!field) return;
            firstField ||= field;
            const id = 'server-error-' + index;
            const error = document.createElement('span');
            error.id = id;
            error.className = 'field-error';
            error.textContent = values.join(' ');
            field.insertAdjacentElement('afterend', error);
            field.setAttribute('aria-invalid', 'true');
            field.setAttribute('aria-describedby', [field.getAttribute('aria-describedby'), id].filter(Boolean).join(' '));
            [...errors.querySelectorAll('[data-error-key]')].filter(item => item.dataset.errorKey === key).forEach(item => {
                item.dataset.focusField = 'true';
                item.tabIndex = 0;
                const focus = () => { field.closest('details')?.setAttribute('open', ''); field.focus(); };
                item.addEventListener('click', focus);
                item.addEventListener('keydown', e => { if (e.key === 'Enter') focus(); });
            });
        });
        if (firstField?.closest('dialog[open]')) firstField.focus();
        else if (!document.querySelector('dialog[open]')) errors.focus();
    }
})();
