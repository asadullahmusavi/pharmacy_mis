'use strict';
// Readiness is entry completion, not clinical validation. Never persist patient input.
(() => {
    const form = document.getElementById('rx-copy-form');
    if (!form) return;
    const medicines = [...form.querySelectorAll('[data-rx-medicine]')];
    const fields = ['patient_code', 'prescriber', 'issued'].map(name => form.elements.namedItem(name));
    const meter = document.getElementById('rx-readiness-meter');
    const label = document.getElementById('rx-readiness-label');
    const readiness = document.getElementById('rx-readiness');
    if (!meter || !label || !readiness) return;
    medicines.forEach(article => {
        const footer = document.createElement('div');
        footer.className = 'rx-medicine-meta';
        const state = document.createElement('span');
        state.dataset.medicineState = '';
        const count = document.createElement('span');
        count.dataset.characterCount = '';
        footer.append(state, count);
        article.append(footer);
    });
    function reflect() {
        let included = 0;
        medicines.forEach(article => {
            const input = article.querySelector('[data-rx-directions]');
            const present = input.value.trim() !== '';
            included += Number(present);
            article.dataset.included = String(present);
            article.querySelector('[data-medicine-state]').textContent = present ? 'Included on this copy' : 'Excluded while directions are blank';
            article.querySelector('[data-character-count]').textContent = [...input.value].length + ' / ' + input.maxLength;
        });
        const completed = fields.filter(field => field.value.trim() && field.validity.valid).length;
        const entries = completed + Number(included > 0);
        meter.value = entries;
        label.textContent = entries + ' of 4 required entries filled';
        const steps = [
            [completed === 3, completed + ' of 3 fields filled'],
            [included > 0, included + ' of ' + medicines.length + ' included'],
            [true, 'Review the selected layout'],
            [form.elements.confirmed.checked, form.elements.confirmed.checked ? 'Original checked by you' : 'Confirmation needed']
        ];
        steps.forEach(([done, text], index) => {
            const step = index + 1;
            document.querySelector('[data-rx-step-link="' + step + '"]')?.setAttribute('data-complete', String(done));
            const status = document.querySelector('[data-rx-step-state="' + step + '"]');
            if (status) status.textContent = text;
        });
    }
    // Let the existing form handler reset confirmation before reflecting its state.
    const schedule = () => queueMicrotask(reflect);
    form.addEventListener('input', schedule);
    form.addEventListener('change', schedule);
    form.addEventListener('submit', schedule);
    // Server validation can clear confirmation without a new input event.
    const errors = document.getElementById('rx-errors');
    if (errors) new MutationObserver(schedule).observe(errors, {childList: true, subtree: true});
    readiness.hidden = false;
    reflect();
})();
