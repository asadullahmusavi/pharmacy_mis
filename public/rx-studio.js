'use strict';
(() => {
    const form=document.getElementById('rx-template-form');
    if(!form) return;
    const frame=document.getElementById('rx-preview-frame'), state=document.getElementById('rx-preview-state'), error=document.getElementById('rx-preview-error');
    const customFont=form.elements.custom_font;
    function syncCustomFont(){
        const enabled=[form.elements.title_font.value,form.elements.body_font.value].includes('custom');
        // Keep a draft while switching fonts, but never submit it when it is not used.
        customFont.disabled=!enabled;
        customFont.required=enabled;
    }
    let timer, controller, serial=0, submitting=false;
    const presets=JSON.parse(form.dataset.presets);
    async function preview(){
        if(submitting) return;
        syncCustomFont();
        const run=++serial;
        controller?.abort(); controller=new AbortController();
        state.textContent='Updating…'; error.hidden=true;
        const data=new FormData(form);
        // Never send passwords to the preview endpoint or embed them in the iframe.
        ['actor_password','identity_confirmed','name','version','is_active','is_default'].forEach(key=>data.delete(key));
        try {
            const response=await fetch('/prescription-templates/preview',{method:'POST',body:data,credentials:'same-origin',
                headers:{Accept:'application/json'},signal:controller.signal});
            if(run!==serial || submitting) return;
            if(!response.ok){
                const json=await response.json().catch(()=>({}));
                throw new Error(Object.values(json.errors||{}).flat().join(' ') || (response.status===419?'Session expired. Reload this editor before saving.':'Preview unavailable. Check the form and try again.'));
            }
            const html=await response.text(); if(run!==serial || submitting) return;
            frame.srcdoc=html;
            state.textContent='Preview updated · unsaved';
        }catch(e){if(e.name!=='AbortError' && run===serial && !submitting){error.textContent=e.message;error.hidden=false;state.textContent='Needs attention';}}
    }
    const schedule=event=>{
        if(submitting) return;
        if(['title_font','body_font'].includes(event.target.name)) syncCustomFont();
        if(['actor_password','identity_confirmed','is_default','is_active','name'].includes(event.target.name)) return;
        clearTimeout(timer); timer=setTimeout(preview,650);
    };
    form.addEventListener('input',schedule);
    form.addEventListener('change',schedule);
    form.addEventListener('submit',event=>{
        syncCustomFont();
        if(event.defaultPrevented) return;
        // A queued preview used to run between POST and its redirect, consuming the
        // one-request success message. Stop both scheduled and in-flight previews.
        submitting=true; clearTimeout(timer); ++serial; controller?.abort();
        state.textContent='Saving template…';
    });
    window.addEventListener('pageshow',()=>{submitting=false;syncCustomFont();});
    form.elements.preset.addEventListener('change',()=>{
        if(submitting) return;
        const p=presets[form.elements.preset.value];
        ['accent','secondary','layout','sidebar'].forEach(key=>{form.elements[key].value=p[key];});
        clearTimeout(timer); preview();
    });
    document.getElementById('rx-preview-button').addEventListener('click',()=>{clearTimeout(timer);preview();});
    preview();
})();
