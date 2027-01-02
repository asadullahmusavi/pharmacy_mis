'use strict';
// Page-local enhancement. No patient text is put in storage, telemetry or a URL.
(() => {
    const form=document.getElementById('rx-copy-form');
    if(!form) return;
    const summary=document.getElementById('rx-errors'), save=document.getElementById('rx-save');
    const printSave=document.getElementById('rx-save-print'), confirmed=form.elements.confirmed;
    const directions=[...form.querySelectorAll('[data-rx-directions]')];
    const clinical=[...form.querySelectorAll('[name^="clinical["]')];
    const fields=new Map([...form.elements].filter(f=>f.name && !['hidden','submit','button'].includes(f.type))
        .map(f=>[f.name.replace(/\[([^\]]+)\]/g,'.$1'),f]));
    let busy=false,dirty=false,locked=directions.length===0,needsToken=false,errors={};
    form.noValidate=true;
    const target=key=>fields.get(key)||(key==='directions'?directions[0]||document.getElementById('rx-directions'):key==='clinical'?clinical[0]:null);
    const reveal=field=>{for(let parent=field?.parentElement;parent;parent=parent.parentElement){if(parent.tagName==='DETAILS')parent.open=true;}};
    const focus=field=>{if(!field)return;reveal(field);field.focus();field.scrollIntoView({block:'center',behavior:'auto'});};
    const included=()=>directions.filter(field=>field.value.trim()!=='');
    function showErrors(messages,moveFocus=true,message='Your entries are still here. Correct these fields and check the confirmation again.') {
        errors=messages;fields.forEach(field=>field.removeAttribute('aria-invalid'));
        form.querySelectorAll('[data-rx-error-for]').forEach(node=>{node.textContent='';node.hidden=true;});
        const list=summary.querySelector('ul');list.replaceChildren();summary.querySelector('p').textContent=message;
        Object.entries(messages).forEach(([key,values])=>{
            const field=target(key),texts=Array.isArray(values)?values.map(String):[String(values)];
            const inline=[...form.querySelectorAll('[data-rx-error-for]')].find(node=>node.dataset.rxErrorFor===key);
            if(inline){inline.textContent=texts.join(' ');inline.hidden=false;}
            if(field){field.setAttribute('aria-invalid','true');reveal(field);}
            texts.forEach(text=>{const item=document.createElement('li');
                if(field){const link=document.createElement('a');link.href='#'+field.id;link.textContent=text;item.append(link);}
                else item.textContent=text;list.append(item);
            });
        });
        summary.hidden=Object.keys(messages).length===0;
        if(!summary.hidden&&moveFocus){summary.focus();summary.scrollIntoView({block:'center'});}
    }
    function validate(){
        const messages={};
        fields.forEach((field,key)=>{
            if(field.disabled||field.type==='checkbox')return;
            const value=field.value.trim(),label=field.dataset.rxLabel||'This field';
            if(field.required&&!value)messages[key]=[({patient_code:'Keep the suggested patient / visit code, or enter your existing register code.',prescriber:'Copy the doctor / prescriber name from the original.',issued:'Choose the original issue date. Do not guess the date.'})[key]||label+' is required.'];
            else if(field.validity.badInput||field.validity.typeMismatch)messages[key]=['Enter a valid value for '+label.toLowerCase()+'.'];
            else if(field.validity.rangeOverflow)messages[key]=['The original issue date cannot be later than the sale date ('+field.max+').'];
            else if(field.maxLength>0&&[...field.value].length>field.maxLength)messages[key]=[label+' exceeds '+field.maxLength+' characters. Do not shorten clinical instructions to bypass this limit.'];
        });
        if(!included().length)messages.directions=[directions.length?'In step 2, copy the exact original directions for at least one medicine. Blank medicines are not included on the copy.':'No dispensed medicines are linked to this sale. Check the sale first.'];
        if(form.elements.template_id.selectedOptions[0]?.disabled)messages.template_id=['This design is unavailable. Choose an active design or the standard layout.'];
        if(!confirmed.checked)messages.confirmed=['Check the confirmation box after comparing the details with the original.'];
        return messages;
    }
    function reflect(){
        const selected=included();document.getElementById('rx-item-count').textContent=selected.length+' of '+directions.length+' medicines included';
        const missing=['prescriber','issued','patient_code'].filter(key=>{const f=fields.get(key);return !f.value.trim()||!f.validity.valid;}).map(key=>({prescriber:'doctor name',issued:'prescription date',patient_code:'patient code'})[key]);
        if(!selected.length)missing.push('medicine directions');
        const progress=document.getElementById('rx-progress');
        progress.dataset.ready=String(missing.length===0);
        progress.textContent=missing.length?'Still needed: '+missing.join(', ')+'.':'Details entered. Check the original, then save.';
        document.getElementById('rx-code-display').textContent=form.elements.patient_code.value||'Code needs attention';
        directions.forEach(input=>{
            const article=input.closest('[data-rx-medicine]'),present=input.value.trim()!=='';
            article.dataset.included=String(present);
            article.querySelector('[data-medicine-state]').textContent=present?'Included on this copy':'Excluded while directions are blank';
            article.querySelector('[data-character-count]').textContent=[...input.value].length+' / '+input.maxLength;
        });
        if(!document.getElementById('rx-review').open)return;
        const content=document.getElementById('rx-review-content');content.replaceChildren();
        const add=(label,value)=>{const row=document.createElement('div');row.className='rx-review-row';const title=document.createElement('b');title.textContent=label;const text=document.createElement('p');text.dir='auto';text.textContent=value||'Not entered';row.append(title,text);content.append(row);};
        ['patient_code','prescriber','issued'].forEach(key=>add(fields.get(key).dataset.rxLabel,fields.get(key).value));
        add('Print design',form.elements.template_id.selectedOptions[0]?.textContent||'Not selected');
        clinical.filter(f=>f.value.trim()).forEach(f=>add(f.dataset.rxLabel,f.value));
        selected.forEach(f=>add(f.dataset.rxLabel,f.value));
    }
    function edited(event){dirty=true;if(event.target!==confirmed)confirmed.checked=false;const remaining={...errors};const key=event.target.name?.replace(/\[([^\]]+)\]/g,'.$1');delete remaining[key];if(key?.startsWith('directions.'))delete remaining.directions;showErrors(remaining,false);reflect();}
    form.addEventListener('input',edited);form.addEventListener('change',edited);
    const code=document.getElementById('rx-use-code');code.hidden=false;
    code.addEventListener('click',()=>{form.elements.patient_code.value=form.dataset.suggestedCode;form.elements.patient_code.dispatchEvent(new Event('input',{bubbles:true}));focus(form.elements.patient_code);});
    document.getElementById('rx-review').hidden=false;
    document.getElementById('rx-review').addEventListener('toggle',()=>{if(document.getElementById('rx-review').open)reflect();});
    // Native disclosures remain usable without JavaScript. Open all ancestors for error links.
    summary.addEventListener('click',event=>{
        const link=event.target.closest('a[href^="#"]');
        const field=link?document.getElementById(link.hash.slice(1)):null;
        if(field){event.preventDefault();focus(field);}
    });
    window.addEventListener('beforeunload',event=>{if(dirty||busy){event.preventDefault();event.returnValue='';}});
    function recovery(message,login=false){
        showErrors({_form:[message]},true,'Your entries remain here. Do not refresh or close this tab until you have checked the save status.');
        const item=document.createElement('li'),link=document.createElement('a');link.href=login?'/login':form.action;link.target='_blank';link.rel='noopener noreferrer';link.textContent=login?'Sign in in another tab, then return and try Save again.':'Open this copy in another tab to check whether it was saved.';item.append(link);summary.querySelector('ul').append(item);
    }
    form.addEventListener('submit',async event=>{
        event.preventDefault();if(busy||locked)return;
        const messages=validate();if(Object.keys(messages).length){confirmed.checked=false;showErrors(messages);return;}
        const next=event.submitter?.value==='print'?'print':'view';
        busy=true;form.setAttribute('aria-busy','true');const original=[...form.elements].map(field=>[field,field.disabled]);
        const controller=new AbortController(),timeout=setTimeout(()=>controller.abort(),25000);save.textContent='Saving…';if(printSave)printSave.textContent='Saving…';
        try{
            if(needsToken){
                const fresh=await fetch(form.action,{credentials:'same-origin',cache:'no-store',signal:controller.signal,headers:{Accept:'text/html'}});
                if(fresh.status===401||fresh.status===419||new URL(fresh.url).pathname==='/login'){recovery('Your session expired. Sign in in another tab, then return here.',true);return;}
                if(!fresh.ok){recovery('Your session could not refresh. Check the saved record first.');return;}
                const parsed=new DOMParser().parseFromString(await fresh.text(),'text/html');
                const token=parsed.querySelector('#rx-copy-form [name="_token"]')?.value;
                if(!token){recovery('The copy may already be saved, or your access changed. Check the record.');return;}
                form.elements._token.value=token;needsToken=false;
            }
            const data=new FormData(form);data.set('next',next);original.forEach(([f])=>{f.disabled=true;});
            const response=await fetch(form.action,{method:'POST',credentials:'same-origin',cache:'no-store',signal:controller.signal,headers:{Accept:'application/json','X-Requested-With':'XMLHttpRequest'},body:data});
            if(response.status===401||response.status===419){needsToken=true;recovery('Your session expired. Sign in in another tab, then return here.',true);return;}
            if(response.status===409){locked=true;recovery('This copy is already saved and locked. Review the saved copy; your current entries may differ.');return;}
            if(response.status===403){recovery('Your account cannot perform this action. Check your prescription and print access.');return;}
            const body=response.headers.get('content-type')?.includes('application/json')?await response.json():null;
            if(response.status===422&&body?.errors){confirmed.checked=false;showErrors(body.errors);return;}
            if(!response.ok||!body?.redirect){recovery('The save result could not be confirmed. Check the record before retrying.');return;}
            const destination=new URL(body.redirect,location.origin),expected=new URL(form.action);
            if(destination.origin!==expected.origin||destination.pathname!==expected.pathname||!['','?print=1'].includes(destination.search)||destination.hash)throw new Error('Unexpected redirect');
            dirty=false;busy=false;location.assign(destination.href);
        }catch{recovery('The connection was interrupted or timed out. Saving may have completed; check the record before retrying.');}
        finally{clearTimeout(timeout);busy=false;form.removeAttribute('aria-busy');original.forEach(([field,disabled])=>{field.disabled=disabled;});save.disabled=locked;save.textContent=locked?'Copy already saved':'Save copy';if(printSave){printSave.disabled=locked;printSave.textContent=locked?'Copy already saved':'Save & print';}}
    });
    try{errors=JSON.parse(summary.dataset.rxErrors||'{}');}catch{errors={};}
    reflect();if(Object.keys(errors).length){dirty=true;showErrors(errors);}
    form.dataset.rxEnhanced='true';
})();
