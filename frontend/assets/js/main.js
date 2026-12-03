import {api} from './shared/api.js';
import {renderAuth,renderReset,renderAccount} from './pages/auth.js';
const root=document.getElementById('content'),workspace=document.getElementById('workspace'),logout=document.getElementById('logout'),error=document.getElementById('error'),noticeBox=document.getElementById('notice');
const account=document.getElementById('account');
const welcome=document.getElementById('welcome'),heading=document.getElementById('workspace-heading'),roleLabel=document.getElementById('role-label');
const roleInfo={patient:['Patient','Your care','Request care, manage your profile and review consultations.'],doctor:['Doctor','Clinical workspace','Manage availability and ongoing consultations.'],csr:['Customer service','Billing workspace','Review coverage and consultation charges.'],admin:['Administrator','Operations workspace','Manage staff, schedules, verification and finance.']};
let busy=false,currentUser=null;
const resetParams=location.hash.startsWith('#reset?')?new URLSearchParams(location.hash.slice(7)):null;
if(resetParams)history.replaceState(null,'',location.pathname+location.search);
function message(node,text){node.textContent=text;node.hidden=!text;}
const notice=text=>message(noticeBox,text);
async function show(user){
    currentUser=user;
    // Remove prior workspace and media before awaiting new role data.
    root.replaceChildren();
    document.body.dataset.session=user?'authenticated':'guest';
    welcome.hidden=Boolean(user);heading.hidden=!user;roleLabel.hidden=!user;
    if(user){const info=roleInfo[user.role]||['Staff','Workspace','Manage your assigned tasks.'];roleLabel.textContent=info[0];document.getElementById('workspace-title').textContent=info[1];document.getElementById('workspace-subtitle').textContent=info[2];}else{roleLabel.textContent='';}
    logout.hidden=!user;
    account.hidden=!user;
    if(!user){renderAuth(root,run,show,notice);return;}
    if(!user.email_verified||user.mfa_required){
        const security=await api('/security/status');
        if(!security.user.email_verified||(security.user.mfa_required&&!security.mfa_satisfied)){account.hidden=true;(await import('./pages/account-security.js')).renderAccountSecurity(root,security,run,show,notice);return;}
    }
    if(user.role==='patient')await (await import('./pages/patient.js')).renderPatient(root,run,notice);
    else if(!user.onboarding_complete)(await import('./pages/staff-onboarding.js')).renderStaffOnboarding(root,user,run,show);
    else if(user.role==='admin')await (await import('./pages/admin.js')).renderAdmin(root,run,notice);
    else if(user.role==='doctor')await (await import('./pages/doctor.js')).renderDoctor(root,run);
    else await (await import('./pages/staff.js')).renderStaff(root,run);
}
async function run(action){
    if(busy)return;
    busy=true;workspace.setAttribute('aria-busy','true');message(error,'');notice('');
    const enabled=[...document.querySelectorAll('button:not(:disabled)')];enabled.forEach(b=>b.disabled=true);
    try{await action();}catch(e){if(e.status===401){await show(null);message(error,'Please sign in again.');}else if(e.status===403&&e.message==='Account unavailable.'){root.replaceChildren();await show(null);logout.hidden=false;message(error,'Account unavailable. Sign out before using another account.');}else message(error,e.message||'Request failed.');}
    finally{enabled.forEach(b=>{if(!b.matches('[data-prev],[data-next],[data-request],[data-online],[data-snap],[data-evidence-submit],[data-review-submit],[data-id-prev],[data-id-next],[data-rule-prev],[data-rule-next]'))b.disabled=false;});busy=false;workspace.setAttribute('aria-busy','false');}
}
account.addEventListener('click',()=>{if(!busy&&currentUser)renderAccount(root,run,()=>show(currentUser),notice);});
logout.addEventListener('click',()=>void run(async()=>{await api('/logout','POST');await show(null);}));
void run(async()=>{try{const {user}=await api('/me');await show(user);}catch(e){if(e.status===401){await show(null);if(resetParams?.get('token')&&resetParams?.get('email'))renderReset(root,run,show,notice,{token:resetParams.get('token'),email:resetParams.get('email')});}else{root.replaceChildren();await show(null);throw e;}}});
