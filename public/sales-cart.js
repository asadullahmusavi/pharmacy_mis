'use strict';
// The server validates every amount and stock allocation; this is review assistance only.
(() => {
    const form = document.querySelector('#sale');
    if (!form) return;
    const cart = new Map();
    const lines = document.querySelector('#lines');
    const paid = form.elements.paid;
    const review = document.querySelector('#review');
    const search = document.querySelector('.search');
    const checkout = document.querySelector('#checkout');
    const message = document.querySelector('#cart-message');
    const buttons = [...document.querySelectorAll('.add[data-product]')];
    const products = new Map(buttons.map(button => {
        const product = JSON.parse(button.dataset.product);
        return [String(product.id), {...product, available:!button.disabled}];
    }));
    const money = value => Number(value).toLocaleString('en-US') + ' AFN';
    const say = text => { message.textContent = text; message.hidden = !text; };
    let reviewed = null;
    const signature = () => JSON.stringify({items:[...cart.values()].map(p => [p.id,p.qty,p.price]), paid:paid.value, rx:form.elements.rx.disabled ? '' : form.elements.rx.value});
    const validQuantity = p => p.available && Number.isSafeInteger(p.qty) && p.qty >= 1 && p.qty <= Math.min(Number(p.stock),10000);
    function balance() {
        const total = Number(form.elements.expected.value);
        const cash = Number(paid.value);
        const valid = cart.size > 0 && cart.size <= 100 && [...cart.values()].every(validQuantity)
            && Number.isSafeInteger(total) && total > 0 && total <= 1e12
            && paid.value.trim() !== '' && Number.isSafeInteger(cash) && cash >= total && cash <= 1e12;
        const difference = cash - total;
        document.querySelector('#change').textContent = Number.isFinite(difference)
            ? (difference < 0 ? 'Due ' + money(-difference) : 'Change ' + money(difference))
            : 'Enter a whole AFN cash amount.';
        checkout.disabled = !valid;
    }
    function update() {
        let total = 0, rx = Boolean(document.querySelector('#include-rx')?.checked);
        for (const p of cart.values()) {
            if (Number.isFinite(p.qty) && p.qty > 0) total += Number(p.price) * p.qty;
            rx ||= Boolean(Number(p.restricted));
        }
        form.elements.expected.value = Number.isFinite(total) ? total : 0;
        form.elements.rx.required = rx;
        form.elements.rx.disabled = !rx;
        document.querySelector('#rx').hidden = !rx;
        document.querySelector('#total').textContent = money(Number.isFinite(total) ? total : 0);
        balance();
    }
    function render() {
        lines.textContent = cart.size ? '' : 'Select a product to begin.';
        for (const p of cart.values()) {
            const row = document.createElement('div');
            row.className = 'item';
            const name = document.createElement('div');
            name.textContent = p.name + ' · ' + p.unit + ' × ' + money(p.price);
            const available = document.createElement('small');
            available.textContent = p.available ? Number(p.stock).toLocaleString('en-US') + ' usable units available' : 'Unavailable. Remove this item or ask an authorized staff member.';
            if (!p.available || p.qty > Number(p.stock)) available.className = 'field-error';
            name.append(available);
            const id = document.createElement('input');
            Object.assign(id,{type:'hidden',name:'items[' + p.id + '][id]',value:p.id});
            const price = document.createElement('input');
            Object.assign(price,{type:'hidden',name:'items[' + p.id + '][price]',value:p.price});
            const qty = document.createElement('input');
            Object.assign(qty,{type:'number',min:1,max:Math.max(0,Math.min(Number(p.stock),10000)),step:1,
                value:p.qty,required:true,name:'items[' + p.id + '][qty]'});
            qty.setAttribute('aria-label','Quantity for ' + p.name);
            if (!p.available) qty.setCustomValidity('This product is unavailable. Remove it before continuing.');
            qty.addEventListener('input',() => {p.qty = Number(qty.value); update();});
            const remove = document.createElement('button');
            Object.assign(remove,{type:'button',textContent:'×',className:'quiet',title:'Remove ' + p.name});
            remove.setAttribute('aria-label','Remove ' + p.name);
            remove.addEventListener('click',() => {cart.delete(String(p.id)); render(); say('Item removed. Review the updated total.');});
            row.append(name,id,price,qty,remove);
            lines.append(row);
        }
        update();
    }
    // Preserve rejected quantities exactly. Never silently shrink or discard a failed basket.
    let restored = false;
    const previous = JSON.parse(lines.dataset.old || '[]');
    for (const item of Object.values(previous || {})) {
        const key = String(item.id);
        if (!/^[1-9][0-9]*$/.test(key)) continue;
        const product = products.get(key) || {id:item.id,name:'Unavailable product #' + key,unit:'unit',stock:0,price:Number(item.price)||0,restricted:0,available:false};
        cart.set(key,{...product,qty:Number(item.qty)});
        restored = true;
    }
    function add(button) {
        const product = products.get(String(JSON.parse(button.dataset.product).id));
        if (!product?.available) {say('This product cannot be added with your current access or stock.'); return;}
        const key = String(product.id);
        if (!cart.has(key) && cart.size >= 100) {say('A sale supports up to 100 different products.'); return;}
        const quantity = (cart.get(key)?.qty || 0) + 1;
        if (!Number.isSafeInteger(quantity) || quantity > Math.min(Number(product.stock),10000)) {say('Quantity limit reached for ' + product.name + '. Review the basket.'); return;}
        cart.set(key,{...product,qty:quantity});
        render();
        say(product.name + ' added to the basket.');
    }
    buttons.forEach(button => button.addEventListener('click',() => add(button)));
    search?.addEventListener('keydown',event => {
        if (event.key !== 'Enter') return;
        event.preventDefault();
        const value = search.value.trim();
        const match = buttons.find(button => JSON.parse(button.dataset.product).sku === value);
        if (!match) {say('No exact SKU found. Check the barcode or select a search result.'); return;}
        if (match.disabled) {say('This SKU has no usable stock or requires an authorized staff member.'); return;}
        add(match); search.value = ''; search.dispatchEvent(new Event('input',{bubbles:true}));
    });
    paid.addEventListener('input',balance);
    document.querySelector('#include-rx')?.addEventListener('change',update);
    form.addEventListener('input',() => {
        if (review.open) {review.close(); reviewed = null; say('Sale details changed. Review the updated payment again.');}
    });
    form.addEventListener('submit',event => {
        balance();
        if (checkout.disabled || !form.reportValidity()) {event.preventDefault(); return;}
        if (review.open && event.submitter?.id === 'confirm-sale' && reviewed === signature()) return;
        event.preventDefault();
        const summary = document.querySelector('#basket-review');
        summary.replaceChildren();
        for (const p of cart.values()) {
            const row = document.createElement('div');
            row.className = 'item';
            row.textContent = p.qty + ' × ' + p.name + ' (' + p.unit + ')';
            const amount = document.createElement('span'); amount.textContent = money(p.qty * Number(p.price));
            row.append(amount); summary.append(row);
        }
        document.querySelector('#payment-summary').textContent = 'Total ' + document.querySelector('#total').textContent + ' · Cash ' + money(Number(paid.value)) + ' · ' + document.querySelector('#change').textContent;
        reviewed = signature();
        if (!review.open) review.showModal();
    });
    render();
    if (restored) say('Your previous basket is restored without reducing quantities. Prices and availability were refreshed; review every item before confirming.');
})();
