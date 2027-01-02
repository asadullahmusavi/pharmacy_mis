'use strict';
(() => {
    const finder = document.querySelector('#find');
    const input = finder?.querySelector('input[name=q]');
    const results = document.querySelector('#drug-matches');
    const status = document.querySelector('#drug-search-status');
    let searchController, searchTimer, revision = 0;
    async function searchDrugs() {
        const term = input.value.trim();
        const current = ++revision;
        searchController?.abort(); results.replaceChildren();
        if (!term) {status.textContent = 'Search name, generic name, SKU, barcode or shelf.'; return;}
        searchController = new AbortController();
        status.textContent = 'Searching your active inventory…';
        results.setAttribute('aria-busy','true');
        try {
            const response = await fetch('/catalog/search?' + new URLSearchParams({q:term}), {signal:searchController.signal,headers:{Accept:'application/json'},cache:'no-store'});
            if (!response.ok) throw new Error(response.status === 401 ? 'Sign in again to search inventory.' : 'Search is unavailable. Try again.');
            const data = await response.json();
            if (current !== revision) return;
            for (const p of data.products || []) {
                const link = document.createElement('a');
                link.href = results.dataset.canSell === '1' ? '/pos?product=' + encodeURIComponent(p.id) : '/inventory?q=' + encodeURIComponent(p.sku);
                const content = document.createElement('div');
                const title = document.createElement('b'); title.textContent = p.name;
                const detail = document.createElement('small');
                detail.textContent = [p.sku,p.generic_name,p.unit,'Shelf ' + (p.shelf || 'unassigned')].filter(Boolean).join(' · ');
                const availability = document.createElement('small');
                availability.textContent = Number(p.stock).toLocaleString('en-US') + ' usable · ' + Number(p.price).toLocaleString('en-US') + ' AFN' + (Number(p.restricted) ? ' · Prescription authorization required' : '');
                const action = document.createElement('span'); action.className = 'tag neutral'; action.textContent = results.dataset.canSell === '1' ? 'Open in POS' : 'Inventory';
                content.append(title,detail,availability); link.append(content,action); results.append(link);
            }
            status.textContent = data.products?.length ? data.products.length + ' matches' + (data.products.length === 15 ? ' · Narrow your search for more precise results.' : ' · Select a drug to open it; no sale is added automatically.') : 'No active medicine matches. Check the name or barcode.';
        } catch (error) {if (error.name !== 'AbortError' && current === revision) status.textContent = error.message;}
        finally {if (current === revision) results.removeAttribute('aria-busy');}
    }
    if (input && results) {
        input.addEventListener('input',() => {clearTimeout(searchTimer); searchController?.abort(); revision++; searchTimer = setTimeout(searchDrugs,180);});
        finder.addEventListener('close',() => {clearTimeout(searchTimer); searchController?.abort(); revision++; results.removeAttribute('aria-busy');});
    }

    // Explicit confirmation for sensitive administrative actions. Never echo passwords.
    const confirm = document.querySelector('#ops-confirm');
    const approved = new WeakSet(); let pending = null;
    document.addEventListener('submit',event => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || !form.dataset.sensitive || !confirm) return;
        if (approved.has(form)) {approved.delete(form); return;}
        event.preventDefault(); event.stopImmediatePropagation();
        if (!form.reportValidity() || pending) return;
        pending = {form,submitter:event.submitter};
        const operation = form.elements.operation?.selectedOptions?.[0]?.textContent || form.dataset.sensitive;
        document.querySelector('#ops-confirm-text').textContent = operation + (form.elements.confirm_sku ? ' · SKU: ' + form.elements.confirm_sku.value : '') + '. This action will be audited.';
        confirm.showModal(); confirm.querySelector('[data-close]').focus();
    },true);
    document.querySelector('#ops-confirm-post')?.addEventListener('click',() => {
        if (!pending) return;
        const {form,submitter} = pending; pending = null;
        confirm.close(); approved.add(form);
        form.requestSubmit(submitter && !submitter.disabled ? submitter : undefined);
        approved.delete(form);
    });
    confirm?.addEventListener('close',() => {pending = null;});

    const roleForm = document.querySelector('[data-role-editor]');
    if (roleForm) {
        const base = roleForm.querySelector('[data-role-base]');
        const dependencies = JSON.parse(roleForm.dataset.dependencies || '{}');
        const boxes = new Map([...roleForm.querySelectorAll('[name="permissions[]"]')].map(box => [box.value,box]));
        const includeDependencies = (key, visited = new Set()) => {
            if (visited.has(key)) return; visited.add(key);
            for (const dependency of dependencies[key] || []) {
                const box = boxes.get(dependency);
                if (box && !box.disabled) {box.checked = true; includeDependencies(dependency,visited);}
            }
        };
        const removeDependents = () => {
            let changed;
            do {changed = false; for (const [key,box] of boxes) if (box.checked && (dependencies[key] || []).some(dep => !boxes.get(dep)?.checked)) {box.checked = false; changed = true;}} while (changed);
        };
        roleForm.addEventListener('change',event => {if (event.target.name === 'permissions[]') {if (event.target.checked) includeDependencies(event.target.value); else removeDependents();}});
        const refresh = () => {
            roleForm.querySelectorAll('[data-role-right]').forEach(row => {
                const allowed = row.dataset.bases.split(',').includes(base.value);
                row.hidden = !allowed; row.querySelector('input').disabled = !allowed;
                if (!allowed) row.querySelector('input').checked = false;
            });
            roleForm.querySelectorAll('fieldset').forEach(group => {group.hidden = ![...group.querySelectorAll('[data-role-right]')].some(row => !row.hidden);});
        };
        base.addEventListener('change',refresh); refresh();
        roleForm.querySelectorAll('[data-select-permissions],[data-clear-permissions]').forEach(button => button.addEventListener('click',() => {
            button.closest('fieldset').querySelectorAll('input:not(:disabled)').forEach(box => {box.checked = button.hasAttribute('data-select-permissions'); if (box.checked) includeDependencies(box.value);});
            if (button.hasAttribute('data-clear-permissions')) removeDependents();
        }));
    }

    document.querySelector('#focus-scanner')?.addEventListener('click',() => {const search=document.querySelector('.search'); search?.focus(); search?.select();});
    const target = new URLSearchParams(location.search).get('product');
    if (document.querySelector('#sale') && /^[1-9][0-9]*$/.test(target || '')) {
        const row = [...document.querySelectorAll('[data-product-id]')].find(node => node.dataset.productId === target);
        if (row) {row.classList.add('ops-focus-drug'); row.scrollIntoView({block:'center',behavior:'instant'}); row.querySelector('button:not(:disabled)')?.focus();}
    }

    // Native camera/image recognition, with honest unsupported-browser fallback.
    const camera = document.querySelector('#scan-camera');
    if (!camera) return;
    const video = document.querySelector('#scan-video');
    const message = document.querySelector('#scan-status');
    let stream = null, timer = null, epoch = 0;
    function stop() {epoch++; clearTimeout(timer); stream?.getTracks().forEach(track => track.stop()); stream = null; video.srcObject = null;}
    async function detector() {
        if (!window.isSecureContext || typeof window.BarcodeDetector !== 'function') throw new Error('Camera/image recognition is not supported in this browser. Use a USB/Bluetooth scanner or type the exact registered barcode.');
        const formats = (await BarcodeDetector.getSupportedFormats()).filter(f => ['ean_8','ean_13','upc_a','code_128','itf','data_matrix','qr_code'].includes(f));
        if (!formats.length) throw new Error('No supported barcode formats. Use a keyboard scanner.');
        return new BarcodeDetector({formats});
    }
    function accept(raw) {
        stop(); message.textContent = 'Checking the code against inventory…';
        document.dispatchEvent(new CustomEvent('pharmacy:scan',{detail:{raw,done:(success,text) => {
            message.textContent = text;
            if (success && camera.open) camera.close();
        }}}));
    }
    document.querySelector('#start-camera').addEventListener('click',async () => {
        stop(); const current = epoch;
        try {
            const reader = await detector();
            if (current !== epoch || !camera.open) return;
            if (!navigator.mediaDevices?.getUserMedia) throw new Error('Camera access is unavailable. Use a keyboard scanner.');
            const acquired = await navigator.mediaDevices.getUserMedia({video:{facingMode:{ideal:'environment'}},audio:false});
            if (current !== epoch || !camera.open) {acquired.getTracks().forEach(track => track.stop()); return;}
            stream = acquired; video.srcObject = stream; await video.play();
            message.textContent = 'Hold one barcode steady. Two matching readings are required.';
            let last = '', matches = 0;
            const scan = async () => {
                if (current !== epoch || !camera.open) return;
                try {
                    const found = await reader.detect(video);
                    if (current !== epoch || !camera.open) return;
                    const codes = [...new Set(found.map(result => result.rawValue))];
                    if (codes.length === 1) {matches = codes[0] === last ? matches + 1 : 1; last = codes[0]; if (matches >= 2) {accept(last); return;}}
                    else {last = ''; matches = 0; if (codes.length > 1) message.textContent = 'More than one barcode is visible. Show only the intended package.';}
                } catch {message.textContent = 'Could not read this frame. Adjust light and distance, or use a keyboard scanner.';}
                timer = setTimeout(scan,220);
            };
            scan();
        } catch (error) {stop(); message.textContent = error.name === 'NotAllowedError' ? 'Camera permission was denied. Use a keyboard scanner or barcode image.' : error.message;}
    });
    document.querySelector('#scan-image').addEventListener('change',async event => {
        const file = event.target.files?.[0]; if (!file) return;
        stop(); const current = epoch; let image;
        try {
            if (file.size > 10*1024*1024) throw new Error('Choose an image smaller than 10 MB.');
            const reader = await detector(); image = await createImageBitmap(file);
            const found = await reader.detect(image);
            if (current !== epoch || !camera.open) return;
            const codes = [...new Set(found.map(result => result.rawValue))];
            if (codes.length !== 1) throw new Error(codes.length ? 'Multiple barcodes found. Crop the image to one barcode.' : 'No barcode detected. Use a sharper image or a keyboard scanner.');
            accept(codes[0]);
        } catch(error) {message.textContent = error.message;}
        finally {image?.close(); event.target.value = '';}
    });
    camera.addEventListener('close',stop); window.addEventListener('pagehide',stop);
    document.addEventListener('visibilitychange',() => {if (document.hidden) stop();});
})();
