import {api} from '../shared/api.js';
import {mount,formData,payerLabel,serviceLabel,element} from '../shared/dom.js';
export async function renderPatient(root,run,notice){
    const data=await api('/profile');
    function editProfile(){
        mount(root,'onboarding-template');
        const form=root.querySelector('form');
        for(const field of ['birth_date','phone','address']) form.elements[field].value=data.profile?.[field]||'';
        form.addEventListener('submit',e=>{e.preventDefault();const values=formData(form);void run(async()=>{await api('/profile','PUT',{...values,consent:values.consent==='on'});await renderPatient(root,run,notice);notice('Profile saved.');});});
    }
    if(!data.profile?.address){editProfile();return;}
    mount(root,'patient-template');
    root.querySelector('[data-edit-profile]').addEventListener('click',editProfile);
    const request=root.querySelector('[data-form=encounter]'),coverage=root.querySelector('[data-form=coverage]'),dependent=root.querySelector('[data-form=dependent]');
    request.elements.current_location.value=data.profile.address;
    for(const c of data.coverages){
        const label=(c.provider_name||payerLabel(c.payer))+' · '+c.verification_status;
        const option=element('option',label);option.value=String(c.id);request.elements.coverage_id.append(option);
        root.querySelector('[data-coverages]').append(element('li',label,'rounded-lg border border-slate-200 p-3 text-sm'));
    }
    for(const d of data.dependents){
        const option=element('option',d.name+' ('+d.relationship+')');option.value=String(d.id);request.elements.dependent_id.append(option);
        root.querySelector('[data-dependents]').append(element('li',d.name+' · '+d.relationship,'rounded-lg border border-slate-200 p-3 text-sm'));
    }
    function syncPatient(){const isDependent=Boolean(request.elements.dependent_id.value);if(isDependent)request.elements.coverage_id.value='';request.elements.coverage_id.disabled=isDependent;}
    request.elements.dependent_id.addEventListener('change',syncPatient);
    function syncProvider(){const isPhilHealth=coverage.elements.payer.value==='philhealth';coverage.elements.provider_name.disabled=isPhilHealth;coverage.elements.provider_name.required=!isPhilHealth;if(isPhilHealth)coverage.elements.provider_name.value='';}
    coverage.elements.payer.addEventListener('change',syncProvider);syncProvider();
    async function loadEncounters(){
        const result=await api('/encounters');
        const list=root.querySelector('[data-encounters]');list.replaceChildren();
        for(const e of result.data){
            const li=element('li','','rounded-lg border border-slate-200 p-3 text-sm');
            li.append(element('strong',serviceLabel(e.service)+' · #'+e.id),element('p',e.status+' · Billing: '+e.billing_status));
            for(const a of e.assistance_requests||[])li.append(element('p',a.program.toUpperCase()+' · '+a.status.replaceAll('_',' '),'text-slate-600'));
            list.append(li);
        }
        if(!result.data.length)list.append(element('li','No care requests yet.','text-sm text-slate-500'));
    }
    root.querySelector('[data-refresh-requests]').addEventListener('click',()=>void run(loadEncounters));
    request.addEventListener('submit',e=>{e.preventDefault();const values=formData(request);void run(async()=>{await api('/encounters','POST',{...values,dependent_id:values.dependent_id||null,coverage_id:values.coverage_id||null,assistance_program:values.assistance_program||null});request.reset();syncPatient();request.elements.current_location.value=data.profile.address;await loadEncounters();notice('Request added to the prototype queue. No actual care will be provided.');});});
    coverage.addEventListener('submit',e=>{e.preventDefault();const values=formData(coverage);void run(async()=>{await api('/coverage','POST',values);await renderPatient(root,run,notice);notice('Coverage saved for manual verification.');});});
    dependent.addEventListener('submit',e=>{e.preventDefault();const values=formData(dependent);void run(async()=>{await api('/dependents','POST',{...values,authority:values.authority==='on'});await renderPatient(root,run,notice);notice('Dependent profile added.');});});
    await loadEncounters();
}
