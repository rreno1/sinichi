import {api} from '../shared/api.js';
import {mount,formData} from '../shared/dom.js';
export function renderAuth(root,run,onLogin){
    mount(root,'auth-template');
    const form=root.querySelector('form');
    let mode='login';
    root.querySelector('[data-switch]').addEventListener('click',()=>{
        mode=mode==='login'?'register':'login';
        const register=mode==='register';
        root.querySelector('[data-title]').textContent=register?'Create patient account':'Sign in';
        root.querySelector('[data-submit]').textContent=register?'Register':'Sign in';
        root.querySelector('[data-switch]').textContent=register?'Already registered? Sign in':'Create a patient account';
        root.querySelectorAll('[data-register]').forEach(label=>{label.hidden=!register;label.querySelector('input').disabled=!register;label.querySelector('input').required=register;});
        form.elements.password.autocomplete=register?'new-password':'current-password';
        form.elements.password.minLength=register?12:0;
    });
    root.querySelector('[data-activate]').addEventListener('click',()=>renderActivation(root,run,onLogin));
    form.addEventListener('submit',e=>{e.preventDefault();const data=formData(form);void run(async()=>{const result=await api('/'+mode,'POST',data);await onLogin(result.user);});});
}

function renderActivation(root,run,onLogin){
    mount(root,'activation-template');
    const form=root.querySelector('form');
    root.querySelector('[data-back]').addEventListener('click',()=>renderAuth(root,run,onLogin));
    form.addEventListener('submit',e=>{
        e.preventDefault();
        const data=formData(form);
        void run(async()=>{const result=await api('/activate','POST',data);await onLogin(result.user);});
    });
}
