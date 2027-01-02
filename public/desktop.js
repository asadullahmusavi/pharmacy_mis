'use strict';
// Display and keyboard affordances only: never read or persist baskets, employees or medicines.
(() => {
    if (!document.body.classList.contains('workspace')) return;
    const key = 'pharmacy:desktop-density:v1';
    const status = document.querySelector('#density-status');
    const choices = [...document.querySelectorAll('[name=desktop-density]')];
    const normalize = value => value === 'compact' ? 'compact' : 'comfortable';
    function apply(value, persist = false) {
        const density = normalize(value);
        document.body.dataset.density = density;
        choices.forEach(input => {input.checked = input.value === density;});
        let saved = true;
        if (persist) {try {localStorage.setItem(key,density);} catch {saved = false;}}
        if (status && persist) status.textContent = (density === 'compact' ? 'Compact desktop spacing applied.' : 'Comfortable spacing applied.') +
            (saved ? ' Display preference saved on this browser.' : ' Browser storage is unavailable; this page still uses your choice.');
    }
    let stored = null;
    try {stored = localStorage.getItem(key);} catch { /* Display controls work without storage. */ }
    apply(stored);
    choices.forEach(input => input.addEventListener('change',() => {if (input.checked) apply(input.value,true);}));
    document.querySelector('#reset-density')?.addEventListener('click',() => apply('comfortable',true));
    document.querySelectorAll('[data-desktop-client]').forEach(button => {button.hidden = false;});
    window.addEventListener('storage',event => {if (event.key === key) apply(event.newValue);});

    // Native links retain Tab/Shift+Tab/Enter behavior. Arrow keys are an optional shortcut.
    const finder = document.querySelector('#find');
    const input = finder?.querySelector('input[name=q]');
    finder?.addEventListener('keydown',event => {
        if (event.isComposing) return;
        // Search inputs otherwise consume the first Escape just to clear their value.
        if (event.key === 'Escape' && finder.open) {
            event.preventDefault();
            event.stopPropagation();
            finder.close();
            return;
        }
        if (!['ArrowDown','ArrowUp'].includes(event.key) || event.altKey || event.ctrlKey || event.metaKey || event.shiftKey) return;
        const links = [...finder.querySelectorAll('#drug-matches a,#matches a')].filter(link => link.getClientRects().length > 0);
        if (!links.length) return;
        const index = links.indexOf(document.activeElement);
        if (document.activeElement !== input && index === -1) return;
        event.preventDefault();
        if (document.activeElement === input) links[event.key === 'ArrowDown' ? 0 : links.length-1].focus();
        else if (event.key === 'ArrowUp' && index === 0) input.focus();
        else if (event.key === 'ArrowDown' && index === links.length-1) input.focus();
        else links[index + (event.key === 'ArrowDown' ? 1 : -1)].focus();
    });

    // Desktop navigation is grouped with native details; no permission links are generated here.
    // If browser Back restores a collapsed current section, make its current page discoverable.
    window.addEventListener('pageshow',() => {
        const current = document.querySelector('#navigation [aria-current=page]');
        const group = current?.closest('details');
        if (group) group.open = true;
    });
})();
