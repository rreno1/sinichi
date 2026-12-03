import {api} from '../shared/api.js';
import {element,formData,mount} from '../shared/dom.js';
import {money} from './billing-rules.js';

function confirmationForm(label,reason=false){
    const form=document.createElement('form');form.className='mt-3 space-y-2';
    if(reason){const l=element('label','Reason'),input=document.createElement('textarea');input.name='reason';input.required=true;input.maxLength=1000;l.append(input);form.append(l);}
    const l=element('label','Confirm password'),input=document.createElement('input');input.name='password';input.type='password';input.autocomplete='current-password';input.required=true;input.maxLength=255;l.append(input);
    const checkLabel=element('label',' I understand this is a simulation. No actual funds move.','flex items-start gap-2'),check=document.createElement('input');check.type='checkbox';check.name='confirmed';check.required=true;checkLabel.prepend(check);
    form.append(l,checkLabel,element('button',label,'secondary'));return form;
}
export async function renderPatientInvoice(panel,id,run,notice){
    const result=await api('/encounters/'+id+'/billing');
    if(!panel.isConnected)return;
    const i=result.invoice;
    panel.replaceChildren(element('h3','Billing · consultation #'+id,'font-semibold'));
    if(!i){panel.append(element('p',result.draft?.estimated_charge_centavos==null?'Awaiting confirmed billing.':'Estimated charge: '+money(result.draft.estimated_charge_centavos)+' · Not finalized.','text-sm'));return;}
    panel.append(element('p','Finalized demo amount: '+money(i.amount_centavos),'font-medium'),element('p','Status: '+i.status.replaceAll('_',' ')+' · No real payment collected.','text-sm'));
    if(i.status!=='unpaid')return;
    const form=confirmationForm('Simulate payment');panel.append(form);
    form.addEventListener('submit',e=>{e.preventDefault();const d=formData(form);form.elements.password.value='';void run(async()=>{await api('/encounters/'+id+'/demo-payment','POST',{invoice_id:i.id,password:d.password,accepted:d.confirmed==='on'});await renderPatientInvoice(panel,id,run,notice);notice('Demo payment recorded. No funds moved.');});});
}
export async function renderFinance(root,run,notice){
    const panel=document.createElement('section');root.append(panel);mount(panel,'finance-template');
    const invoices=panel.querySelector('[data-finance-invoices]'),earnings=panel.querySelector('[data-finance-earnings]');
    let ip=1,ep=1;
    async function load(invoicePage=ip,earningPage=ep){
        const data=await api('/admin/finance?invoice_page='+invoicePage+'&earning_page='+earningPage);
        if(!panel.isConnected)return;
        ip=data.invoices.current_page;ep=data.earnings.current_page;
        for(const [key,current,last] of [['invoice',ip,data.invoices.last_page],['earning',ep,data.earnings.last_page]]){
            panel.querySelector('[data-'+key+'-prev]').disabled=current<=1;panel.querySelector('[data-'+key+'-next]').disabled=current>=last;
        }
        invoices.replaceChildren();earnings.replaceChildren();
        for(const i of data.invoices.data){
            const li=element('li','','rounded-lg border border-slate-200 p-3');
            li.append(element('strong','Encounter #'+i.encounter_id+' · '+money(i.amount_centavos)),element('p',i.basis+' · '+i.status.replaceAll('_',' '),'text-sm'));
            if(i.status==='demo_paid'){
                const form=confirmationForm('Simulate full refund',true);li.append(form);
                form.addEventListener('submit',e=>{e.preventDefault();const d=formData(form);form.elements.password.value='';void run(async()=>{await api('/admin/finance/encounters/'+i.encounter_id+'/refund','POST',{reason:d.reason,password:d.password,confirmed:d.confirmed==='on'});await load();notice('Demo refund recorded.');});});
            }invoices.append(li);
        }
        for(const e of data.earnings.data){
            const li=element('li','','rounded-lg border border-slate-200 p-3');
            li.append(element('strong','Doctor #'+e.doctor_id+' · '+money(e.amount_centavos)),element('p','Encounter #'+e.encounter_id+' · '+e.status.replaceAll('_',' '),'text-sm'));
            if(e.status==='pending_review'){
                const form=confirmationForm('Review and simulate payout');li.append(form);
                form.addEventListener('submit',event=>{event.preventDefault();const d=formData(form);form.elements.password.value='';void run(async()=>{await api('/admin/finance/earnings/'+e.id+'/payout','POST',{password:d.password,confirmed:d.confirmed==='on'});await load();notice('Demo payout recorded.');});});
            }earnings.append(li);
        }
        if(!data.invoices.data.length)invoices.append(element('li','No finalized invoices.','text-sm'));
        if(!data.earnings.data.length)earnings.append(element('li','No consultation earnings.','text-sm'));
    }
    for(const [key,action] of [['invoice-prev',()=>load(ip-1)],['invoice-next',()=>load(ip+1)],['earning-prev',()=>load(ip,ep-1)],['earning-next',()=>load(ip,ep+1)],['finance-refresh',()=>load()]])panel.querySelector('[data-'+key+']').addEventListener('click',()=>void run(action));
    await load();
}
export async function renderEarnings(root,run){
    const panel=document.createElement('section');panel.className='mt-6 border-t border-slate-200 pt-4';root.append(panel);mount(panel,'earnings-template');
    let page=1;const prev=panel.querySelector('[data-own-earnings-prev]'),next=panel.querySelector('[data-own-earnings-next]');
    async function load(target=page){
        const result=await api('/doctor/earnings?page='+target);if(!panel.isConnected)return;
        page=result.entries.current_page;prev.disabled=page<=1;next.disabled=page>=result.entries.last_page;
        panel.querySelector('[data-earnings-totals]').textContent='Total '+money(result.total_centavos)+' · Pending review '+money(result.pending_centavos);
        const list=panel.querySelector('[data-earnings-list]');list.replaceChildren(...result.entries.data.map(e=>element('li','Encounter #'+e.encounter_id+' · '+money(e.amount_centavos)+' · '+e.status.replaceAll('_',' '),'rounded-lg border border-slate-200 p-3 text-sm')));
        if(!result.entries.data.length)list.append(element('li','No earnings yet.','text-sm'));
    }
    prev.addEventListener('click',()=>void run(()=>load(page-1)));next.addEventListener('click',()=>void run(()=>load(page+1)));panel.querySelector('[data-earnings-refresh]').addEventListener('click',()=>void run(()=>load()));
    await load();
}
export function attachCoveredFinalization(detail,id,version,run,onDone){
    const form=confirmationForm('Finalize reconciled demo invoice');
    form.prepend(element('p','Confirm eligibility, the current rule, and authoritative annual co-payment reconciliation with the partner clinic.','text-sm'));
    detail.append(form);
    form.addEventListener('submit',e=>{e.preventDefault();const d=formData(form);form.elements.password.value='';void run(async()=>{await api('/csr/billing/'+id+'/finalize','POST',{version:version(),password:d.password,reconciled:d.confirmed==='on'});await onDone();});});
}
