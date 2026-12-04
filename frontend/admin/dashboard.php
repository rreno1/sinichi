<?php
require_once __DIR__.'/../bootstrap.php';
$pageTitle = 'Administration';
require __DIR__.'/../components/page-start.php';
?>

<template id="account-template"><h2>Account security</h2><form><label>Current password<input name="current_password" type="password" required autocomplete="current-password"></label><label>New password<input name="password" type="password" required minlength="12" maxlength="255" autocomplete="new-password"></label><label>Confirm password<input name="password_confirmation" type="password" required minlength="12" maxlength="255" autocomplete="new-password"></label><button>Change password</button></form><button class="secondary mt-4" data-back>Back to workspace</button></template>

<template id="staff-onboarding-template"><h2>Complete staff onboarding</h2><p data-role class="mb-4 text-sm text-slate-600"></p><form><label>Contact number<input name="phone" type="tel" required maxlength="30" autocomplete="tel"></label><label>Department<input name="department" required maxlength="150"></label><label data-doctor hidden>Professional registration number<input name="professional_registration" maxlength="100" disabled></label><label class="flex items-start gap-2"><input type="checkbox" name="acknowledgment" required> I acknowledge that this is a synthetic-data development environment and will not enter real patient information.</label><button>Complete onboarding</button></form></template>

<template id="admin-template"><h2>Staff management</h2><p class="mb-4 text-sm text-slate-600">Create staff accounts and manage access. Public registration is patient-only.</p><form data-invite><label>Full name<input name="name" required maxlength="150"></label><label>Work email<input name="email" type="email" required maxlength="254"></label><label>Role<select name="role"><option value="csr">Customer service</option><option value="doctor">Doctor</option></select></label><button>Create invitation</button></form><section data-invitation class="mt-4 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm" hidden><h3 class="font-semibold">One-time activation code</h3><p class="my-2">Share privately with the intended staff member. This code expires after 24 hours and cannot be retrieved later.</p><p data-email class="font-medium"></p><code data-code class="my-2 block break-all rounded bg-white p-2"></code><p data-expiry></p><button class="secondary mt-2" data-dismiss>Dismiss code</button></section><hr><div class="flex items-center justify-between gap-3"><h2>Staff accounts</h2><button class="secondary" data-refresh>Refresh</button></div><ul class="space-y-3" data-staff></ul><div class="mt-4 flex items-center justify-between"><button class="secondary" data-prev>Previous</button><span data-page></span><button class="secondary" data-next>Next</button></div></template>

<template id="schedule-template"><h2>Doctor shifts</h2><p class="mb-3 text-sm text-slate-600">Schedule reviewed doctors. Set compensation per completed consultation (PHP); no payment is issued in this preview.</p><form data-shift><label>Doctor<select name="doctor_id" required></select></label><label>Shift start (local time)<input type="datetime-local" name="starts_at" required></label><label>Shift end (local time)<input type="datetime-local" name="ends_at" required></label><label>Fee per completed consultation (PHP)<input type="number" name="fee" min="0" max="100000" step="0.01" required></label><button>Schedule shift</button></form><h3 class="mt-6 font-semibold">Credential review</h3><ul data-doctors class="mt-2 space-y-2"></ul><h3 class="mt-6 font-semibold">Upcoming shifts</h3><ul data-shifts class="mt-2 space-y-2"></ul></template>

<template id="identity-admin-template"><h2>Patient identity review</h2><p class="mb-3 text-sm text-slate-600">Restricted evidence access. Recent password confirmation is required for every five-minute review window.</p><form data-confirm-review><label>Current password<input name="password" type="password" required maxlength="255" autocomplete="current-password"></label><button>Unlock review for 5 minutes</button></form><section data-review-workspace hidden><div class="my-3 flex items-center justify-between"><p data-review-time class="text-sm text-slate-600" role="status"></p><button class="secondary" data-lock-review>Lock review</button></div><ul data-review-list class="space-y-2"></ul><div class="my-3 flex items-center justify-between"><button class="secondary" data-id-prev>Previous</button><span data-id-page></span><button class="secondary" data-id-next>Next</button></div><section data-review-detail hidden class="mt-4 space-y-3 border-t border-slate-200 pt-4"><h3 class="font-semibold">Patient evidence</h3><p data-review-patient class="break-words text-sm"></p><div class="grid grid-cols-2 gap-3"><img data-review-card alt="Submitted card" class="w-full rounded-lg border border-slate-200 object-contain"><img data-review-selfie alt="Submitted selfie" class="w-full rounded-lg border border-slate-200 object-contain"></div><form data-review-decision><label>Decision<select name="decision"><option value="resubmit">Request resubmission</option><option value="approved">Approve identity and membership</option></select></label><section data-approve-fields hidden class="space-y-3"><label class="flex items-start gap-2"><input type="checkbox" name="identity_confirmed"> Identity details and photo have been manually checked.</label><label data-membership-check class="flex items-start gap-2"><input type="checkbox" name="membership_confirmed"> Membership confirmed through authorized records.</label><label data-membership-reference>Membership verification reference<input name="membership_reference" maxlength="150" autocomplete="off"></label></section><label data-reason>Reason<select name="reason"><option value="unreadable">Unreadable capture</option><option value="details_mismatch">Details mismatch</option><option value="membership_unconfirmed">Membership unconfirmed</option><option value="additional_review">Additional review required</option></select></label><button data-review-submit disabled>Save decision</button></form></section></section></template>

<template id="billing-rule-template"><h2>PhilHealth rule versions</h2><p class="mb-3 text-sm text-slate-600">Synthetic preview only. Confirm official rules and the accredited clinic agreement before recording a version. Rule versions cannot be overwritten. Review within 31 days.</p><form data-rule-form><label>Clinic code<input name="clinic_code" required maxlength="80"></label><label>Clinic name<input name="clinic_name" required maxlength="150"></label><label>Clinic type<select name="provider_type"><option value="private">Private YAKAP</option><option value="public">Public YAKAP</option></select></label><label>Effective date<input name="effective_from" type="date" required></label><label>Review due<input name="review_due_on" type="date" required></label><label>Approved co-payment for this service (PHP)<input name="copay" type="number" min="0" max="900" step="0.01" required></label><label>Annual co-payment ceiling (PHP)<input name="cap" type="number" min="0" max="900" step="0.01" required></label><label>Official PhilHealth source URL<input name="source_url" type="url" required maxlength="500"></label><label>Issuance reference<input name="issuance" required maxlength="150"></label><label>Partner agreement reference<input name="partner_reference" required maxlength="150"></label><label class="flex items-start gap-2"><input name="confirmed" type="checkbox" required> I reviewed the current rules and partner arrangement for this synthetic configuration.</label><label>Confirm administrator password<input name="password" type="password" required maxlength="255" autocomplete="current-password"></label><button>Create rule version</button></form><ul data-rule-list class="mt-4 space-y-2"></ul><div class="mt-3 flex items-center justify-between"><button data-rule-prev class="secondary">Previous</button><span data-rule-page></span><button data-rule-next class="secondary">Next</button></div></template>

<template id="self-pay-rate-template"><hr><h2>Self-pay consultation fee</h2><p data-current-rate class="text-sm text-slate-600"></p><form data-rate-form><label>Consultation fee (PHP)<input name="amount" type="number" min="0" max="100000" step="0.01" required></label><label>Confirm password<input name="password" type="password" autocomplete="current-password" required maxlength="255"></label><label class="flex items-start gap-2"><input name="confirmed" type="checkbox" required> Set a new fee for future requests only.</label><button>Save new fee version</button></form></template>

<template id="finance-template"><hr><h2>Financial simulation</h2><p class="text-sm text-slate-600">Synthetic transactions only. No actual money is collected, refunded or transferred.</p><h3 class="mt-4 font-semibold">Consultation invoices</h3><ul data-finance-invoices class="my-3 space-y-2"></ul><div class="flex gap-2"><button data-invoice-prev class="secondary">Previous</button><button data-invoice-next class="secondary">Next</button></div><h3 class="mt-4 font-semibold">Doctor earnings</h3><ul data-finance-earnings class="my-3 space-y-2"></ul><div class="flex gap-2"><button data-earning-prev class="secondary">Previous</button><button data-earning-next class="secondary">Next</button></div><button data-finance-refresh class="secondary mt-3">Refresh finance</button></template>
<?php require __DIR__.'/../components/footer.php'; ?>

<script nonce="<?= frontendEscape($scriptNonce) ?>">
const API_ORIGIN = <?= json_encode($apiOrigin, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
const pageRole = 'admin';
const rolePaths = {patient:'/patients/dashboard.php',doctor:'/doctors/dashboard.php',csr:'/csr/dashboard.php',admin:'/admin/dashboard.php'};
<?php require __DIR__.'/../components/scripts/shared-api.php'; ?>
<?php require __DIR__.'/../components/scripts/shared-dom.php'; ?>
<?php require __DIR__.'/../components/scripts/pages-auth.php'; ?>
<?php require __DIR__.'/../components/scripts/pages-staff-onboarding.php'; ?>
<?php require __DIR__.'/../components/scripts/pages-billing-rules.php'; ?>
<?php require __DIR__.'/../components/scripts/pages-finance.php'; ?>
<?php require __DIR__.'/../components/scripts/pages-self-pay-rate.php'; ?>
<?php require __DIR__.'/../components/scripts/pages-identity-review.php'; ?>
// admin
const module_pages_admin = (() => {
const {api} = module_shared_api;
const {renderFinance} = module_pages_finance;
const {renderSelfPayRate} = module_pages_self_pay_rate;
const {renderBillingRules} = module_pages_billing_rules;
const {renderIdentityReview} = module_pages_identity_review;
const {mount,element,formData} = module_shared_dom;
async function renderStaff(root,run,notice){
    mount(root,'admin-template');
    const list=root.querySelector('[data-staff]'),invitation=root.querySelector('[data-invitation]'),form=root.querySelector('[data-invite]');
    const prev=root.querySelector('[data-prev]'),next=root.querySelector('[data-next]');
    let page=1;
    function clearCode(){
        for(const field of ['email','code','expiry'])invitation.querySelector('[data-'+field+']').textContent='';
        invitation.hidden=true;
    }
    function showCode(result){
        invitation.querySelector('[data-email]').textContent=result.user.email;
        invitation.querySelector('[data-code]').textContent=result.activation_code;
        invitation.querySelector('[data-expiry]').textContent='Expires: '+new Date(result.expires_at).toLocaleString();
        invitation.hidden=false;
    }
    root.querySelector('[data-dismiss]').addEventListener('click',clearCode);
    async function load(target=page){
        const result=await api('/admin/staff?page='+target);
        page=result.current_page;
        prev.disabled=page<=1;next.disabled=page>=result.last_page;
        root.querySelector('[data-page]').textContent=page+' / '+result.last_page;
        list.replaceChildren();
        for(const user of result.data){
            const row=element('li','','rounded-lg border border-slate-200 p-3 space-y-2');
            row.append(element('strong',user.name),element('p',user.email,'break-all text-sm text-slate-600'),element('p',user.role+' · '+user.account_status+' · '+(user.staff_profile_exists?'Onboarded':'Onboarding pending'),'text-sm'));
            if(user.account_status==='invited'){
                const button=element('button','Reissue invitation','secondary');
                button.addEventListener('click',()=>void run(async()=>{clearCode();showCode(await api('/admin/staff/'+user.id+'/invitation','POST'));await load();}));
                row.append(button);
            }else{
                const suspend=user.account_status==='active';
                const button=element('button',suspend?'Suspend access':'Restore access','secondary');
                button.addEventListener('click',()=>{if(!window.confirm((suspend?'Suspend':'Restore')+' access for '+user.email+'?'))return;void run(async()=>{await api('/admin/staff/'+user.id+'/status','PATCH',{status:suspend?'suspended':'active'});await load();notice('Account status updated.');});});
                row.append(button);
            }
            list.append(row);
        }
        if(!result.data.length)list.append(element('li','No staff accounts yet.','text-sm text-slate-500'));
    }
    form.addEventListener('submit',e=>{e.preventDefault();const data=formData(form);void run(async()=>{clearCode();showCode(await api('/admin/staff','POST',data));form.reset();await load(1);});});
    root.querySelector('[data-refresh]').addEventListener('click',()=>void run(()=>load()));
    prev.addEventListener('click',()=>void run(()=>load(page-1)));
    next.addEventListener('click',()=>void run(()=>load(page+1)));
    await load();
}

async function renderSchedule(root,run,notice){
    const panel=document.getElementById('schedule-template').content.cloneNode(true);
    root.append(panel);
    const form=root.querySelector('[data-shift]'),doctors=root.querySelector('[data-doctors]'),shifts=root.querySelector('[data-shifts]');
    async function load(){
        const result=await api('/admin/doctor-shifts');
        doctors.replaceChildren();shifts.replaceChildren();form.elements.doctor_id.replaceChildren();
        for(const d of result.doctors){
            const reviewed=Boolean(d.doctor_availability?.credential_reviewed_at);
            const row=element('li',d.name+' · '+(reviewed?'Reviewed':'Review pending'),'rounded-lg border border-slate-200 p-3 text-sm');
            if(reviewed){const option=element('option',d.name);option.value=d.id;form.elements.doctor_id.append(option);}
            else{const button=element('button','Record credential review','secondary mt-2 block');button.addEventListener('click',()=>{if(window.confirm('Confirm that you have checked the doctor’s credentials through an authorized source.'))void run(async()=>{await api('/admin/doctors/'+d.id+'/verify','POST',{confirmed:true});await load();});});row.append(button);}
            doctors.append(row);
        }
        for(const s of result.shifts)shifts.append(element('li',s.doctor.name+' · '+new Date(s.starts_at).toLocaleString()+' – '+new Date(s.ends_at).toLocaleString()+' · PHP '+(s.fee_centavos/100).toFixed(2)+'/completed consult','rounded-lg border border-slate-200 p-3 text-sm'));
        form.querySelector('button').disabled=!form.elements.doctor_id.options.length;
    }
    form.addEventListener('submit',e=>{e.preventDefault();const d=formData(form);void run(async()=>{await api('/admin/doctor-shifts','POST',{doctor_id:Number(d.doctor_id),starts_at:new Date(d.starts_at).toISOString(),ends_at:new Date(d.ends_at).toISOString(),fee_centavos:Math.round(Number(d.fee)*100)});form.reset();await load();notice('Shift scheduled.');});});
    await load();
}
async function renderAdmin(root,run,notice){
    const sections={staff:'Staff',shifts:'Shifts',identity:'Identity',billing:'Billing'};
    const shell=element('div','','space-y-4');
    const nav=element('nav','','grid grid-cols-2 gap-2 sm:grid-cols-4');
    nav.setAttribute('aria-label','Administration sections');
    const host=element('div');
    shell.append(nav,host);
    root.replaceChildren(shell);
    const links={};
    for(const [key,label] of Object.entries(sections)){
        const link=element('a',label,'admin-section-link');
        link.href='#'+key;
        nav.append(link);
        links[key]=link;
    }
    let pane=null,activeKey=null;
    function clear(){
        pane?.replaceChildren();
        host.replaceChildren();
        pane=null;
    }
    function fromUrl(){
        const key=location.hash.slice(1);
        return Object.hasOwn(sections,key)?key:'staff';
    }
    async function activate(key,moveFocus=false){
        if(!shell.isConnected)return;
        clear();
        activeKey=key;
        for(const [section,link] of Object.entries(links)){
            if(section===key)link.setAttribute('aria-current','location');
            else link.removeAttribute('aria-current');
        }
        const current=element('section','','dashboard-card');
        pane=current;
        current.tabIndex=-1;
        current.setAttribute('aria-label',sections[key]);
        current.setAttribute('aria-busy','true');
        const status=element('p','Loading '+sections[key].toLowerCase()+'…','text-sm text-slate-600');
        status.setAttribute('role','status');
        host.append(status,current);
        current.hidden=true;
        current.inert=true;
        if(moveFocus){status.tabIndex=-1;status.focus({preventScroll:true});}
        const stillHere=()=>pane===current&&current.isConnected;
        try{
            if(key==='staff')await renderStaff(current,run,notice);
            else if(key==='shifts')await renderSchedule(current,run,notice);
            else if(key==='identity')renderIdentityReview(current,run,notice);
            else{
                await renderBillingRules(current,run,notice);
                if(stillHere())await renderSelfPayRate(current,run,notice);
                if(stillHere())await renderFinance(current,run,notice);
            }
            if(!stillHere())return;
            current.hidden=false;
            current.inert=false;
            if(moveFocus&&document.activeElement===status){
                const heading=current.querySelector('h2')||current;
                heading.tabIndex=-1;
                heading.focus({preventScroll:true});
            }
        }catch(e){
            if(!stillHere())return;
            if(e.status===401||(e.status===403&&e.message==='Account unavailable.')){
                location.replace('/auth/login.php');
                return;
            }
            current.replaceChildren();
            const message=element('p','Could not load '+sections[key].toLowerCase()+'. Please try again.','mb-4 text-sm text-slate-600');
            message.setAttribute('role','alert');
            const retry=element('button','Retry','secondary');
            retry.type='button';
            retry.addEventListener('click',()=>void activate(key,true));
            current.append(message,retry);
            current.hidden=false;
            current.inert=false;
            if(moveFocus&&document.activeElement===status)retry.focus({preventScroll:true});
        }finally{
            if(stillHere()){
                status.remove();
                current.hidden=false;
                current.inert=false;
                current.setAttribute('aria-busy','false');
            }
        }
    }
    const onHash=()=>{
        const key=fromUrl();
        if(key!==activeKey)void activate(key,true);
    };
    window.addEventListener('hashchange',onHash);
    const lifecycle=new MutationObserver(()=>{
        if(!shell.isConnected){
            window.removeEventListener('hashchange',onHash);
            clear();
            lifecycle.disconnect();
        }
    });
    lifecycle.observe(root,{childList:true});
    await activate(fromUrl());
}
return {renderAdmin};
})();

const {renderAdmin} = module_pages_admin;
const {renderStaffOnboarding} = module_pages_staff_onboarding;
async function renderRoleWorkspace(user) {
    if (!user.onboarding_complete) { renderStaffOnboarding(root,user,run,show); return; }
    await renderAdmin(root,run,notice);
}
<?php require __DIR__.'/../components/scripts/workspace.php'; ?>
</script>
</body>
</html>
