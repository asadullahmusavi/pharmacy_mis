'use strict';
(() => {
    const form = document.querySelector('#purchase-form');
    if (!form) return;
    const body = form.querySelector('#purchase-lines');
    const add = form.querySelector('#add-purchase-line');
    const preview = form.querySelector('#purchase-preview');
    const count = form.querySelector('#purchase-line-count');
    const renumber = () => {
        [...body.rows].forEach((row, index) => {
            row.querySelectorAll('[name]').forEach(input => { input.name = input.name.replace(/^lines\[[^\]]+\]/, `lines[${index}]`); });
            const remove = row.querySelector('[data-remove-line]');
            remove.disabled = body.rows.length === 1;
            remove.setAttribute('aria-label', 'Remove invoice line ' + (index + 1));
        });
        add.disabled = body.rows.length >= 100;
        if (count) count.textContent = body.rows.length + (body.rows.length === 1 ? ' line' : ' lines');
    };
    const update = () => {
        let total = Number(form.elements.freight.value || 0);
        let valid = Number.isSafeInteger(total) && total >= 0;
        for (const row of body.rows) {
            const field = name => row.querySelector(`[name$="[${name}]"]`);
            const cost = Number(field('cost').value), qty = Number(field('qty').value), discount = Number(field('discount').value);
            const net = cost * qty - discount;
            field('discount').setCustomValidity(discount > cost * qty ? 'The line discount cannot exceed quantity multiplied by unit cost.' : '');
            valid &&= [cost, qty, discount, net].every(Number.isSafeInteger) && cost >= 0 && qty > 0 && discount >= 0 && net >= 0;
            total += net;
        }
        const paid = Number(form.elements.paid.value || 0);
        form.elements.paid.setCustomValidity(Number.isSafeInteger(total) && paid > total ? 'Cash paid cannot exceed the invoice total.' : '');
        valid &&= Number.isSafeInteger(total) && total <= 1000000000000 && Number.isSafeInteger(paid) && paid >= 0 && paid <= total;
        preview.textContent = valid ? `Total ${total.toLocaleString('en-US')} AFN · Payable ${(total-paid).toLocaleString('en-US')} AFN` : 'Review quantities, discounts and payment.';
    };
    add.addEventListener('click', () => {
        if (body.rows.length >= 100) return;
        const row = body.rows[0].cloneNode(true);
        row.querySelectorAll('.field-error').forEach(error => error.remove());
        row.querySelectorAll('input, select').forEach(input => {
            input.removeAttribute('aria-invalid'); input.removeAttribute('aria-describedby');
            input.setCustomValidity('');
            input.value = input.tagName === 'SELECT' ? '' : (input.name.endsWith('[qty]') ? '1' : (input.type === 'number' ? '0' : ''));
        });
        body.append(row); renumber(); update(); row.querySelector('select').focus();
    });
    body.addEventListener('click', event => {
        const button = event.target.closest('[data-remove-line]');
        if (button && body.rows.length > 1) { button.closest('tr').remove(); renumber(); update(); add.focus(); }
    });
    form.addEventListener('input', update);
    form.addEventListener('change', update);
    renumber(); update();
})();
