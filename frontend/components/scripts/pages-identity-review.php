<?php
if (! isset($scriptNonce)) {
    http_response_code(404);
    exit;
}
?>
// identity-review
const module_pages_identity_review = (() => {
const {api} = module_shared_api;
const {element,formData} = module_shared_dom;
function renderIdentityReview(root,run,notice){
    root.append(document.getElementById('identity-admin-template').content.cloneNode(true));
    const confirm=root.querySelector('[data-confirm-review]'),workspace=root.querySelector('[data-review-workspace]'),detail=root.querySelector('[data-review-detail]'),list=root.querySelector('[data-review-list]'),decision=root.querySelector('[data-review-decision]');
    const card=detail.querySelector('[data-review-card]'),selfie=detail.querySelector('[data-review-selfie]'),submit=detail.querySelector('[data-review-submit]');
    let urls=[],page=1,lastPage=1,selected=null,deadline=0,epoch=0,timer=null,controller=null;
    function clearDetail(){
        epoch++;controller?.abort();controller=null;selected=null;
        for(const url of urls)URL.revokeObjectURL(url);urls=[];
        card.removeAttribute('src');selfie.removeAttribute('src');
        detail.querySelector('[data-review-patient]').textContent='';
        decision.reset();submit.disabled=true;detail.hidden=true;
    }
    function lock(){
        clearDetail();deadline=0;clearTimeout(timer);timer=null;list.replaceChildren();workspace.hidden=true;confirm.hidden=false;confirm.reset();
    }
    const observer=new MutationObserver(()=>{if(!workspace.isConnected){lock();observer.disconnect();document.removeEventListener('visibilitychange',hide);window.removeEventListener('pagehide',lock);}});
    observer.observe(root,{childList:true,subtree:true});
    function hide(){if(document.hidden)lock();}
    document.addEventListener('visibilitychange',hide);window.addEventListener('pagehide',lock);
    function updateTime(){
        const remaining=Math.ceil((deadline-Date.now())/1000);
        if(remaining<=0){lock();return;}
        workspace.querySelector('[data-review-time]').textContent='Review session: '+remaining+' seconds remaining';
        timer=setTimeout(updateTime,1000);
    }
    async function load(target=page){
        if(!deadline||Date.now()>=deadline){lock();return;}
        const result=await api('/admin/identity?page='+target);
        if(!deadline||!workspace.isConnected)return;
        page=result.current_page;lastPage=result.last_page;
        workspace.querySelector('[data-id-prev]').disabled=page<=1;workspace.querySelector('[data-id-next]').disabled=page>=lastPage;
        workspace.querySelector('[data-id-page]').textContent=page+' / '+lastPage;
        list.replaceChildren();
        for(const row of result.data){
            const li=element('li','','flex items-center justify-between gap-3 rounded-lg border border-slate-200 p-3 text-sm');
            li.append(element('strong','Request #'+row.id+' · '+row.user.name));
            const button=element('button','Review','secondary');button.addEventListener('click',()=>void run(()=>open(row.id)));li.append(button);list.append(li);
        }
        if(!result.data.length)list.append(element('li','No pending identity requests.','text-sm text-slate-500'));
        const memberships=await api('/admin/identity/memberships?page='+target);
        if(!deadline||!workspace.isConnected)return;
        for(const member of memberships.data){
            const li=element('li','','flex items-center justify-between gap-3 rounded-lg border border-slate-200 p-3 text-sm');
            li.append(element('span','PhilHealth review · '+member.user.name));
            const button=element('button','Verify membership','secondary');
            button.addEventListener('click',()=>void run(async()=>{
                clearDetail();
                const record=await api('/admin/identity/memberships/'+member.id);
                if(!deadline||Date.now()>=deadline)return;
                const reference=window.prompt('Confirm membership through authorized records for '+record.name+' (reference '+record.member_number+'). Enter verification reference, or cancel.');
                if(!reference?.trim())return;
                await api('/admin/identity/memberships/'+member.id,'POST',{reference:reference.trim(),confirmed:true,review_version:record.review_version});
                await load();
                notice('Membership confirmed.');
            }));
            li.append(button);list.append(li);
        }
        lastPage=Math.max(lastPage,memberships.last_page);
        workspace.querySelector('[data-id-next]').disabled=page>=lastPage;
        workspace.querySelector('[data-id-page]').textContent=page+' / '+lastPage;
    }
    async function open(id){
        clearDetail();const ticket=epoch;controller=new AbortController();
        const result=await api('/admin/identity/'+id);
        if(ticket!==epoch||!deadline)return;
        const getImage=async kind=>{
            const response=await fetch(API_ORIGIN+'/api/admin/identity/'+encodeURIComponent(id)+'/image/'+kind,{credentials:'include',cache:'no-store',redirect:'error',signal:controller.signal,headers:{Accept:'image/jpeg'}});
            if(!response.ok||response.headers.get('Content-Type')?.split(';')[0]!=='image/jpeg')throw new Error('Evidence unavailable. Unlock again or refresh.');
            return response.blob();
        };
        const blobs=await Promise.all([getImage('card'),getImage('selfie')]);
        if(ticket!==epoch||!deadline||Date.now()>=deadline)return;
        urls=blobs.map(blob=>URL.createObjectURL(blob));card.src=urls[0];selfie.src=urls[1];
        detail.querySelector('[data-review-patient]').textContent=result.patient.name+' · Birth date: '+result.patient.birth_date+' · ID: '+result.verification.id_type+(result.patient.member_number?' · Member reference: '+result.patient.member_number:'');
        selected=result.verification;detail.hidden=false;sync();submit.disabled=false;
    }
    function sync(){
        const approved=decision.elements.decision.value==='approved';
        detail.querySelector('[data-approve-fields]').hidden=!approved;detail.querySelector('[data-reason]').hidden=approved;
        const philhealth=selected?.id_type==='philhealth';
        decision.elements.identity_confirmed.disabled=!approved;decision.elements.identity_confirmed.required=approved;
        for(const key of ['membership_confirmed','membership_reference']){decision.elements[key].disabled=!approved||!philhealth;decision.elements[key].required=approved&&philhealth;}
        detail.querySelector('[data-membership-check]').hidden=!philhealth;detail.querySelector('[data-membership-reference]').hidden=!philhealth;
        decision.elements.reason.disabled=approved;
    }
    decision.elements.decision.addEventListener('change',sync);
    confirm.addEventListener('submit',e=>{e.preventDefault();const body=formData(confirm);confirm.reset();void run(async()=>{const result=await api('/admin/identity/confirm','POST',body);deadline=Date.now()+result.expires_in*1000;workspace.hidden=false;confirm.hidden=true;updateTime();await load(1);});});
    workspace.querySelector('[data-lock-review]').addEventListener('click',()=>{lock();void run(()=>api('/admin/identity/lock','POST'));});
    workspace.querySelector('[data-id-prev]').addEventListener('click',()=>void run(async()=>{clearDetail();await load(page-1);}));
    workspace.querySelector('[data-id-next]').addEventListener('click',()=>void run(async()=>{clearDetail();await load(page+1);}));
    decision.addEventListener('submit',e=>{e.preventDefault();if(!selected||Date.now()>=deadline){lock();return;}const data=formData(decision),id=selected.id,version=selected.version;void run(async()=>{await api('/admin/identity/'+id+'/decision','POST',{...data,version,identity_confirmed:data.identity_confirmed==='on',membership_confirmed:data.membership_confirmed==='on'});clearDetail();await load(1);notice('Verification decision saved.');});});
}
return {renderIdentityReview};
})();
