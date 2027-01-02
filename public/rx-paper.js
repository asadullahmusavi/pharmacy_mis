'use strict';
(() => {
    const pages=document.getElementById('rx-pages'), source=document.getElementById('rx-source');
    const template=document.getElementById('rx-page-template'), print=document.getElementById('rx-print-button');
    const status=document.getElementById('rx-print-status'), warning=document.getElementById('rx-font-warning');
    if(!pages || !source || !template) return;
    const body=document.body;
    let page, area, pageCount=0;
    function compactSidebar(sidebar){
        // On smaller paper, reduce blank writing gaps before rejecting a layout.
        // Keep every recorded value and a readable minimum size; never hide content.
        sidebar.style.padding='2mm';
        sidebar.querySelector('h2').style.fontSize='10pt';
        sidebar.querySelector(':scope > small').style.fontSize='7pt';
        sidebar.querySelectorAll('.rx-vital').forEach(row=>{
            row.style.marginTop='2mm';row.style.fontSize='7.5pt';row.style.lineHeight='1.4';
            const value=row.querySelector('b');value.style.fontSize='7.5pt';value.style.minHeight='3mm';
        });
        const note=sidebar.querySelector('.rx-side-note');note.style.marginTop='3mm';note.style.fontSize='7pt';
    }
    function newPage(){
        if(++pageCount>200) throw new Error('This record exceeds the supported 200-page print limit.');
        page=template.content.firstElementChild.cloneNode(true);
        pages.append(page);area=page.querySelector('.rx-items');
        const sidebar=page.querySelector('.rx-clinical');
        const visible=getComputedStyle(sidebar).display!=='none';
        if(visible && sidebar.scrollHeight>sidebar.clientHeight+1)compactSidebar(sidebar);
        if(area.clientHeight<60 || (visible && sidebar.scrollHeight>sidebar.clientHeight+1)) {
            throw new Error('Header, footer or clinical column is too tall for this paper. Shorten text, choose A4, or reduce font sizes. Printing is paused to avoid clipping.');
        }
    }
    const fits=()=>area.scrollHeight<=area.clientHeight+1;
    function continueBlock(original,text,continued){
        const node=original.cloneNode(true);node.querySelector('.rx-text').textContent=text;
        if(continued){const label=document.createElement('span');label.className='rx-continuation';label.textContent=' (continued / ادامه)';node.querySelector('h3')?.append(label);}
        return node;
    }
    function addEntry(original){
        let node=original.cloneNode(true);area.append(node);
        if(fits())return;
        node.remove();
        if(area.children.length){newPage();area.append(node);if(fits())return;node.remove();}
        const textNode=original.querySelector('.rx-text');
        if(!textNode)throw new Error('An entry cannot fit. Change paper size or reduce the body font.');
        const chars=typeof Intl.Segmenter==='function'
            ? Array.from(new Intl.Segmenter(undefined,{granularity:'grapheme'}).segment(textNode.textContent),part=>part.segment)
            : Array.from(textNode.textContent);
        let offset=0,continued=false;
        while(offset<chars.length){
            node=continueBlock(original,'',continued);area.append(node);
            let low=0,high=chars.length-offset;
            while(low<high){
                const middle=Math.ceil((low+high)/2);node.querySelector('.rx-text').textContent=chars.slice(offset,offset+middle).join('');
                if(fits())low=middle;else high=middle-1;
            }
            if(low<1){node.remove();throw new Error('The entry heading is too large for this paper. Choose A4 or smaller fonts.');}
            if(low<chars.length-offset){let boundary=low;while(boundary>Math.floor(low*.7) && !/\s/u.test(chars[offset+boundary-1]))boundary--;if(boundary>Math.floor(low*.7))low=boundary;}
            node.querySelector('.rx-text').textContent=chars.slice(offset,offset+low).join('');
            offset+=low;continued=true;if(offset<chars.length)newPage();
        }
    }
    async function fontAvailable(key){
        const webFonts={vazirmatn:'RxVazirmatn',lalezar:'RxLalezar',titr_web:'RxTitrWeb'};
        if(webFonts[key]){
            try{const faces=await document.fonts.load('400 12px '+webFonts[key], 'نام کلینیک');return faces.length>0&&faces.every(face=>face.status==='loaded');}catch{return false;}
        }
        const names={titr:['B Titr','Titr','Bahij Titr Bold'],nazanin:['B Nazanin'],mitra:['B Mitra'],amiri:['Amiri'],naskh:['Noto Naskh Arabic'],tahoma:['Tahoma'],arial:['Arial'],times:['Times New Roman'],custom:[body.dataset.customFont]};
        for(const family of names[key]||[]){try{await new FontFace('rxProbe','local("'+family+'")').load();return true;}catch{/* Try the next exact local alias. */}}
        return false;
    }
    function scalePreview(){
        if(body.dataset.mode!=='preview')return;
        const width=parseFloat(getComputedStyle(body).getPropertyValue('--rx-width'))*96/25.4;
        pages.style.setProperty('--rx-zoom',String(Math.min(1,Math.max(.2,(innerWidth-24)/width))));
    }
    async function prepare(){
        try{
            const selections=[...new Set([body.dataset.titleFont,body.dataset.bodyFont])];
            const available=await Promise.all(selections.map(fontAvailable));await document.fonts.ready;
            const missing=selections.filter((_,i)=>!available[i]);
            if(missing.length){warning.hidden=false;warning.textContent='Font substitution: '+missing.join(', ')+'. Run php artisan rx:fonts for app fonts; install legacy/custom fonts on this printing PC, then reload. The current preview uses fallback fonts.';}
            newPage();for(const entry of source.querySelectorAll('[data-rx-entry]'))addEntry(entry);
            pages.querySelectorAll('.rx-sheet').forEach((sheet,i)=>{sheet.querySelector('[data-page-number]').textContent=String(i+1);sheet.querySelector('[data-page-total]').textContent=String(pageCount);});
            const expected=[...source.querySelectorAll('.rx-text')].map(n=>n.textContent).join('');
            const actual=[...pages.querySelectorAll('.rx-text')].map(n=>n.textContent).join('');
            if(expected!==actual)throw new Error('Text conservation check failed. Printing was stopped; no directions should be omitted.');
            body.classList.add('rx-ready');body.dataset.pages=String(pageCount);print.disabled=false;
            status.textContent='Ready · '+pageCount+' page'+(pageCount===1?'':'s')+' · '+(missing.length?'Review font warning before printing.':'Fonts loaded.');
            scalePreview();
        }catch(error){status.textContent=error.message;status.classList.add('rx-layout-error');print.disabled=true;body.dataset.layoutError='1';}
    }
    print?.addEventListener('click',async()=>{if(!body.classList.contains('rx-ready'))return;await document.fonts.ready;window.print();});
    window.addEventListener('resize',scalePreview);prepare();
})();
