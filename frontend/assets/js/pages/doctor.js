import {api} from '../shared/api.js';
import {renderEarnings} from './finance.js';
import {renderDoctorDocuments,renderCompletedHistory} from './clinical-documents.js';
import {renderVideoRoom} from './video.js';
import {renderClinicalEditor} from './clinical.js';
import {mount} from '../shared/dom.js';
export async function renderDoctor(root,run){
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
