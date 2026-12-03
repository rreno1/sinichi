import {api} from '../shared/api.js';
import {mount,element} from '../shared/dom.js';
export async function renderStaff(root,role,run){
    mount(root,'staff-template');
    root.querySelector('[data-title]').textContent='PhilHealth and billing queue';
    const list=root.querySelector('[data-queue]'),prev=root.querySelector('[data-prev]'),next=root.querySelector('[data-next]');
    let page=1;
    async function load(target=page){
        const result=await api('/csr/queue?page='+target);page=result.current_page;
        prev.disabled=page<=1;next.disabled=page>=result.last_page;
        root.querySelector('[data-page]').textContent=page+' / '+result.last_page;
        list.replaceChildren(...result.data.map(row=>element('li','Request #'+row.id+' · '+row.status+' · Billing '+row.billing_status,'rounded-lg border border-slate-200 p-3 text-sm')));
        if(!result.data.length)list.append(element('li','No pending cases.','text-sm text-slate-500'));
    }
    root.querySelector('[data-refresh]').addEventListener('click',()=>void run(load));
    prev.addEventListener('click',()=>void run(()=>load(page-1)));next.addEventListener('click',()=>void run(()=>load(page+1)));
    await load();
}
