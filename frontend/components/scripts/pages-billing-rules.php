<?php
if (! isset($scriptNonce)) {
    http_response_code(404);
    exit;
}
?>
// billing-rules
const module_pages_billing_rules = (() => {
const {api} = module_shared_api;
const {element,formData} = module_shared_dom;
const money=centavos=>new Intl.NumberFormat('en-PH',{style:'currency',currency:'PHP'}).format(centavos/100);
function centavos(value){
    if(!/^\d+(?:\.\d{1,2})?$/.test(String(value)))throw new Error('Enter a valid monetary amount with up to two decimal places.');
    const [whole,fraction='']=String(value).split('.');
    const amount=Number(whole)*100+Number(fraction.padEnd(2,'0'));
    if(!Number.isSafeInteger(amount)||amount<0)throw new Error('Invalid monetary amount.');
    return amount;
}
async function renderBillingRules(root,run,notice){
    root.append(document.getElementById('billing-rule-template').content.cloneNode(true));
    const form=root.querySelector('[data-rule-form]'),list=root.querySelector('[data-rule-list]'),prev=root.querySelector('[data-rule-prev]'),next=root.querySelector('[data-rule-next]');
    let page=1;
    function sync(){
        const isPublic=form.elements.provider_type.value==='public';
        for(const key of ['copay','cap']){if(isPublic)form.elements[key].value='0';form.elements[key].readOnly=isPublic;}
    }
    form.elements.provider_type.addEventListener('change',sync);
    async function load(target=page){
        const result=await api('/admin/billing-rules?page='+target);
        if(!list.isConnected)return;
        page=result.current_page;prev.disabled=page<=1;next.disabled=page>=result.last_page;
        root.querySelector('[data-rule-page]').textContent=page+' / '+result.last_page;
        list.replaceChildren(...result.data.map(r=>{
            const li=element('li','','rounded-lg border border-slate-200 p-3 text-sm');
            li.append(element('strong',r.clinic_name+' · '+r.provider_type),element('p','Effective '+r.effective_from+' · Review by '+r.review_due_on),element('p','Configured co-payment '+money(r.approved_copay_centavos)+' · Annual ceiling '+money(r.annual_cap_centavos)),element('p',r.issuance,'text-slate-500'));
            return li;
        }));
        if(!result.data.length)list.append(element('li','No reviewed rule versions configured. Billing estimates remain blocked.','text-sm text-slate-500'));
    }
    form.addEventListener('submit',e=>{
        e.preventDefault();const d=formData(form);form.elements.password.value='';
        void run(async()=>{
            const {copay,cap,...values}=d;
            await api('/admin/billing-rules','POST',{...values,approved_copay_centavos:centavos(copay),annual_cap_centavos:centavos(cap),confirmed:d.confirmed==='on'});
            form.reset();sync();await load(1);notice('New immutable rule version recorded.');
        });
    });
    prev.addEventListener('click',()=>void run(()=>load(page-1)));next.addEventListener('click',()=>void run(()=>load(page+1)));
    sync();await load();
}
return {money, centavos, renderBillingRules};
})();
