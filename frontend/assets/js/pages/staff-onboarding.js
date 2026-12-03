import {api} from '../shared/api.js';
import {mount,formData} from '../shared/dom.js';
export function renderStaffOnboarding(root,user,run,onComplete){
    mount(root,'staff-onboarding-template');
    root.querySelector('[data-role]').textContent='Account role: '+user.role;
    const form=root.querySelector('form');
    const doctor=root.querySelector('[data-doctor]');
    doctor.hidden=user.role!=='doctor';
    form.elements.professional_registration.disabled=doctor.hidden;
    form.elements.professional_registration.required=!doctor.hidden;
    form.addEventListener('submit',e=>{
        e.preventDefault();
        const data=formData(form);
        void run(async()=>{
            const result=await api('/staff/onboarding','POST',{...data,acknowledgment:data.acknowledgment==='on'});
            await onComplete(result.user);
        });
    });
}
