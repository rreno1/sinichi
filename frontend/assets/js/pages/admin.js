import {api} from '../shared/api.js';
import {renderFinance} from './finance.js';
import {renderSelfPayRate} from './self-pay-rate.js';
import {renderBillingRules} from './billing-rules.js';
import {renderIdentityReview} from './identity-review.js';
import {mount,element,formData} from '../shared/dom.js';
export async function renderAdmin(root,run,notice){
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
    await renderSchedule(root,run,notice);
    renderIdentityReview(root,run,notice);
    await renderBillingRules(root,run,notice);
    await renderSelfPayRate(root,run,notice);
    await renderFinance(root,run,notice);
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
