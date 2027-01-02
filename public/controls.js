'use strict';
(() => {
    const bell=document.getElementById('notification-bell'), panel=document.getElementById('notification-panel');
    if(bell && panel) {
        const list=document.getElementById('notice-list'), message=document.getElementById('notice-message');
        const badge=document.getElementById('notification-badge'), csrf=document.querySelector('meta[name=csrf-token]').content;
        let filter='all', loading=false, previous=null, stopped=false, timer;
        async function request(url, data) {
            const controller=new AbortController(), timeout=setTimeout(()=>controller.abort(),10000);
            try {
                const response=await fetch(url,{method:data?'POST':'GET',credentials:'same-origin',cache:'no-store',signal:controller.signal,
                    headers:{Accept:'application/json','Content-Type':'application/json','X-CSRF-TOKEN':csrf},body:data?JSON.stringify(data):undefined});
                if(response.status===401 || response.status===419) { stopped=true; throw new Error('Your session expired. Refresh this page and sign in again.'); }
                if(!response.ok) throw new Error('Notifications could not refresh. Try opening the inbox again.');
                return await response.json();
            } finally { clearTimeout(timeout); }
        }
        function item(n) {
            const article=document.createElement('article'); article.className='inbox-item'+(n.unread?' is-unread':'');
            const avatar=document.createElement('div'); avatar.className='notice-avatar'; avatar.textContent=({expiry:'!',stock:'S',sales:'✓',payment:'P',access:'A'})[n.category]||'•'; avatar.setAttribute('aria-hidden','true');
            const content=document.createElement('div'); content.className='inbox-content';
            const title=document.createElement('b'); title.textContent=n.title;
            const text=document.createElement('p'); text.textContent=n.body;
            const time=document.createElement('small'); time.textContent=n.time;
            const actions=document.createElement('div'); actions.className='actions';
            // Native POST form works with CSRF and preserves ordinary browser navigation.
            const open=document.createElement('form'); open.method='post'; open.action='/notifications/'+n.id+'/open';
            const token=document.createElement('input'); token.type='hidden'; token.name='_token'; token.value=csrf;
            const button=document.createElement('button'); button.className='quiet'; button.textContent='Open record'; open.append(token,button);
            const mark=document.createElement('button'); mark.type='button'; mark.className='quiet'; mark.textContent=n.unread?'Mark read':'Mark unread';
            mark.addEventListener('click',async()=>{ mark.disabled=true; try{await request('/notifications/'+n.id+'/read',{read:n.unread}); await refresh();}catch(error){message.textContent=error.message; mark.disabled=false;} });
            actions.append(open,mark); content.append(title,text,time,actions); article.append(avatar,content);
            if(n.unread){const dot=document.createElement('span'); dot.className='unread-dot'; dot.setAttribute('aria-label','Unread'); article.append(dot);}
            return article;
        }
        async function refresh() {
            if(loading || stopped || document.hidden) return;
            loading=true; list.setAttribute('aria-busy','true');
            try {
                const data=await request('/notifications?filter='+filter);
                badge.textContent=data.unread>99?'99+':String(data.unread); badge.hidden=data.unread===0;
                bell.setAttribute('aria-label','Notifications, '+data.unread+' unread');
                list.replaceChildren(...data.items.map(item));
                message.textContent=data.items.length ? data.unread+' unread · Showing latest '+data.items.length : (filter==='unread'?'You’re all caught up.':'No notifications yet.');
                if(previous!==null && data.unread>previous && !panel.open){
                    const toast=document.getElementById('notice-toast'); toast.textContent='You have new notifications. Open the bell to review.'; toast.hidden=false;
                    clearTimeout(timer); timer=setTimeout(()=>{toast.hidden=true;},5000);
                }
                previous=data.unread;
            } catch(error){message.textContent=error.message;} finally {loading=false; list.setAttribute('aria-busy','false');}
        }
        bell.addEventListener('click',()=>{if(panel.open)panel.close();else{panel.showModal();bell.setAttribute('aria-expanded','true');refresh();}});
        panel.addEventListener('close',()=>{bell.setAttribute('aria-expanded','false');bell.focus();});
        panel.querySelectorAll('[data-notice-filter]').forEach(button=>button.addEventListener('click',()=>{
            filter=button.dataset.noticeFilter;panel.querySelectorAll('[data-notice-filter]').forEach(tab=>tab.setAttribute('aria-pressed',String(tab===button)));refresh();
        }));
        document.getElementById('notice-read-all').addEventListener('click',async event=>{
            const button=event.currentTarget;button.disabled=true;
            try{await request('/notifications/read-all',{});await refresh();}catch(error){message.textContent=error.message;}finally{button.disabled=false;}
        });
        document.addEventListener('visibilitychange',()=>{if(!document.hidden)refresh();});
        window.addEventListener('online',refresh);
        refresh(); setInterval(refresh,30000);
    }
    document.querySelectorAll('[data-staff-form]').forEach(form=>{
        const select=form.querySelector('[data-profile-select]');
        const update=()=>form.querySelectorAll('[data-permission-row]').forEach(row=>{
            const allowed=select.value!=='manager' && row.dataset.roles.split(',').includes(select.value);
            const box=row.querySelector('input');box.disabled=!allowed;row.hidden=!allowed;if(!allowed)box.checked=false;
        });
        select.addEventListener('change',update);update();
    });
    // Open disclosure targets before scrolling to them.
    const reveal=()=>{const id=decodeURIComponent(location.hash.slice(1));const target=id?document.getElementById(id):null;if(target?.tagName==='DETAILS')target.open=true;};
    window.addEventListener('hashchange',reveal);reveal();
})();
