<?php
require_once __DIR__.'/../bootstrap.php';
$pageTitle = 'Billing workspace';
require __DIR__.'/../components/page-start.php';
?>

<template id="account-template"><h2>Account security</h2><form><label>Current password<input name="current_password" type="password" required autocomplete="current-password"></label><label>New password<input name="password" type="password" required minlength="12" maxlength="255" autocomplete="new-password"></label><label>Confirm password<input name="password_confirmation" type="password" required minlength="12" maxlength="255" autocomplete="new-password"></label><button>Change password</button></form><button class="secondary mt-4" data-back>Back to workspace</button></template>

<template id="staff-onboarding-template"><h2>Complete staff onboarding</h2><p data-role class="mb-4 text-sm text-slate-600"></p><form><label>Contact number<input name="phone" type="tel" required maxlength="30" autocomplete="tel"></label><label>Department<input name="department" required maxlength="150"></label><label data-doctor hidden>Professional registration number<input name="professional_registration" maxlength="100" disabled></label><label class="flex items-start gap-2"><input type="checkbox" name="acknowledgment" required> I acknowledge that this is a synthetic-data development environment and will not enter real patient information.</label><button>Complete onboarding</button></form></template>

<template id="staff-template"><section class="dashboard-card"><div class="flex items-center justify-between gap-3"><h2 data-title>Work queue</h2><button class="secondary" data-refresh>Refresh</button></div><p class="mb-4 text-sm text-slate-500">Review and reconcile consultation billing · Synthetic records only</p><ul data-queue class="space-y-3"></ul><div class="mt-4 flex items-center justify-between gap-2"><button class="secondary" data-prev>Previous</button><span data-page></span><button class="secondary" data-next>Next</button></div><section data-detail class="mt-6 space-y-2 border-t border-slate-200 pt-4" hidden></section></section></template>

<template id="csr-billing-template"><h3 class="font-semibold">Billing review</h3><p data-billing-patient class="break-words text-sm"></p><p class="text-sm text-slate-600">Confirm the patient's selected accredited clinic, benefit eligibility and prior annual co-payments from authorized records. Estimates are not payable bills.</p><form data-billing-form><label>Eligibility<select name="eligibility"><option value="unconfirmed">Unconfirmed</option><option value="confirmed">Confirmed covered</option><option value="not_covered">Not covered — review needed</option></select></label><label>Verification reference<input name="eligibility_reference" maxlength="150" required autocomplete="off"></label><section data-covered-fields hidden class="space-y-3"><label>Partner clinic<select name="clinic_code"></select></label><label>Confirmed prior annual co-payments (PHP)<input name="prior" type="number" min="0" max="1000000" step="0.01"></label></section><label class="flex items-start gap-2"><input name="confirmed" type="checkbox" required> I have checked the applicable eligibility and records for this synthetic case.</label><button>Calculate and save draft</button></form><p data-estimate class="rounded-lg bg-slate-100 p-3 text-sm" role="status"></p><button data-close-billing class="secondary">Close case</button></template>
<?php require __DIR__.'/../components/footer.php'; ?>

<script nonce="<?= frontendEscape($scriptNonce) ?>">
const API_ORIGIN = <?= json_encode($apiOrigin, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
const pageRole = 'csr';
const rolePaths = {patient:'/patients/dashboard.php',doctor:'/doctors/dashboard.php',csr:'/csr/dashboard.php',admin:'/admin/dashboard.php'};
<?php require __DIR__.'/../components/scripts/shared-api.php'; ?>
<?php require __DIR__.'/../components/scripts/shared-dom.php'; ?>
<?php require __DIR__.'/../components/scripts/pages-auth.php'; ?>
<?php require __DIR__.'/../components/scripts/pages-staff-onboarding.php'; ?>
<?php require __DIR__.'/../components/scripts/pages-billing-rules.php'; ?>
<?php require __DIR__.'/../components/scripts/pages-finance.php'; ?>
// staff
const module_pages_staff = (() => {
const {api} = module_shared_api;
const {mount,element,formData} = module_shared_dom;
const {attachCoveredFinalization} = module_pages_finance;
const {money,centavos} = module_pages_billing_rules;
async function renderStaff(root,run){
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
return {renderStaff};
})();

const {renderStaff} = module_pages_staff;
const {renderStaffOnboarding} = module_pages_staff_onboarding;
async function renderRoleWorkspace(user) {
    if (!user.onboarding_complete) { renderStaffOnboarding(root,user,run,show); return; }
    await renderStaff(root,run);
}
<?php require __DIR__.'/../components/scripts/workspace.php'; ?>
</script>
</body>
</html>
