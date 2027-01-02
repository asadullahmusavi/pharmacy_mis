const search = document.querySelector('.search');
const low = document.querySelector('#low');
function filterRows() {
    if (!search) return;
    let count = 0;
    const terms = search.value.trim().toLocaleLowerCase().split(/\s+/).filter(Boolean);
    for (const row of document.querySelectorAll('[data-filter]')) {
        const text = (row.dataset.search || row.textContent).toLocaleLowerCase();
        row.hidden = (low?.checked && row.dataset.low !== '1') || !terms.every(term => text.includes(term));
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

// Checkout has its own page-local module; keep BFCache refresh protection below.
const form = document.querySelector('#sale');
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
        point.onfocus = point.onmouseenter = point.onclick = () => {readout.textContent = point.dataset.hint;};
        point.onblur = point.onmouseleave = () => {readout.textContent = original;};
    }
}
function startLoading() {document.body.classList.add('busy');}
document.addEventListener('submit', event => {
    if (event.defaultPrevented) return;
    if (event.target.hasAttribute('aria-busy')) {event.preventDefault(); return;}
    event.target.setAttribute('aria-busy','true');
    if (event.submitter) {event.submitter.classList.add('waiting'); event.submitter.disabled = true;}
    startLoading();
});
document.addEventListener('click',event => {
    const link = event.target.closest('a[href]');
    if (link && !event.defaultPrevented && !event.ctrlKey && !event.metaKey && !event.shiftKey && !link.target && !link.hash && link.origin === location.origin) startLoading();
});
window.addEventListener('pageshow',event => {
    document.body.classList.remove('busy');
    document.querySelectorAll('form[aria-busy]').forEach(f=>f.removeAttribute('aria-busy'));
    document.querySelectorAll('.waiting').forEach(b=>{b.disabled=false; b.classList.remove('waiting');});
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
        for (const page of pages) if (page.textContent.toLowerCase().includes(term)) matches.append(page.cloneNode(true));
    }
    showMatches(); input.addEventListener('input',showMatches);
    document.addEventListener('keydown',event=>{
        if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase()==='k') {
            event.preventDefault();
            if (!document.querySelector('dialog[open]')) finder.showModal();
            if (finder.open) input.select();
        }
    });
    const clock = document.querySelector('.local time');
    const format = new Intl.DateTimeFormat('en-GB',{timeZone:'Asia/Kabul',hour:'2-digit',minute:'2-digit'});
    const tick = () => {clock.textContent = format.format(new Date());};
    tick(); setInterval(tick,15000);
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
