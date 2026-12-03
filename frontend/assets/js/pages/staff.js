import {api} from '../shared/api.js';
import {mount,element,serviceLabel} from '../shared/dom.js';
export async function renderStaff(root,role,run){
    if(!['csr','billing'].includes(role)){root.replaceChildren(element('h2',role==='doctor'?'Clinical workspace':'Administration'),element('p','Demo account active. Workspace not yet implemented.'));return;}
    mount(root,'staff-template');
    root.querySelector('[data-title]').textContent=role==='csr'?'Care coordination':'Billing verification';
    const list=root.querySelector('[data-queue]'),detail=root.querySelector('[data-detail]');
    const prev=root.querySelector('[data-prev]'),next=root.querySelector('[data-next]');
    let page=1,lastPage=1;
    function show(result){
        detail.hidden=false;
        detail.replaceChildren(element('h3','Assigned patient','font-semibold'),element('p',result.patient.name),element('p','Birth date: '+result.patient.birth_date),element('p','Contact: '+result.patient.contact_name),element('p','Phone: '+(result.patient.phone||'Not provided')),element('p','Current location: '+(result.encounter.current_location||'Not provided')),element('p','Concern: '+result.encounter.concern),element('p','Billing: '+result.encounter.billing_status),element('p','Coverage: '+(result.encounter.coverage?.provider_name||result.encounter.coverage?.payer||'To be reviewed')),element('p','Assistance: '+(result.encounter.assistance_requests?.map(a=>a.program.toUpperCase()+' ('+a.status+')').join(', ')||'None requested')));
        const close=element('button','Close details','secondary');close.addEventListener('click',()=>{detail.replaceChildren();detail.hidden=true;});detail.append(close);
    }
    async function load(target=page){
        const result=await api('/'+role+'/queue?page='+target);
        page=result.current_page;lastPage=result.last_page;
        list.replaceChildren();
        for(const row of result.data){
            const li=element('li','','flex items-center justify-between gap-3 rounded-lg border border-slate-200 p-3');
            const info=element('div','');info.append(element('strong','Request #'+row.id),element('p',serviceLabel(row.service)+' · '+(row.status||row.billing_status),'text-sm text-slate-600'));li.append(info);
            if(role==='csr'){const button=element('button',row.status==='queued'?'Assign to me':'Open');button.addEventListener('click',()=>void run(async()=>{const queued=row.status==='queued';show(await api('/csr/queue/'+row.id+(queued?'/claim':''),queued?'POST':'GET'));await load();}));li.append(button);}
            list.append(li);
        }
        if(!result.data.length)list.append(element('li','No requests in this queue.','text-sm text-slate-500'));
        root.querySelector('[data-page]').textContent=page+' / '+lastPage;
        prev.disabled=page<=1;next.disabled=page>=lastPage;
    }
    root.querySelector('[data-refresh]').addEventListener('click',()=>void run(()=>load()));
    prev.addEventListener('click',()=>void run(()=>load(page-1)));next.addEventListener('click',()=>void run(()=>load(page+1)));
    await load();
}
