<?php
if (! isset($scriptNonce)) {
    http_response_code(404);
    exit;
}
?>
// clinical
const module_pages_clinical = (() => {
const {api} = module_shared_api;
const {mount,element,formData} = module_shared_dom;
const fields=['subjective','objective','assessment','plan','provider_location','companions','remote_limitations','patient_summary'];
async function renderHealthProfile(panel,run,notice,onSaved=null,initial=null){
    const result=initial||await api('/health-profile');
    if(!panel.isConnected)return;
    mount(panel,'health-profile-template');
    const form=panel.querySelector('form');
    let version=result.profile?.version||0;
    for(const key of ['allergies','conditions','medications','history'])form.elements[key].value=result.profile?.[key]||'';
    form.addEventListener('submit',e=>{e.preventDefault();const data=formData(form);void run(async()=>{const r=await api('/health-profile','PUT',{...data,version});version=r.profile.version;if(onSaved)await onSaved();notice('Health profile saved.');});});
}
async function renderClinicalEditor(panel,id){
    const path='/doctor/encounters/'+id+'/clinical';
    const data=await api(path);
    if(!panel.isConnected||panel.dataset.encounter!==String(id))return;
    mount(panel,'clinical-editor-template');panel.hidden=false;panel.dataset.attested='false';
    const form=panel.querySelector('[data-clinical-form]'),attest=panel.querySelector('[data-attest-form]'),status=panel.querySelector('[data-save-status]'),health=panel.querySelector('[data-clinical-health]');
    let version=data.note?.version||0,dirty=false,saving=null,timer=null,stopped=false,locked=data.note?.status==='attested',revision=0;
    panel.querySelector('[data-clinical-patient]').textContent=data.patient.name+' · Birth date: '+(data.patient.birth_date||'Not recorded')+' · Concern: '+data.encounter.concern+' · Patient location: '+(data.encounter.current_location||'Not recorded');
    panel.querySelector('[data-clinical-consent]').textContent=data.encounter.consented_at?'Demo consent recorded.':'Awaiting demo consultation consent.';
    for(const key of ['allergies','conditions','medications','history']){health.append(element('dt',key,'font-medium capitalize'),element('dd',data.patient.health_profile?.[key]||'Not reported','whitespace-pre-wrap break-words'));}
    for(const field of fields)form.elements[field].value=data.note?.[field]||'';
    const valid=()=>!stopped&&panel.isConnected&&form.isConnected&&panel.dataset.encounter===String(id);
    function stop(){stopped=true;clearTimeout(timer);observer.disconnect();}
    const observer=new MutationObserver(()=>{if(!valid())stop();});observer.observe(document.getElementById('content')||panel.parentNode,{childList:true,subtree:true});
    function lock(){locked=true;panel.dataset.attested='true';for(const node of form.elements)node.disabled=true;attest.hidden=true;status.textContent='Attested record — locked.';}
    if(locked)lock();
    attest.hidden=locked||data.encounter.status!=='consulting'||!data.encounter.consented_at;
    async function save(){
        if(!valid()||locked||!dirty)return;
        if(saving){await saving;return;}
        clearTimeout(timer);
        const sentRevision=revision,values=formData(form);
        status.textContent='Saving draft…';
        saving=(async()=>{
            try{
                const result=await api(path,'PUT',{...values,version});
                if(!valid())return;
                version=result.note.version;dirty=revision!==sentRevision;status.textContent=dirty?'Unsaved changes':'Draft saved securely.';
            }catch(e){
                if(valid())status.textContent=e.status===409?'Draft conflict — do not reload until you have reviewed your unsaved changes.':'Draft not saved. Retry manually.';
                throw e;
            }finally{saving=null;}
        })();
        await saving;
        if(dirty&&valid()){clearTimeout(timer);timer=setTimeout(()=>void save().catch(()=>{}),2000);}
    }
    form.addEventListener('input',()=>{if(locked)return;dirty=true;revision++;status.textContent='Unsaved changes';clearTimeout(timer);timer=setTimeout(()=>void save().catch(()=>{}),2000);});
    form.addEventListener('submit',e=>{e.preventDefault();void save().catch(()=>{});});
    attest.addEventListener('submit',e=>{
        e.preventDefault();const values=formData(attest);attest.elements.password.value='';
        void (async()=>{try{
            if(saving)await saving;
            if(dirty)await save();
            if(!valid()||dirty||!version)return;
            await api(path+'/attest','POST',{version,password:values.password,confirmed:values.confirmed==='on'});
            if(valid())lock();
        }catch(e){if(valid())status.textContent=e.message||'Attestation failed.';}})();
    });
}
return {renderHealthProfile, renderClinicalEditor};
})();
