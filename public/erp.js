'use strict';
(() => {
    const form = document.querySelector('#purchase-form');
    if (!form) return;
    const body = form.querySelector('#purchase-lines');
    const add = form.querySelector('#add-purchase-line');
    const preview = form.querySelector('#purchase-preview');
    const renumber = () => {
        [...body.rows].forEach((row, index) => {
            row.querySelectorAll('[name]').forEach(input => {
                input.name = input.name.replace(/^lines\[[^\]]+\]/, `lines[${index}]`);
            });
            row.querySelector('[data-remove-line]').disabled = body.rows.length === 1;
        });
        add.disabled = body.rows.length >= 100;
    };
    const update = () => {
        let total = Number(form.elements.freight.value || 0);
        let valid = Number.isSafeInteger(total) && total >= 0;
        for (const row of body.rows) {
            const get = field => Number(row.querySelector(`[name$="[${field}]"]`).value || 0);
            const cost = get('cost'), qty = get('qty'), discount = get('discount');
            const net = cost * qty - discount;
            valid &&= [cost, qty, discount, net].every(Number.isSafeInteger) && qty > 0 && net >= 0;
            total += net;
        }
        const paid = Number(form.elements.paid.value || 0);
        valid &&= Number.isSafeInteger(total) && total <= 1000000000000 && paid >= 0 && paid <= total;
        preview.textContent = valid
            ? `Total ${total.toLocaleString('en-US')} AFN · Payable ${(total - paid).toLocaleString('en-US')} AFN`
            : 'Review quantities, discounts and payment. The server validates all amounts.';
    };
    add.addEventListener('click', () => {
        if (body.rows.length >= 100) return;
        const row = body.rows[0].cloneNode(true);
        row.querySelectorAll('input').forEach(input => {
            input.value = input.name.endsWith('[qty]') ? '1' : (input.type === 'number' ? '0' : '');
        });
        row.querySelector('select').value = '';
        body.append(row);
        renumber(); update();
        row.querySelector('select').focus();
    });
    body.addEventListener('click', event => {
        const button = event.target.closest('[data-remove-line]');
        if (button && body.rows.length > 1) {
            button.closest('tr').remove(); renumber(); update();
        }
    });
    form.addEventListener('input', update);
    renumber(); update();
})();
