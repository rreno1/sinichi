<?php
require_once __DIR__.'/../bootstrap.php';
$pageTitle = 'Doctor workspace';
require __DIR__.'/../components/page-start.php';
?>

<template id="account-template"><h2>Account security</h2><form><label>Current password<input name="current_password" type="password" required autocomplete="current-password"></label><label>New password<input name="password" type="password" required minlength="12" maxlength="255" autocomplete="new-password"></label><label>Confirm password<input name="password_confirmation" type="password" required minlength="12" maxlength="255" autocomplete="new-password"></label><button>Change password</button></form><button class="secondary mt-4" data-back>Back to workspace</button></template>

<template id="staff-onboarding-template"><h2>Complete staff onboarding</h2><p data-role class="mb-4 text-sm text-slate-600"></p><form><label>Contact number<input name="phone" type="tel" required maxlength="30" autocomplete="tel"></label><label>Department<input name="department" required maxlength="150"></label><label data-doctor hidden>Professional registration number<input name="professional_registration" maxlength="100" disabled></label><label class="flex items-start gap-2"><input type="checkbox" name="acknowledgment" required> I acknowledge that this is a synthetic-data development environment and will not enter real patient information.</label><button>Complete onboarding</button></form></template>

<template id="doctor-template"><section class="dashboard-card"><p class="eyebrow">Clinical workspace</p><h2>Doctor availability</h2><p data-doctor-status class="mb-3 text-sm text-slate-600" role="status"></p><button data-online>Go online</button><section data-offer class="mt-6 rounded-xl border border-slate-200 p-4" hidden><h3 class="font-semibold" data-offer-title></h3><p data-offer-time class="my-2 text-sm"></p><div class="flex gap-2" data-offer-actions><button data-accept>Accept</button><button class="secondary" data-decline>Decline</button></div></section><p class="mt-4 text-xs text-slate-500">No clinical service or payment is available in this preview.</p></section><section data-doctor-video hidden class="dashboard-card mt-4"></section><section data-clinical-editor hidden class="dashboard-card mt-4"></section><section data-clinical-documents hidden class="dashboard-card mt-4"></section><section data-completed-history class="dashboard-card mt-4"></section></template>

<template id="clinical-editor-template"><h2>Clinical documentation</h2><p data-clinical-patient class="break-words text-sm"></p><p data-clinical-consent class="text-sm text-slate-600"></p><section class="my-3 rounded-lg bg-slate-100 p-3"><h3 class="font-semibold">Patient-reported health profile</h3><dl data-clinical-health class="mt-2 space-y-2 text-sm"></dl></section><form data-clinical-form><label>Subjective — symptoms and history<textarea name="subjective" rows="3" maxlength="10000"></textarea></label><label>Objective — observations and reported measurements<textarea name="objective" rows="3" maxlength="10000"></textarea></label><label>Assessment — clinical impression<textarea name="assessment" rows="3" maxlength="10000"></textarea></label><label>Plan — treatment, referrals and follow-up<textarea name="plan" rows="3" maxlength="10000"></textarea></label><label>Provider location<input name="provider_location" maxlength="500"></label><label>Companions present (or none)<input name="companions" maxlength="500"></label><label>Remote examination limitations<textarea name="remote_limitations" rows="2" maxlength="10000"></textarea></label><label>Patient-facing consultation summary<textarea name="patient_summary" rows="3" maxlength="10000"></textarea></label><button data-save-note>Save draft</button></form><p data-save-status class="mt-2 text-sm" role="status"></p><form data-attest-form hidden><p class="text-sm text-amber-900">Prototype attestation only. Not a legal digital signature or payment authorization.</p><label>Confirm password<input name="password" type="password" autocomplete="current-password" maxlength="255" required></label><label class="flex items-start gap-2"><input name="confirmed" type="checkbox" required> I have reviewed this completed synthetic record.</label><button>Attest and lock record</button></form></template>

<template id="video-room-template"><h2 class="font-semibold">Private video consultation</h2><p class="text-xs text-slate-600">Synthetic testing only. This app does not record the call.</p><p data-call-status role="status" class="my-3 rounded-lg bg-slate-100 p-3 text-sm">Ready to join.</p><div class="video-stage relative overflow-hidden rounded-xl bg-slate-900 aspect-video"><video data-remote autoplay playsinline class="h-full w-full object-contain"></video><video data-local autoplay playsinline muted class="absolute bottom-2 right-2 w-1/4 rounded-lg bg-slate-800 object-cover"></video></div><div class="video-controls mt-3 flex flex-wrap gap-2"><button data-join-call>Join video call</button><button data-mic class="secondary" disabled>Mute mic</button><button data-camera-toggle class="secondary" disabled>Turn camera off</button><button data-restart-call class="secondary" disabled>Reconnect</button><button data-end-call class="danger" disabled>End call</button></div><button data-complete-call class="secondary mt-3" hidden>Complete demo encounter</button><p class="mt-2 text-xs text-slate-500">If disconnected, retry promptly. For emergencies, seek appropriate emergency services.</p></template>

<template id="clinical-documents-template"><h2>Clinical documents</h2><p class="my-2 text-sm text-amber-900">Synthetic preview only. Not a valid prescription or referral. No dispensing or actual medical use.</p><ul data-document-list class="space-y-3"></ul><h3 class="mt-5 font-semibold">Add document</h3><form data-document-form><label>Document type<select name="kind"><option value="prescription">Prescription preview</option><option value="referral">Referral preview</option></select></label><section data-medication-fields><div data-medication-items class="space-y-4"></div><button type="button" data-add-medication class="secondary mt-2">Add medication</button><label class="flex items-start gap-2"><input type="checkbox" name="non_controlled_confirmed"> I confirm this synthetic example is not for controlled drugs or actual dispensing.</label></section><section data-referral-fields hidden><label>Receiving facility or specialty<input name="destination" maxlength="300"></label><label>Reason for referral<textarea name="reason" maxlength="3000"></textarea></label><label>Urgency<select name="urgency"><option value="routine">Routine</option><option value="prompt">Prompt</option><option value="emergency">Emergency</option></select></label><label>Instructions<textarea name="instructions" maxlength="3000"></textarea></label></section><label>Confirm password<input name="password" type="password" autocomplete="current-password" maxlength="255" required></label><label class="flex items-start gap-2"><input name="confirmed" type="checkbox" required> I reviewed this synthetic document.</label><button>Attest document preview</button></form><h3 class="mt-5 font-semibold">Clinical note amendments</h3><p class="text-sm text-slate-600">Corrections are appended. The original attested note remains unchanged.</p><ul data-amendment-list class="my-3 space-y-2"></ul><form data-amendment-form><label>Field<select name="field"><option value="subjective">Subjective</option><option value="objective">Objective</option><option value="assessment">Assessment</option><option value="plan">Plan</option><option value="provider_location">Provider location</option><option value="companions">Companions</option><option value="remote_limitations">Remote limitations</option><option value="patient_summary">Patient summary</option></select></label><label>Correction<textarea name="correction" maxlength="10000" required></textarea></label><label>Reason for correction<textarea name="reason" maxlength="1000" required></textarea></label><label>Confirm password<input name="password" type="password" autocomplete="current-password" required maxlength="255"></label><label class="flex items-start gap-2"><input name="confirmed" type="checkbox" required> Confirm append-only amendment.</label><button>Append amendment</button></form><p data-document-status role="status" class="mt-3 text-sm"></p></template>

<template id="medication-item-template"><fieldset class="rounded-lg border border-slate-200 p-3"><legend class="text-sm font-semibold">Medication</legend><label>Generic name<input name="generic_name" required maxlength="200"></label><label>Strength<input name="strength" required maxlength="100"></label><label>Dosage form<input name="form" required maxlength="100"></label><label>Dose<input name="dose" required maxlength="150"></label><label>Route<input name="route" required maxlength="100"></label><label>Frequency<input name="frequency" required maxlength="200"></label><label>Duration<input name="duration" required maxlength="150"></label><label>Quantity<input name="quantity" required maxlength="100"></label><label>Additional instructions<textarea name="instructions" maxlength="1000"></textarea></label><button type="button" data-remove-medication class="secondary">Remove medication</button></fieldset></template>

<template id="completed-history-template"><h2>Completed consultations</h2><p class="text-sm text-slate-600">Review your own completed records and append corrections or document previews.</p><ul data-history-list class="my-3 space-y-2"></ul><div class="flex gap-2"><button data-history-prev class="secondary">Previous</button><button data-history-next class="secondary">Next</button><button data-history-refresh class="secondary">Refresh</button></div><section data-history-detail hidden class="mt-4"></section></template>

<template id="earnings-template"><h2>Consultation earnings</h2><p class="text-xs text-slate-600">Simulation only. Not payable income.</p><p data-earnings-totals class="my-3 font-semibold"></p><ul data-earnings-list class="space-y-2"></ul><div class="mt-3 flex gap-2"><button data-own-earnings-prev class="secondary">Previous</button><button data-own-earnings-next class="secondary">Next</button><button data-earnings-refresh class="secondary">Refresh</button></div></template>
<?php require __DIR__.'/../components/footer.php'; ?>

<script nonce="<?= frontendEscape($scriptNonce) ?>">
const API_ORIGIN = <?= json_encode($apiOrigin, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
const pageRole = 'doctor';
const rolePaths = {patient:'/patients/dashboard.php',doctor:'/doctors/dashboard.php',csr:'/csr/dashboard.php',admin:'/admin/dashboard.php'};
<?php require __DIR__.'/../components/scripts/shared-api.php'; ?>
<?php require __DIR__.'/../components/scripts/shared-dom.php'; ?>
<?php require __DIR__.'/../components/scripts/pages-auth.php'; ?>
<?php require __DIR__.'/../components/scripts/pages-staff-onboarding.php'; ?>
<?php require __DIR__.'/../components/scripts/pages-billing-rules.php'; ?>
<?php require __DIR__.'/../components/scripts/pages-finance.php'; ?>
<?php require __DIR__.'/../components/scripts/pages-clinical-documents.php'; ?>
<?php require __DIR__.'/../components/scripts/pages-video.php'; ?>
<?php require __DIR__.'/../components/scripts/pages-clinical.php'; ?>
// doctor
const module_pages_doctor = (() => {
const {api} = module_shared_api;
const {renderEarnings} = module_pages_finance;
const {renderDoctorDocuments,renderCompletedHistory} = module_pages_clinical_documents;
const {renderVideoRoom} = module_pages_video;
const {renderClinicalEditor} = module_pages_clinical;
const {mount} = module_shared_dom;
async function renderDoctor(root,run){
    mount(root,'doctor-template');
    const status=root.querySelector('[data-doctor-status]'),toggle=root.querySelector('[data-online]'),offer=root.querySelector('[data-offer]');
    const clinical=root.querySelector('[data-clinical-editor]');
    const video=root.querySelector('[data-doctor-video]');
    const documents=root.querySelector('[data-clinical-documents]');
    function clearDocuments(){documents.dataset.encounter='';documents.hidden=true;documents.replaceChildren();}
    let state=null,polling=false,videoView=null,timer=null;
    function clearVideo(){video.dataset.encounter='';video.hidden=true;video.replaceChildren();videoView=null;}
    function clearClinical(){clinical.dataset.encounter='';clinical.hidden=true;clinical.replaceChildren();}
    async function refresh(){
        if(polling||!status.isConnected)return;polling=true;
        try{
            const data=state?.online?await api('/doctor/availability/heartbeat','POST'):await api('/doctor/availability');
            if(!status.isConnected)return;
            state=data;
            toggle.textContent=data.online?'Go offline':'Go online';
            status.textContent=!data.credential_reviewed?'Awaiting administrator credential review.':data.online?'Online during scheduled shift':'Offline';
            toggle.disabled=!data.credential_reviewed;
            offer.hidden=!data.encounter;
            const active=data.encounter&&['reserved','consulting'].includes(data.encounter.status);
            if(active&&data.encounter.payment_ready&&video.dataset.encounter!==String(data.encounter.id)){
                clearVideo();video.dataset.encounter=String(data.encounter.id);videoView=renderVideoRoom(video,data.encounter.id,'doctor');
            }else if((!active||!data.encounter.payment_ready)&&video.dataset.encounter)clearVideo();
            if(active&&data.encounter.video_state==='ended')videoView?.ended();
            if(active&&clinical.dataset.encounter!==String(data.encounter.id)){
                clearClinical();clinical.dataset.encounter=String(data.encounter.id);
                try{await renderClinicalEditor(clinical,data.encounter.id);}catch(e){clearClinical();status.textContent='Clinical editor unavailable. It will retry.';}
            }else if(!active&&clinical.dataset.encounter)clearClinical();
            if(active&&data.encounter.status==='consulting'){
                clinical.querySelector('[data-clinical-consent]')?.replaceChildren('Demo consent recorded.');
                const form=clinical.querySelector('[data-attest-form]');
                if(form&&clinical.dataset.attested!=='true')form.hidden=false;
            }
            if(active&&clinical.dataset.attested==='true'&&data.encounter.status==='consulting'){
                if(documents.dataset.encounter!==String(data.encounter.id)){
                    clearDocuments();documents.dataset.encounter=String(data.encounter.id);
                    try{await renderDoctorDocuments(documents,data.encounter.id);}catch(e){clearDocuments();}
                }
            }else if(documents.dataset.encounter)clearDocuments();
            if(data.encounter){
                offer.querySelector('[data-offer-title]').textContent='Request #'+data.encounter.id+' · '+data.encounter.status;
                offer.querySelector('[data-offer-time]').textContent=data.encounter.status==='offered'?'Respond before '+new Date(data.encounter.offer_expires_at).toLocaleTimeString():data.encounter.payment_ready?'Payment ready — join after patient consent.':'Reserved — waiting for patient payment authorization.';
                offer.querySelector('[data-offer-actions]').hidden=data.encounter.status!=='offered';
            }
        }finally{polling=false;}
    }
    toggle.addEventListener('click',()=>void run(async()=>{const result=await api('/doctor/availability','PUT',{online:!state?.online});state={...state,online:result.online};await refresh();clearTimeout(timer);timer=setTimeout(loop,state?.online||state?.encounter?5000:15000);}));
    for(const [key,accept] of [['accept',true],['decline',false]])offer.querySelector('[data-'+key+']').addEventListener('click',()=>void run(async()=>{if(state?.encounter?.status==='offered'){await api('/doctor/offers/'+state.encounter.id,'POST',{accept});await refresh();}}));
    async function loop(){if(!status.isConnected)return;try{await refresh();}catch(e){if(status.isConnected){status.textContent='Connection lost. Availability will expire automatically.';toggle.disabled=true;offer.hidden=true;if([401,403,419].includes(e.status)){clearClinical();clearVideo();clearDocuments();root.replaceChildren(document.createTextNode('Session access expired. Sign in again to continue.'));return;}}}if(status.isConnected)timer=setTimeout(loop,state?.online||state?.encounter?5000:15000);}
    await refresh();timer=setTimeout(loop,state?.online||state?.encounter?5000:15000);
    await renderCompletedHistory(root.querySelector('[data-completed-history]'));
    await renderEarnings(root,run);
}
return {renderDoctor};
})();

const {renderDoctor} = module_pages_doctor;
const {renderStaffOnboarding} = module_pages_staff_onboarding;
async function renderRoleWorkspace(user) {
    if (!user.onboarding_complete) { renderStaffOnboarding(root,user,run,show); return; }
    await renderDoctor(root,run);
}
<?php require __DIR__.'/../components/scripts/workspace.php'; ?>
</script>
</body>
</html>
