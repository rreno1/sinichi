import {api} from '../shared/api.js';
import {mount} from '../shared/dom.js';
export async function renderDoctor(root,run){
    mount(root,'doctor-template');
    const status=root.querySelector('[data-doctor-status]'),toggle=root.querySelector('[data-online]'),offer=root.querySelector('[data-offer]');
    let state=null,polling=false;
    async function refresh(){
        if(polling||!status.isConnected)return;polling=true;
        try{
            const data=await api('/doctor/availability');
            if(!status.isConnected)return;
            state=data;
            toggle.textContent=data.online?'Go offline':'Go online';
            status.textContent=!data.credential_reviewed?'Awaiting administrator credential review.':data.online?'Online during scheduled shift':'Offline';
            toggle.disabled=!data.credential_reviewed;
            offer.hidden=!data.encounter;
            if(data.encounter){
                offer.querySelector('[data-offer-title]').textContent='Request #'+data.encounter.id+' · '+data.encounter.status;
                offer.querySelector('[data-offer-time]').textContent=data.encounter.status==='offered'?'Respond before '+new Date(data.encounter.offer_expires_at).toLocaleTimeString():'Reserved — waiting for future connection workflow.';
                offer.querySelector('[data-offer-actions]').hidden=data.encounter.status!=='offered';
            }
        }finally{polling=false;}
    }
    toggle.addEventListener('click',()=>void run(async()=>{await api('/doctor/availability','PUT',{online:!state?.online});await refresh();}));
    for(const [key,accept] of [['accept',true],['decline',false]])offer.querySelector('[data-'+key+']').addEventListener('click',()=>void run(async()=>{if(state?.encounter?.status==='offered'){await api('/doctor/offers/'+state.encounter.id,'POST',{accept});await refresh();}}));
    async function loop(){if(!status.isConnected)return;try{await refresh();}catch(e){if(status.isConnected){status.textContent='Connection lost. Availability will expire automatically.';toggle.disabled=true;offer.hidden=true;}}if(status.isConnected)setTimeout(loop,5000);}
    await refresh();setTimeout(loop,5000);
}
