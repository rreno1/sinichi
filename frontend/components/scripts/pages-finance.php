<?php
if (! isset($scriptNonce)) {
    http_response_code(404);
    exit;
}
?>
// finance
const module_pages_finance = (() => {
const {api} = module_shared_api;
const {element,formData,mount} = module_shared_dom;
const {money} = module_pages_billing_rules;

function confirmationForm(label,reason=false){
    const form=document.createElement('form');form.className='mt-3 space-y-2';
    if(reason){const l=element('label','Reason'),input=document.createElement('textarea');input.name='reason';input.required=true;input.maxLength=1000;l.append(input);form.append(l);}
    const l=element('label','Confirm password'),input=document.createElement('input');input.name='password';input.type='password';input.autocomplete='current-password';input.required=true;input.maxLength=255;l.append(input);
    const checkLabel=element('label',' I understand this is a simulation. No actual funds move.','flex items-start gap-2'),check=document.createElement('input');check.type='checkbox';check.name='confirmed';check.required=true;checkLabel.prepend(check);
    form.append(l,checkLabel,element('button',label,'secondary'));return form;
}
async function renderPatientInvoice(panel,id,run,notice){
    const result=await api('/encounters/'+id+'/billing');
    if(!panel.isConnected)return;
    const i=result.invoice,amount=i?.amount_centavos??(result.draft?.eligibility==='self_pay'?result.draft.estimated_charge_centavos:null);
    panel.replaceChildren(element('h3','Billing · consultation #'+id,'font-semibold'));
    if(amount==null){panel.append(element('p','Awaiting confirmed billing. Refresh after CSR review.','text-sm'));return;}
    panel.append(element('p','Consultation amount: '+money(amount),'font-medium'),element('p','Status: '+(i?.status||'awaiting authorization').replaceAll('_',' ')+' · Simulation only. No real funds move.','text-sm'));
    if(result.video_ready){panel.append(element('p','Payment requirement satisfied. Open the private video room.','text-sm'));return;}
    if(result.encounter_status!=='reserved'||(i&&i.status!=='unpaid'))return;
    const form=confirmationForm(amount===0?'Confirm zero charge':'Simulate card authorization');panel.append(form);
    if(amount>0){
        const label=element('label','Card network'),select=document.createElement('select');select.name='network';select.required=true;
        for(const [key,title] of [['visa','Visa debit / credit'],['mastercard','Mastercard debit / credit']]){const o=element('option',title);o.value=key;select.append(o);}
        label.append(select);form.prepend(label);
        form.prepend(element('p','Authorize the displayed amount now. Capture occurs only after successful documented consultation. Failed reservations release the authorization. Do not enter real card details.','text-sm'));
    }
    form.addEventListener('submit',e=>{e.preventDefault();const d=formData(form);form.elements.password.value='';void run(async()=>{await api('/encounters/'+id+'/demo-authorize','POST',{invoice_id:i?.id??null,expected_centavos:amount,network:d.network??null,password:d.password,accepted:d.confirmed==='on'});await renderPatientInvoice(panel,id,run,notice);notice('Demo payment requirement satisfied. Join video now.');});});
}
async function renderFinance(root,run,notice){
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
async function renderEarnings(root,run){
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
function attachCoveredFinalization(detail,id,version,run,onDone){
    const form=confirmationForm('Confirm covered charge before consultation');
    form.prepend(element('p','Confirm eligibility, the current rule, and authoritative annual co-payment reconciliation with the partner clinic.','text-sm'));
    detail.append(form);
    form.addEventListener('submit',e=>{e.preventDefault();const d=formData(form);form.elements.password.value='';void run(async()=>{await api('/csr/billing/'+id+'/finalize','POST',{version:version(),password:d.password,reconciled:d.confirmed==='on'});await onDone();});});
}
return {renderPatientInvoice, renderFinance, renderEarnings, attachCoveredFinalization};
})();
