<?php
if (! isset($scriptNonce)) {
    http_response_code(404);
    exit;
}
?>
// pages/auth
const module_pages_auth = (() => {
const {api} = module_shared_api;
const {mount,formData} = module_shared_dom;
function renderAuth(root,run,onLogin,notice=()=>{}){
    mount(root,'auth-template');
    const form=root.querySelector('form');
    let mode='login';
    root.querySelector('[data-switch]')?.addEventListener('click',()=>{
        mode=mode==='login'?'register':'login';
        const register=mode==='register';
        root.querySelector('[data-title]').textContent=register?'Create patient account':'Sign in';
        root.querySelector('[data-submit]').textContent=register?'Register':'Sign in';
        root.querySelector('[data-switch]').textContent=register?'Already registered? Sign in':'Create a patient account';
        root.querySelectorAll('[data-register]').forEach(label=>{label.hidden=!register;label.querySelector('input').disabled=!register;label.querySelector('input').required=register;});
        form.elements.password.autocomplete=register?'new-password':'current-password';
        form.elements.password.minLength=register?12:0;
    });
    root.querySelector('[data-forgot]')?.addEventListener('click',()=>renderForgot(root,run,onLogin,notice));
    root.querySelector('[data-activate]').addEventListener('click',()=>renderActivation(root,run,onLogin,notice));
    form.addEventListener('submit',e=>{e.preventDefault();const data=formData(form);void run(async()=>{const result=await api('/'+mode,'POST',data);await onLogin(result.user);});});
}

function renderActivation(root,run,onLogin,notice){
    mount(root,'activation-template');
    const form=root.querySelector('form');
    root.querySelector('[data-back]').addEventListener('click',()=>renderAuth(root,run,onLogin,notice));
    form.addEventListener('submit',e=>{
        e.preventDefault();
        const data=formData(form);
        void run(async()=>{const result=await api('/activate','POST',data);await onLogin(result.user);});
    });
}

function renderForgot(root,run,onLogin,notice){
    mount(root,'forgot-template');
    const form=root.querySelector('form');
    root.querySelector('[data-back]').addEventListener('click',()=>renderAuth(root,run,onLogin,notice));
    form.addEventListener('submit',e=>{e.preventDefault();const data=formData(form);void run(async()=>{const result=await api('/forgot-password','POST',data);form.reset();notice(result.message);});});
}
function renderReset(root,run,onLogin,notice,credentials){
    mount(root,'reset-template');
    const form=root.querySelector('form');
    root.querySelector('[data-back]').addEventListener('click',()=>renderAuth(root,run,onLogin,notice));
    form.addEventListener('submit',e=>{e.preventDefault();const data=formData(form);void run(async()=>{const result=await api('/reset-password','POST',{...data,...credentials});renderAuth(root,run,onLogin,notice);notice(result.message);});});
}
function renderAccount(root,run,back,notice){
    mount(root,'account-template');
    const form=root.querySelector('form');
    root.querySelector('[data-back]').addEventListener('click',()=>void run(back));
    form.addEventListener('submit',e=>{e.preventDefault();const data=formData(form);void run(async()=>{const result=await api('/password','PUT',data);form.reset();notice(result.message);});});
}
return {renderAuth, renderReset, renderAccount};
})();
