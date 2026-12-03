import {api} from '../shared/api.js';
import {renderPatientInvoice} from './finance.js';
import {money} from './billing-rules.js';
import {renderPatientDocuments} from './clinical-documents.js';
import {renderVideoRoom} from './video.js';
import {renderHealthProfile} from './clinical.js';
import {renderIdentity} from './identity.js';
import {mount,formData,element} from '../shared/dom.js';
export async function renderPatient(root,run,notice){
    const data=await api('/profile');
    function editProfile(){
        mount(root,'onboarding-template');
        const form=root.querySelector('form');
        for(const field of ['birth_date','phone','address'])form.elements[field].value=data.profile?.[field]||'';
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
    if(identity.verification?.status!=='approved'){
        renderIdentity(root,run,notice,data,identity.verification,editProfile,()=>renderPatient(root,run,notice));return;
    }
    mount(root,'patient-template');
    root.querySelector('[data-edit-profile]').addEventListener('click',editProfile);
    const request=root.querySelector('[data-form=encounter]'),coverage=root.querySelector('[data-form=coverage]'),list=root.querySelector('[data-encounters]'),capacity=root.querySelector('[data-capacity]');
    request.elements.current_location.value=data.profile.address;
    const billingPanel=element('section','','mt-4 space-y-2 rounded-lg border border-slate-200 p-4');billingPanel.hidden=true;list.after(billingPanel);
    const summary=root.querySelector('[data-clinical-summary]'),video=root.querySelector('[data-patient-video]');
    function clearVideo(){video.dataset.encounter='';video.hidden=true;video.replaceChildren();}
    const membership=data.coverages[0],{rate}=await api('/self-pay-quote');
    const selfPay=root.querySelector('[data-self-pay]');
    const accept=request.elements.accept_price;
    let available=false,active=false;
    root.querySelector('[data-price]').textContent=rate?'Self-pay estimate: '+money(rate.amount_centavos)+' · PhilHealth deduction: ₱0':'Self-pay fee not yet configured.';
    function sync(){const self=request.elements.coverage_id.value==='';selfPay.hidden=!self;accept.disabled=!self;accept.required=self;request.querySelector('[data-request]').disabled=active||!available||(self&&(!rate||!accept.checked));}
    request.elements.coverage_id.addEventListener('change',sync);accept.addEventListener('change',sync);
    if(membership?.verification_status==='verified'){const opt=element('option','PhilHealth · '+membership.verification_status);opt.value=membership.id;request.elements.coverage_id.append(opt);request.elements.coverage_id.value=String(membership.id);}
    coverage.hidden=Boolean(membership);
    root.querySelector('[data-membership]').textContent=membership?(membership.verification_status==='verified'?'Membership confirmed. Consultation-specific benefit eligibility is not yet confirmed.':'Membership pending manual review. Self-pay remains available.'):'No membership recorded. You can register later.';
    let polling=false;
    async function refresh(){
        if(polling||!list.isConnected)return;
        polling=true;
        try{
            const [availability,history]=await Promise.all([api('/capacity'),api('/encounters')]);
            if(!list.isConnected)return;
            list.replaceChildren();
            active=false;let videoActive=false;
            for(const e of history.data){
                const li=element('li','','rounded-lg border border-slate-200 p-3 text-sm');
                const waiting=['queued','offered','reserved'].includes(e.status);
                active ||= waiting||e.status==='consulting';
                const label=({queued:'Waiting for doctor',offered:'Matching with a doctor',reserved:'Doctor reserved — confirm payment and join video',expired:'Request expired — no charge',cancelled:'Cancelled — authorization released',interrupted:'Interrupted — no capture'})[e.status]||e.status;
                li.append(element('strong','Request #'+e.id),element('p',label,'mt-1'));
                if(waiting){const button=element('button','Cancel request','secondary mt-2');button.addEventListener('click',()=>void run(async()=>{await api('/encounters/'+e.id+'/cancel','POST');await refresh();notice('Request cancelled.');}));li.append(button);}
                if(e.status==='reserved'||['draft','finalized'].includes(e.billing_status)){
                    const billing=element('button',e.status==='reserved'?'Review and authorize payment':'View billing','secondary mt-2');
                    billing.addEventListener('click',()=>void run(async()=>{billingPanel.hidden=false;await renderPatientInvoice(billingPanel,e.id,run,notice);}));
                    li.append(billing);
                }
                if(['reserved','consulting'].includes(e.status)){
                    videoActive ||= video.dataset.encounter===String(e.id);
                    const enter=element('button','Open private video room','secondary mt-2');
                    enter.addEventListener('click',()=>void run(async()=>{
                        if(video.dataset.encounter===String(e.id))return;
                        const payment=await api('/encounters/'+e.id+'/billing');
                        if(!payment.video_ready){billingPanel.hidden=false;await renderPatientInvoice(billingPanel,e.id,run,notice);notice('Confirm the consultation charge before joining.');return;}
                        const data=await api('/encounters/'+e.id+'/clinical');
                        if(!data.consented_at){
                            if(!window.confirm('This is a synthetic video consultation. No actual medical service, recording or payment occurs. Accept demo consultation consent?'))return;
                            await api('/encounters/'+e.id+'/consent','POST',{accepted:true,notice_version:'telehealth-demo-v1'});
                        }
                        clearVideo();video.dataset.encounter=String(e.id);renderVideoRoom(video,e.id,'patient');
                    }));
                    li.append(enter);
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
                    li.append(details);
                }
                list.append(li);
            }
            if(!videoActive&&video.dataset.encounter)clearVideo();
            if(!history.data.length)list.append(element('li','No requests yet.','text-slate-500 text-sm'));
            capacity.textContent=active?'A request is in progress.':availability.available?'Doctor available · target connection within 5 minutes.':'No immediate doctor capacity. Please try again later.';
            available=availability.available;sync();
        }finally{polling=false;}
    }
    async function loop(){if(!list.isConnected)return;try{await refresh();}catch(e){if(list.isConnected){capacity.textContent='Availability unavailable. Refresh or sign in again.';request.querySelector('[data-request]').disabled=true;}}if(list.isConnected)setTimeout(loop,8000);}
    root.querySelector('[data-refresh-requests]').addEventListener('click',()=>void run(refresh));
    request.addEventListener('submit',e=>{e.preventDefault();const values=formData(request);void run(async()=>{await api('/encounters','POST',{...values,service:'telehealth',coverage_id:values.coverage_id||null,self_pay_rate_id:values.coverage_id?null:rate?.id,accept_price:values.coverage_id?undefined:accept.checked});await refresh();notice('Matching request created. No payment collected.');});});
    coverage.addEventListener('submit',e=>{e.preventDefault();const values=formData(coverage);void run(async()=>{await api('/coverage','POST',{...values,payer:'philhealth'});await renderPatient(root,run,notice);});});
    await refresh();await renderHealthProfile(root.querySelector('[data-health-profile]'),run,notice);setTimeout(loop,8000);
}
