<?php
if (! isset($scriptNonce)) {
    http_response_code(404);
    exit;
}
?>
// pages/account-security
const module_pages_account_security = (() => {
const {api} = module_shared_api;
const {element,formData} = module_shared_dom;
function renderAccountSecurity(root,security,run,onVerified,notice){
    root.replaceChildren();
    const u=security.user,heading=element('h2',!u.email_verified?'Verify email':'Staff authenticator','font-semibold');root.append(heading);
    function form(label,kind,submit){
        const f=document.createElement('form');f.className='space-y-3 mt-4';
        const l=element('label',kind==='password'?'Confirm password':'Verification code'),input=document.createElement('input');
        input.name=kind;input.required=true;input.type=kind==='password'?'password':'text';input.autocomplete=kind==='password'?'current-password':'one-time-code';
        if(kind==='code'){input.maxLength=u.email_verified?6:64;if(u.email_verified)input.inputMode='numeric';}
        l.append(input);f.append(l,element('button',label));f.addEventListener('submit',e=>{e.preventDefault();const d=formData(f);input.value='';void run(()=>submit(d));});root.append(f);return f;
    }
    if(!u.email_verified){
        root.append(element('p','Verify control of '+u.email+' before accessing your account.','text-sm'));
        const send=element('button','Send verification code','secondary');root.append(send);send.addEventListener('click',()=>void run(async()=>notice((await api('/security/email/send','POST')).message)));
        form('Verify email','code',async d=>{const r=await api('/security/email/verify','POST',d);await onVerified(r.user);});return;
    }
    if(!u.mfa_enrolled){
        root.append(element('p','Set up a time-based authenticator app. Enter the setup key manually; no third-party QR service is used.','text-sm'));
        form('Generate setup key','password',async d=>{
            const r=await api('/security/mfa/enroll','POST',d);root.replaceChildren(heading,element('p','Add a time-based account in your authenticator app: '+r.issuer+' · '+r.account,'text-sm'),element('p',r.secret,'font-mono break-all select-all rounded-lg bg-slate-100 p-3'),element('p','30 seconds · 6 digits. Keep this key private.','text-sm'));
            form('Confirm authenticator','code',async values=>{const result=await api('/security/mfa/challenge','POST',values);await onVerified(result.user);});
        });return;
    }
    root.append(element('p','Enter a fresh six-digit code from your authenticator.','text-sm'));
    form('Verify authenticator','code',async d=>{const r=await api('/security/mfa/challenge','POST',d);await onVerified(r.user);});
}
return {renderAccountSecurity};
})();
