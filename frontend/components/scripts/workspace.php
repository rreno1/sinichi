<?php
if (! isset($scriptNonce)) {
    http_response_code(404);
    exit;
}
?>


const {api} = module_shared_api;
const {renderAuth,renderReset,renderAccount} = module_pages_auth;
const root=document.getElementById('content'),workspace=document.getElementById('workspace'),logout=document.getElementById('logout'),error=document.getElementById('error'),noticeBox=document.getElementById('notice');
const account=document.getElementById('account'),loading=document.getElementById('workspace-loading');
const welcome=document.getElementById('welcome'),heading=document.getElementById('workspace-heading'),roleLabel=document.getElementById('role-label');
const roleInfo={patient:['Patient','Your care','Request care, manage your profile and review consultations.'],doctor:['Doctor','Clinical workspace','Manage availability and ongoing consultations.'],csr:['Customer service','Billing workspace','Review coverage and consultation charges.'],admin:['Administrator','Operations workspace','Manage staff, schedules, verification and finance.']};
let busy=false,currentUser=null;
const hasResetLink=location.hash.startsWith('#reset?');
const resetParams=hasResetLink&&document.body.dataset.teamPreview!=='true'?new URLSearchParams(location.hash.slice(7)):null;
if(hasResetLink)history.replaceState(null,'',location.pathname+location.search);
function message(node,text){node.textContent=text;node.hidden=!text;}
const notice=text=>message(noticeBox,text);
function goToWorkspace(path){
    root.hidden=true;
    root.replaceChildren();
    if(welcome)welcome.hidden=true;
    heading.hidden=true;roleLabel.hidden=true;logout.hidden=true;account.hidden=true;
    document.body.dataset.session='pending';
    loading.textContent='Opening your workspace…';loading.hidden=false;
    location.replace(path);
}
async function show(user){
    currentUser=user;
    if (!user && pageRole !== 'guest') { goToWorkspace('/auth/login.php'); return; }
    if (user && !Object.hasOwn(rolePaths,user.role)) { throw new Error('Account role unavailable.'); }
    if(user&&(!user.email_verified||user.mfa_required)){
        const security=await api('/security/status');
        if(!security.user.email_verified||(security.user.mfa_required&&!security.mfa_satisfied)){
            if(pageRole!=='guest'){goToWorkspace('/auth/login.php');return;}
            root.replaceChildren();
            document.body.dataset.session='authenticated';
            if(welcome)welcome.hidden=true;
            account.hidden=true;logout.hidden=false;loading.hidden=true;root.hidden=false;
            renderPageSecurity(root,security,run,show,notice);return;
        }
    }
    // Keep the neutral shell visible until restoration or a redirect finishes.
    if(user&&pageRole!==user.role){goToWorkspace(rolePaths[user.role]);return;}
    root.replaceChildren();
    document.body.dataset.session=user?'authenticated':'guest';
    if(welcome)welcome.hidden=Boolean(user);
    heading.hidden=!user;roleLabel.hidden=!user;
    logout.hidden=!user;account.hidden=!user;
    if(!user){renderAuth(root,run,show,notice);root.hidden=false;loading.hidden=true;return;}
    const info=roleInfo[user.role];
    roleLabel.textContent=info[0];
    document.getElementById('workspace-title').textContent=info[1];
    document.getElementById('workspace-subtitle').textContent=info[2];
    loading.textContent='Loading your workspace…';loading.hidden=false;
    root.hidden=true;
    try {
        await renderRoleWorkspace(user);
    } finally {
        root.hidden=false;loading.hidden=true;
    }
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
const retryWorkspace=document.getElementById('retry-workspace');
async function restoreWorkspace(){
    retryWorkspace.hidden=true;
    loading.textContent='Checking your session…';
    loading.hidden=false;
    try{
        const {user}=await api('/me');
        await show(user);
    }catch(e){
        if(e.status===401){
            await show(null);
            if(resetParams?.get('token')&&resetParams?.get('email'))renderReset(root,run,show,notice,{token:resetParams.get('token'),email:resetParams.get('email')});
            return;
        }
        loading.hidden=true;
        retryWorkspace.hidden=false;
        message(error,'Could not load your workspace. Check your connection and retry.');
    }
}
retryWorkspace.addEventListener('click',()=>void run(restoreWorkspace));
void run(restoreWorkspace);
