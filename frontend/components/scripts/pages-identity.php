<?php
if (! isset($scriptNonce)) {
    http_response_code(404);
    exit;
}
?>
// identity
const module_pages_identity = (() => {
const {api} = module_shared_api;
const {mount,formData} = module_shared_dom;
function renderIdentity(root,run,notice,data,verification,editProfile,reload){
    mount(root,'identity-template');
    const panel=root.querySelector('[data-capture]'),membership=root.querySelector('[data-membership-form]'),status=root.querySelector('[data-identity-status]');
    const video=panel.querySelector('video'),snap=panel.querySelector('[data-snap]'),submit=panel.querySelector('[data-evidence-submit]'),message=panel.querySelector('[data-camera-status]');
    let stream=null,kind=null,generation=0,active=true,captures={},urls={};
    function stop(){
        generation++;
        stream?.getTracks().forEach(track=>track.stop());stream=null;video.srcObject=null;video.hidden=true;snap.disabled=true;
    }
    function release(){
        active=false;stop();
        for(const url of Object.values(urls))URL.revokeObjectURL(url);
        urls={};captures={};
        document.removeEventListener('visibilitychange',onVisibility);
        window.removeEventListener('pagehide',release);
        observer.disconnect();
    }
    function onVisibility(){if(document.hidden)stop();}
    const observer=new MutationObserver(()=>{if(!panel.isConnected)release();});
    observer.observe(root,{childList:true,subtree:true});
    document.addEventListener('visibilitychange',onVisibility);window.addEventListener('pagehide',release,{once:true});
    const hasMembership=Boolean(data.coverages[0]);
    membership.hidden=hasMembership&&verification?.status!=='resubmit';
    panel.hidden=verification?.status==='pending'||verification?.status==='approved';
    const type=panel.querySelector('[data-id-type]');
    type.querySelector('[value=philhealth]').disabled=!hasMembership;
    if(hasMembership)type.value='philhealth';
    membership.hidden=verification?.status==='pending'||verification?.status==='approved'||(hasMembership&&verification?.status!=='resubmit');
    status.textContent=verification?.status==='pending'?'Submitted. Waiting for administrator review.':verification?.status==='resubmit'?'Please correct your details or retake images: '+String(verification.reason||'additional review').replaceAll('_',' '):'Complete camera identity verification. PhilHealth membership is optional.';
    root.querySelector('[data-edit-profile]').addEventListener('click',()=>{release();editProfile();});
    root.querySelector('[data-refresh-identity]').addEventListener('click',()=>void run(async()=>{release();await reload();}));
    membership.addEventListener('submit',e=>{e.preventDefault();const values=formData(membership);void run(async()=>{await api(hasMembership?'/coverage/'+data.coverages[0].id:'/coverage',hasMembership?'PUT':'POST',{...values,payer:'philhealth'});release();await reload();});});
    async function openCamera(target){
        stop();const ticket=generation;kind=target;
        try{
            if(!navigator.mediaDevices?.getUserMedia)throw new Error('Camera requires a secure context and a compatible browser.');
            const next=await navigator.mediaDevices.getUserMedia({audio:false,video:{facingMode:{ideal:target==='card'?'environment':'user'},width:{ideal:1920},height:{ideal:1080}}});
            if(!active||ticket!==generation||document.hidden){next.getTracks().forEach(track=>track.stop());return;}
            stream=next;video.srcObject=next;video.hidden=false;
            await video.play();
            if(!active||ticket!==generation)return;
            snap.disabled=false;message.textContent=target==='card'?'Keep all card details in focus.':'Position the test subject in the frame.';
        }catch(e){if(active&&ticket===generation){stop();message.textContent='Camera unavailable. Check permissions and retry. No gallery upload is supported.';}}
    }
    panel.querySelector('[data-start-card]').addEventListener('click',()=>void openCamera('card'));
    panel.querySelector('[data-start-selfie]').addEventListener('click',()=>void openCamera('selfie'));
    panel.querySelector('[data-stop]').addEventListener('click',stop);
    snap.addEventListener('click',()=>{
        if(!stream||!video.videoWidth||!active)return;
        const target=kind,ticket=generation,canvas=document.createElement('canvas');
        const scale=Math.min(1,1600/Math.max(video.videoWidth,video.videoHeight));
        canvas.width=Math.round(video.videoWidth*scale);canvas.height=Math.round(video.videoHeight*scale);
        canvas.getContext('2d').drawImage(video,0,0,canvas.width,canvas.height);
        snap.disabled=true;
        canvas.toBlob(blob=>{
            if(!active||ticket!==generation)return;
            if(!blob||blob.size>2097152){message.textContent='Capture too large or unavailable. Retake.';stop();return;}
            if(urls[target])URL.revokeObjectURL(urls[target]);
            captures[target]=blob;urls[target]=URL.createObjectURL(blob);
            const preview=panel.querySelector('[data-'+target+'-preview]');preview.src=urls[target];preview.hidden=false;
            stop();message.textContent='Capture saved temporarily. Retake if unclear.';
            submit.disabled=!(captures.card&&captures.selfie);
        },'image/jpeg',0.9);
    });
    panel.querySelector('[data-submit-evidence]').addEventListener('submit',e=>{
        e.preventDefault();if(!captures.card||!captures.selfie)return;
        const body=new FormData();body.append('card',captures.card,'card.jpg');body.append('selfie',captures.selfie,'selfie.jpg');body.append('acknowledgment','1');body.append('id_type',type.value);
        void run(async()=>{await api('/identity','POST',body);release();await reload();notice('Submitted for administrator review.');});
    });
}
return {renderIdentity};
})();
