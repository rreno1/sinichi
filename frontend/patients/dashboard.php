<?php
require_once __DIR__.'/../bootstrap.php';
$patientNavigation = true;
$pageTitle = ($_GET['view'] ?? '') === 'profile' ? 'Patient profile' : 'Patient dashboard';
require __DIR__.'/../components/page-start.php';
?>

<template id="account-template"><h2>Account security</h2><form><label>Current password<input name="current_password" type="password" required autocomplete="current-password"></label><label>New password<input name="password" type="password" required minlength="12" maxlength="255" autocomplete="new-password"></label><label>Confirm password<input name="password_confirmation" type="password" required minlength="12" maxlength="255" autocomplete="new-password"></label><button>Change password</button></form><button class="secondary mt-4" data-back>Back to profile</button></template>

<template id="onboarding-template"><h2>Patient profile</h2><form data-form="onboard"><label>Date of birth<input type="date" name="birth_date" required></label><label>Contact number<input type="tel" name="phone" maxlength="30" required></label><label>Home address<textarea name="address" maxlength="500" required rows="2"></textarea></label><label class="flex items-start gap-2"><input class="mt-1" type="checkbox" name="consent" required> I understand this is a development prototype using synthetic data only.</label><button>Save profile</button></form></template>

<template id="patient-template">
<div class="patient-layout">
    <section class="dashboard-card care-card" id="care-request" aria-labelledby="care-request-heading">
        <h2 id="care-request-heading">See a doctor</h2>
        <div class="patient-actions">
            <button type="button" data-refresh-availability aria-haspopup="dialog">Request a doctor</button>
            <button type="button" class="secondary" data-scheduled-doctors aria-haspopup="dialog" aria-controls="scheduled-doctors">Browse scheduled doctors</button>
        </div>
        <div class="availability patient-availability" data-capacity data-state="loading">
            <p data-capacity-message role="status">Checking doctor availability…</p>
            <a class="underline" href="#care-history" data-active-link hidden>Go to current consultation</a>
        </div>
        <p class="patient-emergency">Not for emergencies. Seek emergency services immediately if you need urgent help.</p>
    </section>
    <dialog id="scheduled-doctors" class="patient-dialog" aria-labelledby="scheduled-doctors-title">
        <div class="patient-dialog-inner">
            <div class="flex items-start justify-between gap-3">
                <h2 id="scheduled-doctors-title">Scheduled doctors</h2>
                <button type="button" class="patient-dialog-close" data-dialog-close aria-label="Close scheduled doctors">×</button>
            </div>
            <div class="space-y-3" data-roster-content></div>
        </div>
    </dialog>
    <dialog id="request-doctor" class="patient-dialog" aria-labelledby="request-doctor-title">
        <div class="patient-dialog-inner">
            <div class="flex items-start justify-between gap-3">
                <h2 id="request-doctor-title">Request a doctor</h2>
                <button type="button" class="patient-dialog-close" data-dialog-close aria-label="Close doctor request">×</button>
            </div>
            <ol class="patient-steps" aria-label="Consultation progress">
                <li data-care-step="details" aria-current="step">Details</li>
                <li data-care-step="matching">Matching</li>
                <li data-care-step="join">Join</li>
            </ol>
            <p data-guide-status role="status" class="patient-guide-status"></p>
            <p data-guide-error role="alert" class="message message-error" hidden></p>
            <div data-guide-actions class="patient-history-actions"></div>
            <form data-form="encounter" hidden inert>
            <label>What would you like to discuss?<textarea name="concern" maxlength="2000" rows="3" required></textarea></label>
            <label>Current location<textarea name="current_location" maxlength="500" rows="2" required></textarea></label>
            <label>Payment option<select name="coverage_id"><option value="">Self-pay (no PhilHealth deduction)</option></select></label>
            <section data-self-pay class="rounded-lg bg-slate-100 p-3 text-sm">
                <p data-price></p>
                <label class="flex items-start gap-2"><input type="checkbox" name="accept_price"> I accept the displayed self-pay estimate. No payment is collected in this prototype.</label>
            </section>
            <button data-request disabled>Submit consultation request</button>
        </form>
        </div>
    </dialog>
    <section class="dashboard-card history-card" id="care-history" tabindex="-1">
        <div class="flex items-center justify-between gap-3">
            <h2>Consultation History</h2>
            <button class="secondary" type="button" data-refresh-requests>Refresh</button>
        </div>
        <ul data-encounters class="space-y-2"></ul>
        <dialog data-billing-dialog class="patient-dialog" aria-label="Consultation billing">
            <div class="patient-dialog-inner">
                <div class="flex justify-end"><button type="button" data-close-billing class="patient-dialog-close" aria-label="Close billing">×</button></div>
                <section data-billing-content></section>
            </div>
        </dialog>
    </section>
    <section data-patient-video hidden class="dashboard-card consultation-panel"></section>
    <section data-clinical-summary hidden class="dashboard-card space-y-2"></section>
</div>
</template>

<template id="patient-profile-template">
    <div class="patient-profile-grid">
        <section class="dashboard-card">
            <h2>Personal information</h2>
            <dl class="patient-profile-details" data-profile-details></dl>
            <button class="secondary" type="button" data-edit-profile>Edit profile</button>
            <a href="/patients/dashboard.php" data-profile-verify hidden>Continue identity verification</a>
        </section>
        <section class="dashboard-card" id="coverage">
            <h2>Coverage</h2>
            <p data-membership class="mb-3 text-sm text-slate-600"></p>
            <form data-form="coverage">
                <label>Demo PhilHealth member reference<input name="member_number" maxlength="100" required></label>
                <button class="secondary">Register PhilHealth membership</button>
            </form>
        </section>
        <section class="dashboard-card">
            <h2>Password and security</h2>
            <p class="mb-3 text-sm text-slate-600">Manage the password you use to sign in.</p>
            <button class="secondary" type="button" data-open-security>Change password</button>
        </section>
        <section id="health-profile" class="dashboard-card" data-health-profile></section>
    </div>
</template>

<template id="identity-template"><div class="flex items-center justify-between gap-3"><h2>Identity verification</h2><button class="secondary" data-edit-profile>Edit profile</button></div><p class="mb-4 rounded-lg bg-amber-50 p-3 text-sm text-amber-900">Use fictional demonstration identification and a test subject only. Do not capture real identification or patient data. For emergencies, seek immediate emergency assistance.</p><p data-identity-status class="mb-4 text-sm" role="status"></p><form data-membership-form><label>Demo PhilHealth membership reference<input name="member_number" required maxlength="100" autocomplete="off"></label><button>Save membership</button></form><section data-capture hidden><h3 class="mb-2 font-semibold">Capture two images</h3><p class="mb-3 text-sm text-slate-600">Capture all readable card details, then capture a separate selfie. No gallery picker is provided.</p><label>Government-issued ID type<select data-id-type><option value="national_id">National ID</option><option value="passport">Passport</option><option value="drivers_license">Driver’s license</option><option value="other_government">Other government ID (manual review)</option><option value="philhealth">PhilHealth ID</option></select></label><video data-camera playsinline muted class="aspect-video w-full rounded-lg bg-slate-900 object-contain" hidden></video><p data-camera-status class="my-2 text-sm" role="status"></p><div class="flex flex-wrap gap-2"><button type="button" class="secondary" data-start-card>Open card camera</button><button type="button" class="secondary" data-start-selfie>Open selfie camera</button><button type="button" data-snap disabled>Capture</button><button type="button" class="secondary" data-stop>Stop camera</button></div><div class="my-4 grid grid-cols-2 gap-3"><figure><img data-card-preview hidden alt="Captured demo card" class="aspect-video w-full rounded-lg object-contain"><figcaption class="text-xs">Card</figcaption></figure><figure><img data-selfie-preview hidden alt="Captured demo selfie" class="aspect-video w-full rounded-lg object-contain"><figcaption class="text-xs">Selfie</figcaption></figure></div><form data-submit-evidence><label class="flex items-start gap-2"><input name="acknowledgment" type="checkbox" required> I confirm these are synthetic demonstration images. They will be securely transmitted for manual review.</label><button data-evidence-submit disabled>Submit for review</button></form></section><button class="secondary mt-4" data-refresh-identity>Refresh status</button></template>

<template id="health-profile-template"><h2>Health profile</h2><p class="text-sm text-slate-600">Patient-reported information. Use synthetic information only. Leave unknown details blank rather than assuming none.</p><form data-health-form><label>Known allergies<textarea name="allergies" rows="2" maxlength="3000"></textarea></label><label>Existing medical conditions<textarea name="conditions" rows="2" maxlength="3000"></textarea></label><label>Current medications<textarea name="medications" rows="2" maxlength="3000"></textarea></label><label>Relevant medical or surgical history<textarea name="history" rows="2" maxlength="3000"></textarea></label><button>Save health profile</button></form></template>

<template id="health-onboarding-template"><p class="text-xs font-semibold uppercase tracking-widest text-teal-700">Onboarding · Health information</p><p class="mt-2 mb-4 text-sm text-slate-600">Help your doctor understand your medical background. Unknown information may be left blank. Complete this step before identity verification and urgent care.</p><section data-health-onboarding></section></template>

<template id="video-room-template"><h2 class="font-semibold">Private video consultation</h2><p class="text-xs text-slate-600">Synthetic testing only. This app does not record the call.</p><p data-call-status role="status" class="my-3 rounded-lg bg-slate-100 p-3 text-sm">Ready to join.</p><div class="video-stage relative overflow-hidden rounded-xl bg-slate-900 aspect-video"><video data-remote autoplay playsinline class="h-full w-full object-contain"></video><video data-local autoplay playsinline muted class="absolute bottom-2 right-2 w-1/4 rounded-lg bg-slate-800 object-cover"></video></div><div class="video-controls mt-3 flex flex-wrap gap-2"><button data-join-call>Join video call</button><button data-mic class="secondary" disabled>Mute mic</button><button data-camera-toggle class="secondary" disabled>Turn camera off</button><button data-restart-call class="secondary" disabled>Reconnect</button><button data-end-call class="danger" disabled>End call</button></div><button data-complete-call class="secondary mt-3" hidden>Complete demo encounter</button><p class="mt-2 text-xs text-slate-500">If disconnected, retry promptly. For emergencies, seek appropriate emergency services.</p></template>

<template id="clinical-documents-template"><h2>Clinical documents</h2><p class="my-2 text-sm text-amber-900">Synthetic preview only. Not a valid prescription or referral. No dispensing or actual medical use.</p><ul data-document-list class="space-y-3"></ul><h3 class="mt-5 font-semibold">Add document</h3><form data-document-form><label>Document type<select name="kind"><option value="prescription">Prescription preview</option><option value="referral">Referral preview</option></select></label><section data-medication-fields><div data-medication-items class="space-y-4"></div><button type="button" data-add-medication class="secondary mt-2">Add medication</button><label class="flex items-start gap-2"><input type="checkbox" name="non_controlled_confirmed"> I confirm this synthetic example is not for controlled drugs or actual dispensing.</label></section><section data-referral-fields hidden><label>Receiving facility or specialty<input name="destination" maxlength="300"></label><label>Reason for referral<textarea name="reason" maxlength="3000"></textarea></label><label>Urgency<select name="urgency"><option value="routine">Routine</option><option value="prompt">Prompt</option><option value="emergency">Emergency</option></select></label><label>Instructions<textarea name="instructions" maxlength="3000"></textarea></label></section><label>Confirm password<input name="password" type="password" autocomplete="current-password" maxlength="255" required></label><label class="flex items-start gap-2"><input name="confirmed" type="checkbox" required> I reviewed this synthetic document.</label><button>Attest document preview</button></form><h3 class="mt-5 font-semibold">Clinical note amendments</h3><p class="text-sm text-slate-600">Corrections are appended. The original attested note remains unchanged.</p><ul data-amendment-list class="my-3 space-y-2"></ul><form data-amendment-form><label>Field<select name="field"><option value="subjective">Subjective</option><option value="objective">Objective</option><option value="assessment">Assessment</option><option value="plan">Plan</option><option value="provider_location">Provider location</option><option value="companions">Companions</option><option value="remote_limitations">Remote limitations</option><option value="patient_summary">Patient summary</option></select></label><label>Correction<textarea name="correction" maxlength="10000" required></textarea></label><label>Reason for correction<textarea name="reason" maxlength="1000" required></textarea></label><label>Confirm password<input name="password" type="password" autocomplete="current-password" required maxlength="255"></label><label class="flex items-start gap-2"><input name="confirmed" type="checkbox" required> Confirm append-only amendment.</label><button>Append amendment</button></form><p data-document-status role="status" class="mt-3 text-sm"></p></template>

<template id="medication-item-template"><fieldset class="rounded-lg border border-slate-200 p-3"><legend class="text-sm font-semibold">Medication</legend><label>Generic name<input name="generic_name" required maxlength="200"></label><label>Strength<input name="strength" required maxlength="100"></label><label>Dosage form<input name="form" required maxlength="100"></label><label>Dose<input name="dose" required maxlength="150"></label><label>Route<input name="route" required maxlength="100"></label><label>Frequency<input name="frequency" required maxlength="200"></label><label>Duration<input name="duration" required maxlength="150"></label><label>Quantity<input name="quantity" required maxlength="100"></label><label>Additional instructions<textarea name="instructions" maxlength="1000"></textarea></label><button type="button" data-remove-medication class="secondary">Remove medication</button></fieldset></template>
<?php require __DIR__.'/../components/footer.php'; ?>

<script nonce="<?= frontendEscape($scriptNonce) ?>">
const API_ORIGIN = <?= json_encode($apiOrigin, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
const pageRole = 'patient';
const rolePaths = {patient:'/patients/dashboard.php',doctor:'/doctors/dashboard.php',csr:'/csr/dashboard.php',admin:'/admin/dashboard.php'};
<?php require __DIR__.'/../components/scripts/shared-api.php'; ?>
<?php require __DIR__.'/../components/scripts/shared-dom.php'; ?>
<?php require __DIR__.'/../components/scripts/pages-auth.php'; ?>
<?php require __DIR__.'/../components/scripts/pages-billing-rules.php'; ?>
<?php require __DIR__.'/../components/scripts/pages-finance.php'; ?>
<?php require __DIR__.'/../components/scripts/pages-clinical-documents.php'; ?>
<?php require __DIR__.'/../components/scripts/pages-video.php'; ?>
<?php require __DIR__.'/../components/scripts/pages-clinical.php'; ?>
<?php require __DIR__.'/../components/scripts/pages-identity.php'; ?>
// patient
const module_pages_patient = (() => {
const {api} = module_shared_api;
const {renderPatientInvoice} = module_pages_finance;
const {money} = module_pages_billing_rules;
const {renderPatientDocuments} = module_pages_clinical_documents;
const {renderVideoRoom} = module_pages_video;
const {renderHealthProfile} = module_pages_clinical;
const {renderAccount} = module_pages_auth;
const {renderIdentity} = module_pages_identity;
const {mount,formData,element} = module_shared_dom;
async function renderPatient(root,run,notice){
    const data=await api('/profile');
    const profileView=new URLSearchParams(location.search).get('view')==='profile';
    const heading=document.getElementById('workspace-title');
    const description=document.getElementById('workspace-subtitle');
    heading.textContent=profileView?'Profile':'Dashboard';
    description.textContent=profileView?'Manage your personal information, health profile and coverage.':'';
    description.hidden=!profileView;
    function editProfile(){
        mount(root,'onboarding-template');
        const form=root.querySelector('form');
        for(const field of ['birth_date','phone','address'])form.elements[field].value=data.profile?.[field]||'';
        if(data.profile?.address){
            const back=element('a','Back to profile','mt-4 inline-block text-sm font-semibold text-teal-800 underline');
            back.href='/patients/dashboard.php?view=profile';
            form.after(back);
        }
        form.addEventListener('submit',e=>{e.preventDefault();const values=formData(form);void run(async()=>{await api('/profile','PUT',{...values,consent:values.consent==='on'});await renderPatient(root,run,notice);});});
    }
    if(!data.profile?.address){editProfile();return;}
    const health=await api('/health-profile');
    if(!health.profile){
        mount(root,'health-onboarding-template');
        await renderHealthProfile(root.querySelector('[data-health-onboarding]'),run,notice,()=>renderPatient(root,run,notice),health);
        return;
    }
    const identity=await api('/identity');
    const membership=data.coverages[0];
    if(profileView){
        mount(root,'patient-profile-template');
        const details=root.querySelector('[data-profile-details]');
        for(const [label,value] of [['Date of birth',data.profile.birth_date],['Contact number',data.profile.phone],['Home address',data.profile.address]]){
            const field=element('div');
            field.append(element('dt',label),element('dd',value||'Not provided'));
            details.append(field);
        }
        root.querySelector('[data-edit-profile]').addEventListener('click',editProfile);
        root.querySelector('[data-open-security]').addEventListener('click',()=>{
            renderAccount(root,run,()=>renderPatient(root,run,notice),notice);
            root.querySelector('h2').tabIndex=-1;
            root.querySelector('h2').focus();
        });
        root.querySelector('[data-profile-verify]').hidden=identity.verification?.status==='approved';
        const coverage=root.querySelector('[data-form=coverage]');
        coverage.hidden=Boolean(membership);
        root.querySelector('[data-membership]').textContent=membership?(membership.verification_status==='verified'?'PhilHealth membership confirmed. Eligibility is reviewed for each consultation.':'PhilHealth membership pending review. Self-pay remains available.'):'No PhilHealth membership on file.';
        coverage.addEventListener('submit',e=>{
            e.preventDefault();const values=formData(coverage);
            void run(async()=>{await api('/coverage','POST',{...values,payer:'philhealth'});await renderPatient(root,run,notice);});
        });
        await renderHealthProfile(root.querySelector('[data-health-profile]'),run,notice,null,health);
        return;
    }
    if(identity.verification?.status!=='approved'){
        renderIdentity(root,run,notice,data,identity.verification,editProfile,()=>renderPatient(root,run,notice));return;
    }
    mount(root,'patient-template');
    const request=root.querySelector('[data-form=encounter]'),list=root.querySelector('[data-encounters]'),capacity=root.querySelector('[data-capacity]');
    request.elements.current_location.value=data.profile.address;
    const billingDialog=root.querySelector('[data-billing-dialog]');
    const billingPanel=billingDialog.querySelector('[data-billing-content]');
    const closeBilling=billingDialog.querySelector('[data-close-billing]');
    const guide=root.querySelector('#request-doctor'),roster=root.querySelector('#scheduled-doctors');
    const guideStatus=guide.querySelector('[data-guide-status]'),guideError=guide.querySelector('[data-guide-error]');
    const guideActions=guide.querySelector('[data-guide-actions]');
    const rosterContent=roster.querySelector('[data-roster-content]');
    let resumeGuide=false;
    function wireDialog(dialog,close){
        close.addEventListener('click',()=>dialog.close());
        let beganOutside=false;
        function outside(event){
            const rect=dialog.getBoundingClientRect();
            return event.clientX<rect.left||event.clientX>rect.right||event.clientY<rect.top||event.clientY>rect.bottom;
        }
        dialog.addEventListener('pointerdown',event=>{beganOutside=event.target===dialog&&outside(event);});
        dialog.addEventListener('click',event=>{
            if(beganOutside&&event.target===dialog&&outside(event))dialog.close();
            beganOutside=false;
        });
        return close;
    }
    wireDialog(billingDialog,closeBilling);
    const closeGuide=wireDialog(guide,guide.querySelector('[data-dialog-close]'));
    const closeRoster=wireDialog(roster,roster.querySelector('[data-dialog-close]'));
    billingDialog.addEventListener('close',()=>{
        billingPanel.replaceChildren();
        if(resumeGuide&&guide.isConnected&&!guide.open){guide.showModal();closeGuide.disabled=false;}
        resumeGuide=false;
    });
    async function showBilling(id,fromGuide=false){
        if(guide.open){resumeGuide=fromGuide;guide.close();}
        billingDialog.setAttribute('aria-label','Billing for consultation #'+id);
        billingPanel.replaceChildren(element('p','Loading consultation billing…','text-sm text-slate-600'));
        if(!billingDialog.open)billingDialog.showModal();
        closeBilling.disabled=false;
        try{await renderPatientInvoice(billingPanel,id,run,notice);}
        catch(e){if(billingDialog.open)billingPanel.replaceChildren(element('p','Could not open billing. Close this window and try again.','text-sm text-slate-600'));}
        finally{if(!billingDialog.open)billingPanel.replaceChildren();}
    }
    const summary=root.querySelector('[data-clinical-summary]'),video=root.querySelector('[data-patient-video]');
    function clearVideo(){video.dataset.encounter='';video.hidden=true;video.replaceChildren();}
    const {rate}=await api('/self-pay-quote');
    const selfPay=root.querySelector('[data-self-pay]');
    const accept=request.elements.accept_price;
    let available=false,active=false,activeVisit=null,trackedId=null,lastGuide='',capacityState='loading';
    const statusMessage=capacity.querySelector('[data-capacity-message]');
    const activeLink=capacity.querySelector('[data-active-link]');
    root.querySelector('[data-price]').textContent=rate?'Self-pay estimate: '+money(rate.amount_centavos)+' · PhilHealth deduction: ₱0':'Self-pay fee not yet configured.';
    function sync(){
        const self=request.elements.coverage_id.value==='';
        const canRequest=available&&!active&&guide.open&&trackedId===null;
        selfPay.hidden=!self;
        accept.disabled=!self;
        accept.required=self;
        request.hidden=!canRequest;
        request.inert=!canRequest;
        request.querySelector('[data-request]').disabled=!canRequest||(self&&(!rate||!accept.checked));
    }
    function showAvailability(state,text){
        capacityState=state;
        capacity.dataset.state=state;
        if(statusMessage.textContent!==text)statusMessage.textContent=text;
        activeLink.hidden=!active;
        sync();
        updateGuide();
    }
    function guideMessage(text){
        guideError.hidden=!text;
        guideError.textContent=text||'';
    }
    function addGuideAction(label,task,kind='secondary'){
        const action=element('button',label,kind);action.type='button';
        action.addEventListener('click',()=>void run(async()=>{
            guideMessage('');
            try{await task();}
            catch(e){guideMessage('Could not complete this step. Try again or check Consultation History.');}
        }));
        guideActions.append(action);
    }
    function updateGuide(){
        if(!guide.open)return;
        const visit=activeVisit;
        const matching=visit&&['queued','offered'].includes(visit.status);
        const step=matching?'matching':visit?'join':'details';
        for(const node of guide.querySelectorAll('[data-care-step]')){
            if(node.dataset.careStep===step)node.setAttribute('aria-current','step');else node.removeAttribute('aria-current');
        }
        const state=visit?.status||(trackedId!==null?'ended':capacityState);
        const key=state+':'+(visit?.id??trackedId??'');
        if(lastGuide===key)return;
        lastGuide=key;
        guideActions.replaceChildren();
        const message={
            loading:'Checking whether a doctor can see you…',
            unavailable:'No doctor is available right now. You can check again or browse scheduled hours.',
            available:'Tell us what you need help with and review the consultation fee before sending your request.',
            queued:'Request sent. We’ll look for the next available doctor.',
            offered:'Matching you with a doctor. You can close this window and follow your request in Consultation History.',
            reserved:'A doctor accepted. Review the charge before joining the private consultation.',
            consulting:'Your consultation is ready. Join the private video room.',
            ended:'This request is no longer active. You can find its status in Consultation History.'
        };
        guideStatus.textContent=state==='unavailable'&&statusMessage.textContent.startsWith('Could not')?statusMessage.textContent:message[state]||'Check your consultation status.';
        if(state==='unavailable')addGuideAction('Check again',refresh);
        if(state==='ended')addGuideAction('Start another request',async()=>{trackedId=null;lastGuide='';await refresh();});
        if(visit){
            if(['queued','offered','reserved'].includes(visit.status))addGuideAction('Cancel consultation request',async()=>{
                await api('/encounters/'+visit.id+'/cancel','POST');if(pendingRefresh)await pendingRefresh;await refresh();
            });
            if(visit.status==='reserved')addGuideAction('Review payment',()=>showBilling(visit.id,true));
            if(['reserved','consulting'].includes(visit.status))addGuideAction('Join consultation',()=>enterVideo(visit.id,true),'');
        }
    }
    async function enterVideo(id,fromGuide=false){
        if(video.dataset.encounter===String(id)){
            if(guide.open)guide.close();video.scrollIntoView({block:'nearest'});return;
        }
        const payment=await api('/encounters/'+id+'/billing');
        if(!payment.video_ready){await showBilling(id,fromGuide);return;}
        const consultation=await api('/encounters/'+id+'/clinical');
        if(!consultation.consented_at){
            if(!window.confirm('This environment runs a simulated consultation only. No actual medical service, recording or payment occurs. Continue?'))return;
            await api('/encounters/'+id+'/consent','POST',{accepted:true,notice_version:'telehealth-demo-v1'});
        }
        if(guide.open)guide.close();
        clearVideo();video.dataset.encounter=String(id);renderVideoRoom(video,id,'patient');
        video.querySelector('[data-join-call]')?.focus();
    }
    request.elements.coverage_id.addEventListener('change',sync);accept.addEventListener('change',sync);
    if(membership?.verification_status==='verified'){const opt=element('option','PhilHealth · '+membership.verification_status);opt.value=membership.id;request.elements.coverage_id.append(opt);request.elements.coverage_id.value=String(membership.id);}
    let pendingRefresh=null,lastHistory=null;
    const activeStatuses=new Set(['queued','offered','reserved','consulting']);
    function refresh(){
        if(!list.isConnected)return;
        if(!pendingRefresh)pendingRefresh=loadCareStatus().finally(()=>{pendingRefresh=null;});
        return pendingRefresh;
    }
    async function loadCareStatus(){
        try{
            const {available:hasCapacity,encounters}=await api('/care-status');
            if(!list.isConnected)return;
            activeVisit=encounters.find(e=>activeStatuses.has(e.status))||null;
            active=Boolean(activeVisit);
            if(activeVisit&&guide.open)trackedId=activeVisit.id;
            const videoActive=encounters.some(e=>['reserved','consulting'].includes(e.status)&&video.dataset.encounter===String(e.id));
            const signature=JSON.stringify(encounters.map(e=>[e.id,e.status,e.billing_status,e.created_at]));
            if(signature!==lastHistory){
            const fragment=document.createDocumentFragment();
            for(const e of encounters){
                const li=element('li','','patient-history-item');
                const waiting=['queued','offered','reserved'].includes(e.status);
                const label=({queued:'Waiting for doctor',offered:'Matching with a doctor',reserved:'Doctor reserved — confirm payment and join video',expired:'Request expired — no charge',cancelled:'Cancelled — authorization released',interrupted:'Interrupted — no capture'})[e.status]||e.status;
                const top=element('div','','flex flex-wrap items-center justify-between gap-2');
                top.append(element('strong','Consultation #'+e.id),element('span',new Date(e.created_at).toLocaleDateString(),'text-xs text-slate-500'));
                li.append(top,element('p',label,'mt-1 text-slate-700'));
                const actions=element('div','','patient-history-actions');li.append(actions);
                if(waiting){const button=element('button','Cancel request','secondary mt-2');button.addEventListener('click',()=>void run(async()=>{await api('/encounters/'+e.id+'/cancel','POST');if(pendingRefresh)await pendingRefresh;await refresh();notice('Request cancelled.');}));actions.append(button);}
                if(e.status==='reserved'||['draft','finalized'].includes(e.billing_status)){
                    const billing=element('button',e.status==='reserved'?'Review and authorize payment':'View billing','secondary mt-2');
                    billing.addEventListener('click',()=>void run(()=>showBilling(e.id)));
                    actions.append(billing);
                }
                if(['reserved','consulting'].includes(e.status)){
                    const enter=element('button','Open private video room','secondary mt-2');
                    enter.addEventListener('click',()=>void run(()=>enterVideo(e.id)));
                    actions.append(enter);
                }
                if(['reserved','consulting','completed'].includes(e.status)){
                    const details=element('button','Consultation consent / summary','secondary mt-2');
                    details.addEventListener('click',()=>void run(async()=>{
                        const result=await api('/encounters/'+e.id+'/clinical');
                        summary.replaceChildren(element('h3','Consultation #'+e.id,'font-semibold'));
                        summary.append(element('p',result.consented_at?'Demo consent recorded.':'No consultation consent recorded.','text-sm'));
                        if(!result.consented_at&&['reserved','consulting'].includes(e.status)){
                            const consent=element('button','Accept demo consultation consent','secondary');
                            consent.addEventListener('click',()=>{if(!window.confirm('This is a synthetic telemedicine simulation. No actual medical service, recording or payment occurs. Continue?'))return;void run(async()=>{await api('/encounters/'+e.id+'/consent','POST',{accepted:true,notice_version:'telehealth-demo-v1'});summary.replaceChildren(element('p','Demo consent recorded.'));});});
                            summary.append(consent);
                        }
                        if(result.summary){
                            summary.append(element('p',result.summary.patient_summary,'whitespace-pre-wrap break-words text-sm'));
                            const docs=element('section','','space-y-3 mt-3');
                            summary.append(docs);
                            try{await renderPatientDocuments(docs,e.id);}catch(err){docs.textContent='Document previews unavailable. Retry later.';}
                        }
                        const close=element('button','Close','secondary');close.addEventListener('click',()=>{summary.hidden=true;summary.replaceChildren();});summary.append(close);summary.hidden=false;
                    }));
                    actions.append(details);
                    if(e.status==='completed'){
                        const documents=element('button','Medical documents','secondary mt-2');
                        documents.addEventListener('click',()=>void run(async()=>{
                            summary.hidden=false;
                            summary.replaceChildren(element('p','Loading medical documents…','text-sm'));
                            try{await renderPatientDocuments(summary,e.id);}
                            catch(e){summary.replaceChildren(element('p',e.status===404?'No medical documents issued for this consultation.':'Could not load medical documents. Try again.','text-sm'));}
                            const close=element('button','Close documents','secondary');
                            close.addEventListener('click',()=>{summary.hidden=true;summary.replaceChildren();documents.focus();});summary.append(close);
                            summary.tabIndex=-1;summary.focus();
                        }));
                        actions.append(documents);
                    }
                }
                fragment.append(li);
            }
            if(!encounters.length)fragment.append(element('li','No consultations yet. Your requests will appear here.','rounded-xl bg-slate-50 p-4 text-slate-500 text-sm'));
            list.replaceChildren(fragment);lastHistory=signature;
            }
            if(!videoActive&&video.dataset.encounter)clearVideo();
            available=hasCapacity;
            showAvailability(
                active?'active':hasCapacity?'available':'unavailable',
                active?'A consultation request is in progress.':hasCapacity?'A doctor is available now.':'No doctors are available right now. Check again in a moment.'
            );
        }catch(e){
            if(!list.isConnected)return;
            if([401,403,419].includes(e.status)){
                clearVideo();
                root.replaceChildren(element('p','Session access expired. Sign in again to continue.','preview-notice'));
                return;
            }
            available=false;
            showAvailability('unavailable','Could not check availability. Try again.');
        }
    }
    async function loop(){
        if(!list.isConnected)return;
        await refresh();
        if(list.isConnected)setTimeout(loop,active?4000:12000);
    }
    root.querySelector('[data-refresh-requests]').addEventListener('click',()=>void run(refresh));
    root.querySelector('[data-refresh-availability]').addEventListener('click',()=>void run(async()=>{
        if(!guide.open){guide.showModal();closeGuide.disabled=false;}
        trackedId=activeVisit?.id??null;lastGuide='';guideMessage('');
        sync();updateGuide();await refresh();
    }));
    const browse=root.querySelector('[data-scheduled-doctors]');
    browse.addEventListener('click',()=>void run(async()=>{
        if(!roster.open)roster.showModal();
        closeRoster.disabled=false;
        rosterContent.replaceChildren(element('p','Checking upcoming hours…','text-sm'));
        try{
            const {doctors}=await api('/scheduled-doctors');
            if(!roster.isConnected||!roster.open)return;
            rosterContent.firstElementChild.textContent=doctors.length?'Upcoming Sinichi hours · Philippine time':'No upcoming hours are posted yet.';
            const times=new Intl.DateTimeFormat('en-PH',{timeZone:'Asia/Manila',dateStyle:'medium',timeStyle:'short'});
            const list=element('ul','','space-y-2');
            for(const doctor of doctors){
                const item=element('li','','patient-roster-item');
                item.append(element('strong',doctor.name),element('p',times.formatRange(new Date(doctor.starts_at),new Date(doctor.ends_at)),'text-sm text-slate-600'));
                list.append(item);
            }
            rosterContent.append(list,element('p','This list shows posted hours. It does not reserve an appointment.','text-xs text-slate-600'));
        }catch(e){if(roster.isConnected&&roster.open)rosterContent.firstElementChild.textContent='Could not load scheduled doctors. Close this window and try again.';}
    }));
    request.addEventListener('submit',e=>{
        e.preventDefault();
        if(request.querySelector('[data-request]').disabled)return;
        const values=formData(request);
        void run(async()=>{
            guideMessage('');
            try{
                const result=await api('/encounters','POST',{...values,service:'telehealth',coverage_id:values.coverage_id||null,self_pay_rate_id:values.coverage_id?null:rate?.id,accept_price:values.coverage_id?undefined:accept.checked});
                if(pendingRefresh)await pendingRefresh;
                if(!list.isConnected)return;
                activeVisit=result;active=true;trackedId=result.id;
                showAvailability('active','A consultation request is in progress.');
                await refresh();
            }catch(e){
                if(e.status===409)await refresh();
                guideMessage(e.status===409?'Availability or your fee changed. Check the latest information and try again.':'Could not send your request. Check your connection or Consultation History before trying again.');
            }
        });
    });
    await refresh();
    if(!list.isConnected)return;
    setTimeout(loop,active?4000:12000);
}
return {renderPatient};
})();

const {renderPatient} = module_pages_patient;

async function renderRoleWorkspace(user) {
    
    await renderPatient(root,run,notice);
}
<?php require __DIR__.'/../components/scripts/workspace.php'; ?>
</script>
</body>
</html>
