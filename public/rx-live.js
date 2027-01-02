'use strict';
// An in-page, bounded design sample: no iframe, pagination, fetch or persisted draft.
(() => {
    const form=document.getElementById('rx-template-form');
    const panel=document.getElementById('studio-live-panel');
    if(!form||!panel)return;
    const page=document.getElementById('studio-live-page'), viewport=document.getElementById('studio-live-viewport');
    const status=document.getElementById('studio-live-status'), sample=document.getElementById('live-font-sample');
    const families=JSON.parse(panel.dataset.fontFamilies||'{}');
    const textNodes=[...page.querySelectorAll('[data-live-text]')];
    const webFonts={vazirmatn:'RxVazirmatn',lalezar:'RxLalezar',titr_web:'RxTitrWeb'};
    const localFonts={titr:['B Titr','Titr','Bahij Titr Bold'],nazanin:['B Nazanin'],mitra:['B Mitra'],amiri:['Amiri'],naskh:['Noto Naskh Arabic'],tahoma:['Tahoma'],arial:['Arial'],times:['Times New Roman']};
    const fontChecks=new Map();
    let pending=null, width=420,height=594,logo=null,logoVersion=0,fontVersion=0,logoError='';
    const savedLogo=/^data:image\/png;base64,[A-Za-z0-9+/=]+$/.test(panel.dataset.savedLogo)?panel.dataset.savedLogo:null;
    const value=name=>form.elements.namedItem(name)?.value||'';
    const checked=name=>Boolean(form.querySelector('input[type=checkbox][name="'+name+'"]')?.checked);
    const number=(name,min,max,fallback)=>{const n=Number(value(name));return Number.isFinite(n)&&value(name)!==''?Math.max(min,Math.min(max,n)):fallback;};
    const custom=()=>/^[\p{L}\p{N} _-]{1,60}$/u.test(value('custom_font').trim())?value('custom_font').trim():'';
    function family(key){return key==='custom'&&custom()?'"'+custom()+'", "RxVazirmatn", Tahoma, sans-serif':families[key]||families.vazirmatn;}
    function fontReady(key){
        const cacheKey=key==='custom'?'custom:'+custom():key;
        if(!fontChecks.has(cacheKey))fontChecks.set(cacheKey,(async()=>{
            try{
                if(webFonts[key]){const faces=await document.fonts.load('400 18px '+webFonts[key],'نام کلینیک');return faces.length>0&&faces.every(face=>face.status==='loaded');}
                for(const name of key==='custom'?[custom()]:localFonts[key]||[]){if(!name)continue;try{await new FontFace('liveFontProbe','local("'+name+'")').load();return true;}catch{/* Try next exact alias. */}}
            }catch{/* Display the fallback warning below. */}
            return false;
        })());
        return fontChecks.get(cacheKey);
    }
    function fit(){
        if(!panel.open)return;
        const scale=Math.min(1,viewport.clientWidth/width);
        page.style.transform='scale('+scale+')';
        viewport.style.height=Math.ceil(height*scale)+'px';
    }
    function render(){
        pending=null;if(!panel.open||document.hidden)return;
        textNodes.forEach(node=>{const key=node.dataset.liveText;const text=value(key)||(key==='name_en'?'Your clinic':key==='name_fa'?'نام کلینیک شما':'');if(node.textContent!==text)node.textContent=text;});
        const paper=value('paper');width=paper==='a5'?296:420;height=paper==='a5'?420:594;
        page.style.width=width+'px';page.style.height=height+'px';
        page.dataset.layout=value('layout')==='stacked'?'stacked':'split';
        page.dataset.sidebar=['right','none'].includes(value('sidebar'))?value('sidebar'):'left';
        for(const [name,min,max,fallback] of [['title_size',16,32,23],['body_size',9,14,11],['margin',8,16,10],['sidebar_width',18,30,22],['watermark_opacity',0,12,6]]){
            const n=number(name,min,max,fallback);
            page.style.setProperty('--live-'+name,name==='sidebar_width'?n+'%':name==='watermark_opacity'?String(n/100):name==='margin'?(n*2)+'px':(n*25.4*2/72)+'px');
        }
        for(const name of ['accent','secondary'])page.style.setProperty('--live-'+name,/^#[0-9a-f]{6}$/i.test(value(name))?value(name):'#168651');
        const title=value('title_font'),body=value('body_font');
        page.style.setProperty('--live-title-font',family(title));page.style.setProperty('--live-body-font',family(body));
        sample.style.fontFamily=family(title);sample.textContent=value('name_fa')||value('name_en')||'نام کلینیک شما';
        const source=logo||(checked('remove_logo')?null:savedLogo);
        for(const [selector,enabled] of [['[data-live-logo]',checked('show_logo')],['[data-live-watermark-logo]',checked('watermark_logo')]]){
            const image=page.querySelector(selector);image.hidden=!source||!enabled;
            if(source&&enabled){if(image.getAttribute('src')!==source)image.src=source;}else image.removeAttribute('src');
        }
        page.querySelector('[data-live-logo-placeholder]').hidden=Boolean(source&&checked('show_logo'));
        fit();page.dataset.titleFont=title;page.dataset.bodyFont=body;page.dataset.liveReady='true';
        const version=++fontVersion,selections=[...new Set([title,body])];
        Promise.all(selections.map(fontReady)).then(results=>{
            if(version!==fontVersion)return;
            const missing=selections.filter((_,index)=>!results[index]);
            panel.dataset.fontsReady=String(!missing.length);
            status.textContent=logoError||(missing.length?'Font fallback: '+missing.join(', ')+'. Run php artisan rx:fonts for app fonts; install legacy fonts on this PC.':'Live design · fonts loaded · not saved');
        });
    }
    function schedule(){if(pending===null&&panel.open&&!document.hidden)pending=requestAnimationFrame(render);}
    form.addEventListener('input',event=>{if(!['actor_password','identity_confirmed','_token'].includes(event.target.name))schedule();});
    form.addEventListener('change',schedule);
    form.querySelector('[name=logo]').addEventListener('change',async event=>{
        const version=++logoVersion;if(logo){URL.revokeObjectURL(logo);logo=null;}logoError='';
        const file=event.target.files?.[0];if(!file){schedule();return;}
        if(!['image/png','image/jpeg','image/webp'].includes(file.type)||file.size>256*1024){logoError='Logo preview needs a PNG, JPEG or WebP of at most 256 KB.';schedule();return;}
        const url=URL.createObjectURL(file),image=new Image();image.src=url;
        try{await image.decode();if(image.naturalWidth>1400||image.naturalHeight>1400)throw new Error('size');if(version!==logoVersion){URL.revokeObjectURL(url);return;}logo=url;}
        catch{URL.revokeObjectURL(url);if(version===logoVersion)logoError='Logo could not be previewed. Maximum dimensions: 1400 × 1400.';}
        schedule();
    });
    panel.addEventListener('toggle',()=>{if(panel.open)schedule();else if(pending!==null){cancelAnimationFrame(pending);pending=null;}});
    new ResizeObserver(fit).observe(viewport);
    document.addEventListener('visibilitychange',()=>{if(!document.hidden)schedule();});
    window.addEventListener('pagehide',()=>{if(pending!==null)cancelAnimationFrame(pending);pending=null;if(logo){URL.revokeObjectURL(logo);logo=null;}++logoVersion;});
    window.addEventListener('pageshow',event=>{if(event.persisted&&form.querySelector('[name=logo]').files?.length)form.querySelector('[name=logo]').dispatchEvent(new Event('change',{bubbles:true}));schedule();});
    panel.hidden=false;schedule();
})();
