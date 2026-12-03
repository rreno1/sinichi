import {api} from './shared/api.js';
import {renderAuth} from './pages/auth.js';
import {renderPatient} from './pages/patient.js';
import {renderStaff} from './pages/staff.js';
import {renderStaffOnboarding} from './pages/staff-onboarding.js';
import {renderAdmin} from './pages/admin.js';
const root=document.getElementById('content'),workspace=document.getElementById('workspace'),logout=document.getElementById('logout'),error=document.getElementById('error'),noticeBox=document.getElementById('notice');
let busy=false;
function message(node,text){node.textContent=text;node.hidden=!text;}
const notice=text=>message(noticeBox,text);
async function show(user){
    logout.hidden=!user;
    if(!user){renderAuth(root,run,show);return;}
    if(user.role==='patient')await renderPatient(root,run,notice);
    else if(!user.onboarding_complete)renderStaffOnboarding(root,user,run,show);
    else if(user.role==='admin')await renderAdmin(root,run,notice);
    else await renderStaff(root,user.role,run);
}
async function run(action){
    if(busy)return;
    busy=true;workspace.setAttribute('aria-busy','true');message(error,'');notice('');
    const enabled=[...document.querySelectorAll('button:not(:disabled)')];enabled.forEach(b=>b.disabled=true);
    try{await action();}catch(e){if(e.status===401){await show(null);message(error,'Please sign in again.');}else if(e.status===403&&e.message==='Account unavailable.'){root.replaceChildren();await show(null);logout.hidden=false;message(error,'Account unavailable. Sign out before using another account.');}else message(error,e.message||'Request failed.');}
    finally{enabled.forEach(b=>{if(!b.matches('[data-prev],[data-next]'))b.disabled=false;});busy=false;workspace.setAttribute('aria-busy','false');}
}
logout.addEventListener('click',()=>void run(async()=>{await api('/logout','POST');await show(null);}));
void run(async()=>{try{const {user}=await api('/me');await show(user);}catch(e){if(e.status===401)await show(null);else{root.replaceChildren();await show(null);throw e;}}});
