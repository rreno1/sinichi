import {api} from '../shared/api.js';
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
}
