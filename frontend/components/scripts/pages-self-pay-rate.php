<?php
if (! isset($scriptNonce)) {
    http_response_code(404);
    exit;
}
?>
// self-pay-rate
const module_pages_self_pay_rate = (() => {
const {api} = module_shared_api;
const {formData} = module_shared_dom;
const {money,centavos} = module_pages_billing_rules;
async function renderSelfPayRate(root,run,notice){
    root.append(document.getElementById('self-pay-rate-template').content.cloneNode(true));
    const form=root.querySelector('[data-rate-form]'),status=root.querySelector('[data-current-rate]');
    async function load(){const result=await api('/admin/self-pay-rates');status.textContent=result.data.length?'Current fee: '+money(result.data[0].amount_centavos):'No self-pay fee configured.';}
    form.addEventListener('submit',e=>{e.preventDefault();const data=formData(form);form.elements.password.value='';void run(async()=>{await api('/admin/self-pay-rates','POST',{amount_centavos:centavos(data.amount),password:data.password,confirmed:data.confirmed==='on'});form.reset();await load();notice('Self-pay fee version saved.');});});
    await load();
}
return {renderSelfPayRate};
})();
