import {api} from '../shared/api.js';
import {mount,formData,payerLabel,element} from '../shared/dom.js';
export async function renderPatient(root,run,notice){
    const data=await api('/profile');
    if(!data.profile){
        mount(root,'onboarding-template');
        const form=root.querySelector('form');
        form.addEventListener('submit',e=>{e.preventDefault();const values=formData(form);void run(async()=>{await api('/profile','PUT',{...values,consent:values.consent==='on'});await renderPatient(root,run,notice);});});
        return;
    }
    mount(root,'patient-template');
    const request=root.querySelector('[data-form=encounter]'),coverage=root.querySelector('[data-form=coverage]');
    for(const c of data.coverages){const option=element('option',payerLabel(c.payer)+' ('+c.verification_status+')');option.value=String(c.id);request.elements.coverage_id.append(option);}
    request.addEventListener('submit',e=>{e.preventDefault();const values=formData(request);void run(async()=>{await api('/encounters','POST',{...values,coverage_id:values.coverage_id||null});request.reset();notice('Request added to the prototype queue. No actual care will be provided.');});});
    coverage.addEventListener('submit',e=>{e.preventDefault();const values=formData(coverage);void run(async()=>{await api('/coverage','POST',values);await renderPatient(root,run,notice);notice('Coverage saved for manual verification.');});});
}
