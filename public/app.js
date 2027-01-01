const search = document.querySelector('.search');
const low = document.querySelector('#low');
function filterRows() {
    if (!search) return;
    let count = 0;
    for (const row of document.querySelectorAll('[data-filter]')) {
        row.hidden = (low?.checked && row.dataset.low !== '1') || !row.textContent.toLowerCase().includes(search.value.trim().toLowerCase());
        if (!row.hidden) count++;
    }
    const empty = document.querySelector('#no-results');
    if (empty) empty.hidden = count > 0;
}
if (search && document.querySelector('[data-filter]')) {
    const empty = document.createElement('p');
    empty.id = 'no-results';
    empty.setAttribute('role','status');
    empty.textContent = 'No matching results. Try a different search or filter.';
    search.closest('section').append(empty);
    search.addEventListener('input',filterRows);
    low?.addEventListener('change',filterRows);
    filterRows();
}

const form = document.querySelector('#sale');
if (form) {
    const cart = new Map();
    const lines = document.querySelector('#lines');
    const paid = form.elements.paid;
    const money = n => n.toLocaleString('en-US') + ' AFN';
    function balance() {
        const difference = Number(paid.value) - Number(form.elements.expected.value);
        document.querySelector('#change').textContent = difference < 0
            ? 'Due ' + money(-difference) : 'Change ' + money(difference);
        document.querySelector('#checkout').disabled = difference < 0 || !cart.size;
    }
    function update() {
        let total = 0, rx = Boolean(document.querySelector('#include-rx')?.checked);
        for (const p of cart.values()) {
            total += p.price * p.qty;
            rx ||= Boolean(Number(p.restricted));
        }
        form.elements.expected.value = total;
        form.elements.rx.required = rx;
        form.elements.rx.disabled = !rx;
        document.querySelector('#rx').hidden = !rx;
        document.querySelector('#total').textContent = money(total);
        balance();
    }
    function render() {
        lines.textContent = cart.size ? '' : 'Select a product to begin.';
        for (const p of cart.values()) {
            const row = document.createElement('div');
            row.className = 'item';
            const name = document.createElement('div');
            name.textContent = p.name + ' · ' + p.unit + ' × ' + money(p.price);
            const id = document.createElement('input');
            id.type = 'hidden';
            id.name = 'items[' + p.id + '][id]';
            id.value = p.id;
            const qty = document.createElement('input');
            Object.assign(qty, {type:'number', min:1, max:Math.min(p.stock,10000),
                value:p.qty, required:true, name:'items[' + p.id + '][qty]'});
            qty.setAttribute('aria-label', 'Quantity for ' + p.name);
            qty.oninput = () => {p.qty = Number(qty.value); update();};
            const remove = document.createElement('button');
            Object.assign(remove,{type:'button',textContent:'×',className:'quiet',title:'Remove ' + p.name});
            remove.onclick = () => {cart.delete(p.id); render();};
            row.append(name,id,qty,remove);
            lines.append(row);
        }
        update();
    }
    const previous = JSON.parse(lines.dataset.old);
    const buttons = [...document.querySelectorAll('.add:not(:disabled)')];
    for (const button of buttons) {
        const p = JSON.parse(button.dataset.product);
        const limit = Math.min(10000,p.stock);
        if (previous?.[p.id]?.qty) {
            p.qty = Math.min(limit, Number(previous[p.id].qty));
            cart.set(p.id,p);
        }
        button.onclick = () => {
            p.qty = Math.min(limit, (cart.get(p.id)?.qty || 0)+1);
            cart.set(p.id,p);
            render();
        };
    }
    search.onkeydown = event => {
        if (event.key !== 'Enter') return;
        const match = buttons.find(b => JSON.parse(b.dataset.product).sku === search.value.trim());
        if (match) {match.click(); search.value = ''; search.dispatchEvent(new Event('input'));}
    };
    paid.oninput = balance;
    document.querySelector('#include-rx')?.addEventListener('change',update);
    const review = document.querySelector('#review');
    form.addEventListener('submit',event => {
        if (review.open && event.submitter?.id === 'confirm-sale') return;
        event.preventDefault();
        if (!cart.size || Number(paid.value) < Number(form.elements.expected.value)) return;
        const summary = document.querySelector('#basket-review');
        summary.replaceChildren();
        for (const p of cart.values()) {
            const row = document.createElement('div');
            row.className = 'item';
            row.textContent = p.qty + ' × ' + p.name + ' (' + p.unit + ')';
            const amount = document.createElement('span');
            amount.textContent = money(p.qty * p.price);
            row.append(amount);
            summary.append(row);
        }
        document.querySelector('#payment-summary').textContent =
            'Total ' + document.querySelector('#total').textContent + ' · Cash ' +
            money(Number(paid.value)) + ' · ' + document.querySelector('#change').textContent;
        if (!review.open) review.showModal();
    });
    render();
}

for (const trigger of document.querySelectorAll('[data-open]')) {
    trigger.onclick = () => document.getElementById(trigger.dataset.open).showModal();
}
for (const button of document.querySelectorAll('[data-close]')) {
    button.onclick = () => button.closest('dialog').close();
}
const retry = document.querySelector('dialog[data-reopen]');
if (retry) {
    const previous = JSON.parse(retry.dataset.previous);
    retry.querySelectorAll('input:not([type=hidden]),select').forEach(field => {
        if (Object.hasOwn(previous,field.name)) field.value = previous[field.name] ?? '';
    });
    retry.showModal();
}
const menu = document.querySelector('.menu-toggle');
if (menu) {
    menu.addEventListener('click',() => {
        menu.setAttribute('aria-expanded',String(menu.getAttribute('aria-expanded') !== 'true'));
    });
    document.addEventListener('keydown',event=>{
        if (event.key === 'Escape' && menu.getAttribute('aria-expanded') === 'true') {
            menu.setAttribute('aria-expanded','false');
            menu.focus();
        }
    });
}

const readout = document.querySelector('#readout');
if (readout) {
    const original = readout.textContent;
    for (const point of document.querySelectorAll('.point')) {
        point.onfocus = point.onmouseenter = point.onclick = () => {
            readout.textContent = point.dataset.hint;
        };
        point.onblur = point.onmouseleave = () => {readout.textContent = original;};
    }
}
function startLoading() {
    document.body.classList.add('busy');
}
document.addEventListener('submit', event => {
    if (event.defaultPrevented) return;
    if (event.target.hasAttribute('aria-busy')) {
        event.preventDefault();
        return;
    }
    event.target.setAttribute('aria-busy','true');
    if (event.submitter) {
        event.submitter.classList.add('waiting');
        event.submitter.disabled = true;
    }
    startLoading();
});
document.addEventListener('click',event => {
    const link = event.target.closest('a[href]');
    if (link && !event.defaultPrevented && !event.ctrlKey && !event.metaKey &&
        !event.shiftKey && !link.target && !link.hash && link.origin === location.origin) startLoading();
});
window.addEventListener('pageshow',event => {
    document.body.classList.remove('busy');
    document.querySelectorAll('form[aria-busy]').forEach(f=>f.removeAttribute('aria-busy'));
    document.querySelectorAll('.waiting').forEach(b=>{
        b.disabled=false;
        b.classList.remove('waiting');
    });
    if (event.persisted && (form || location.pathname.startsWith('/prescriptions'))) location.reload();
});

const finder = document.getElementById('find');
if (finder) {
    const input = finder.querySelector('input');
    const matches = document.querySelector('#matches');
    const pages = [...document.querySelectorAll('nav a')];
    function showMatches() {
        const term = input.value.trim().toLowerCase();
        matches.replaceChildren();
        for (const page of pages) {
            if (page.textContent.toLowerCase().includes(term)) {
                matches.append(page.cloneNode(true));
            }
        }
    }
    showMatches();
    input.addEventListener('input',showMatches);
    document.addEventListener('keydown',event=>{
        if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase()==='k') {
            event.preventDefault();
            if (!document.querySelector('dialog[open]')) finder.showModal();
            if (finder.open) input.select();
        }
    });
    const clock = document.querySelector('.local time');
    const format = new Intl.DateTimeFormat('en-GB',{timeZone:'Asia/Kabul', hour:'2-digit',minute:'2-digit'});
    const tick = () => {clock.textContent = format.format(new Date());};
    tick();
    setInterval(tick,15000);
}
const reveal = document.querySelector('#reveal');
if (reveal) {
    reveal.onclick = () => {
        const password = document.querySelector('#password');
        const hidden = password.type === 'password';
        password.type = hidden ? 'text' : 'password';
        reveal.setAttribute('aria-label',hidden?'Hide password':'Show password');
    };
}
