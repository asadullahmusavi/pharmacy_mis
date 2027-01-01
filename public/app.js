const search = document.querySelector('.search');
search?.addEventListener('input', () => {
    for (const row of document.querySelectorAll('[data-filter]')) {
        row.hidden = !row.textContent.toLowerCase().includes(search.value.trim().toLowerCase());
    }
});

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
        let total = 0, rx = false;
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
    form.onsubmit = () => { document.querySelector('#checkout').disabled = true; };
    render();
}
