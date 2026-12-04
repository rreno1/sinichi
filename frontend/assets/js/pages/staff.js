import {api} from '../shared/api.js';
import {mount,element,formData} from '../shared/dom.js';
import {attachCoveredFinalization} from './finance.js';
import {money,centavos} from './billing-rules.js';
export async function renderStaff(root,run){
    mount(root,'staff-template');
    root.querySelector('[data-title]').textContent='PhilHealth and billing queue';
    const list=root.querySelector('[data-queue]'),prev=root.querySelector('[data-prev]'),next=root.querySelector('[data-next]'),detail=root.querySelector('[data-detail]');
    let page=1;
    function close(){detail.replaceChildren();detail.hidden=true;}
    async function load(target=page){
        const result=await api('/csr/queue?page='+target);page=result.current_page;
        prev.disabled=page<=1;next.disabled=page>=result.last_page;
        root.querySelector('[data-page]').textContent=page+' / '+result.last_page;
        list.replaceChildren(...result.data.map(row=>{
            const li=element('li','','rounded-lg border border-slate-200 p-3 flex items-center justify-between gap-3 text-sm');
            li.append(element('span','Request #'+row.id+' · '+row.status+' · '+row.billing_status));
            const button=element('button','Review billing','secondary');button.addEventListener('click',()=>void run(()=>open(row.id)));li.append(button);return li;
        }));
        if(!result.data.length)list.append(element('li','No pending cases.','text-sm text-slate-500'));
    }
    async function open(id){
        close();
        await api('/csr/billing/'+id+'/claim','POST');
        const data=await api('/csr/billing/'+id);
        mount(detail,'csr-billing-template');detail.hidden=false;
        detail.querySelector('[data-billing-patient]').textContent=data.patient.name+' · Membership: '+(data.patient.member_number||'Unavailable');
        const form=detail.querySelector('form'),output=detail.querySelector('[data-estimate]'),draft=data.draft;
        let version=draft?.version||0;
        const clinic=form.elements.clinic_code;
        clinic.append(new Option('Select a partner clinic',''));
        const choices=[...data.rules];
        if(data.draft_clinic&&!choices.some(rule=>rule.clinic_code===data.draft_clinic.clinic_code)){
            choices.push(data.draft_clinic);
        }
        for(const rule of choices){
            clinic.append(new Option(rule.clinic_name+' ('+rule.clinic_code+')',rule.clinic_code));
        }
        clinic.value=data.draft_clinic?.clinic_code??'';
        form.elements.eligibility.value=draft?.eligibility||'unconfirmed';
        if(draft?.prior_copay_centavos!=null)form.elements.prior.value=(draft.prior_copay_centavos/100).toFixed(2);
        function sync(){const covered=form.elements.eligibility.value==='confirmed';detail.querySelector('[data-covered-fields]').hidden=!covered;for(const key of ['clinic_code','prior']){form.elements[key].disabled=!covered;form.elements[key].required=covered;}}
        function show(d){output.textContent=d?.estimated_charge_centavos==null?'No charge calculated. Eligibility or current rules must be confirmed.':'Estimated covered-service co-payment: '+money(d.estimated_charge_centavos)+' · Not payable.';}
        sync();show(draft);
        form.elements.eligibility.addEventListener('change',sync);
        form.addEventListener('submit',e=>{
            e.preventDefault();const d=formData(form);
            void run(async()=>{
                const result=await api('/csr/billing/'+id,'PUT',{version,eligibility:d.eligibility,eligibility_reference:d.eligibility_reference,clinic_code:d.clinic_code||null,prior_copay_centavos:d.eligibility==='confirmed'?centavos(d.prior):null,confirmed:d.confirmed==='on'});
                version=result.draft.version;show(result.draft);form.elements.confirmed.checked=false;form.elements.eligibility_reference.value='';await load();
            });
        });
        if(data.status==='reserved')attachCoveredFinalization(detail,id,()=>version,run,async()=>{close();await load();});
        detail.querySelector('[data-close-billing]').addEventListener('click',close);
    }
    root.querySelector('[data-refresh]').addEventListener('click',()=>void run(async()=>{close();await load();}));
    prev.addEventListener('click',()=>void run(async()=>{close();await load(page-1);}));next.addEventListener('click',()=>void run(async()=>{close();await load(page+1);}));
    await load();
}
