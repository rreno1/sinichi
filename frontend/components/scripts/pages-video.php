<?php
if (! isset($scriptNonce)) {
    http_response_code(404);
    exit;
}
?>
// video
const module_pages_video = (() => {
const {api} = module_shared_api;
const {mount} = module_shared_dom;
function renderVideoRoom(panel,id,role){
    mount(panel,'video-room-template');panel.hidden=false;
    const path='/video/'+id, status=panel.querySelector('[data-call-status]'),local=panel.querySelector('[data-local]'),remote=panel.querySelector('[data-remote]');
    const join=panel.querySelector('[data-join-call]'),mic=panel.querySelector('[data-mic]'),camera=panel.querySelector('[data-camera-toggle]'),restart=panel.querySelector('[data-restart-call]'),end=panel.querySelector('[data-end-call]'),complete=panel.querySelector('[data-complete-call]');
    let endedSeen=false;let token=null,stream=null,peer=null,generation=0,ice=null,timer=null,stopped=false,joining=false,polling=false,signal=null,restartRequested=false,failures=0,ending=false,joined=false;
    const valid=()=>!stopped&&panel.isConnected&&status.isConnected&&panel.dataset.encounter===String(id);
    function mediaControls(enabled){mic.disabled=!enabled;camera.disabled=!enabled;restart.disabled=!enabled;end.disabled=!enabled;}
    function closePeer(){if(peer){peer.ontrack=null;peer.onconnectionstatechange=null;peer.close();peer=null;}remote.srcObject=null;}
    function clearMedia(){
        clearTimeout(timer);timer=null;closePeer();stream?.getTracks().forEach(t=>t.stop());stream=null;local.srcObject=null;token=null;signal=null;joined=false;mediaControls(false);
    }
    function dispose(){stopped=true;clearMedia();observer.disconnect();window.removeEventListener('pagehide',dispose);}
    const observer=new MutationObserver(()=>{if(!valid())dispose();});
    observer.observe(document.getElementById('content')||panel.parentNode,{childList:true,subtree:true});window.addEventListener('pagehide',dispose,{once:true});
    function stop(message,ended=false){if(ended)endedSeen=true;clearMedia();join.disabled=ended;join.hidden=ended;status.textContent=message;complete.hidden=!(ended&&role==='doctor');}
    function createPeer(){
        closePeer();const p=new RTCPeerConnection(ice);peer=p;
        for(const track of stream.getTracks())p.addTrack(track,stream);
        p.ontrack=e=>{if(valid()&&peer===p)remote.srcObject=e.streams[0]||new MediaStream([e.track]);};
        p.onconnectionstatechange=()=>{
            if(!valid()||peer!==p)return;
            if(p.connectionState==='connected')status.textContent='Media connected. Confirming connection…';
            else if(['failed','disconnected'].includes(p.connectionState))status.textContent='Connection interrupted. Try reconnecting.';
        };
        return p;
    }
    async function gather(p){
        if(p.iceGatheringState==='complete')return;
        await new Promise((resolve,reject)=>{
            const timeout=setTimeout(()=>{p.removeEventListener('icegatheringstatechange',change);reject(new Error('Network candidate gathering timed out. Reconnect.'));},12000);
            function change(){if(p.iceGatheringState==='complete'){clearTimeout(timeout);p.removeEventListener('icegatheringstatechange',change);resolve();}}
            p.addEventListener('icegatheringstatechange',change);
            change();
        });
    }
    async function process(data){
        if(!valid()||!joined||ending)return;
        if(data.state==='ended'){stop('Call ended. No payment collected.',true);return;}
        if(data.generation!==generation){generation=data.generation;signal=null;closePeer();}
        if(!data.peer_ready){if(peer?.connectionState!=='connected')status.textContent='Waiting for the other participant…';return;}
        if(!peer)createPeer();
        const p=peer;
        if(role==='patient'&&!p.localDescription){
            await p.setLocalDescription(await p.createOffer());await gather(p);
            if(valid()&&joined&&peer===p)signal=p.localDescription.sdp;
        }else if(role==='doctor'&&data.offer&&!p.remoteDescription){
            await p.setRemoteDescription({type:'offer',sdp:data.offer});
            await p.setLocalDescription(await p.createAnswer());await gather(p);
            if(valid()&&joined&&peer===p)signal=p.localDescription.sdp;
        }else if(role==='patient'&&data.answer&&p.localDescription&&!p.remoteDescription){
            await p.setRemoteDescription({type:'answer',sdp:data.answer});
        }
        if(valid()&&joined&&peer===p)status.textContent=data.state==='connected'&&p.connectionState==='connected'?'Connected — private call':p.connectionState==='failed'||p.connectionState==='disconnected'?'Connection interrupted. Use reconnect.':'Establishing secure media connection…';
    }
    function schedule(){if(valid()&&joined&&!ending){clearTimeout(timer);timer=setTimeout(()=>void tick(),3000);}}
    async function tick(){
        if(!valid()||!joined||polling||ending)return;polling=true;
        const sent=signal,reset=restartRequested;
        try{
            const data=await api(path+'/sync','POST',{token,generation,connected:peer?.connectionState==='connected',sdp:reset?null:sent,restart:reset});
            if(!valid()||!joined||ending)return;
            failures=0;if(sent===signal)signal=null;if(reset)restartRequested=false;
            await process(data);
        }catch(e){
            if(!valid()||!joined||ending)return;
            if([401,403,404,419].includes(e.status)){stop('Call access expired or is unavailable.');return;}
            failures++;
            status.textContent=e.status===409?'Call state changed. Reconnect to retry.':'Connection issue. Retrying…';
            if(failures>=3){stop('Call disconnected. Media stopped. Retry joining.');return;}
            if(!e.status||e.status===409)restartRequested=true;
        }finally{polling=false;schedule();}
    }
    join.addEventListener('click',()=>void (async()=>{
        if(joining||joined||!valid())return;
        joining=true;join.disabled=true;status.textContent='Requesting camera and microphone…';
        try{
            if(!window.isSecureContext||!navigator.mediaDevices?.getUserMedia||!window.RTCPeerConnection)throw new Error('A secure browser context with camera and microphone is required.');
            token=Array.from(crypto.getRandomValues(new Uint8Array(32)),v=>v.toString(16).padStart(2,'0')).join('');
            const acquired=await navigator.mediaDevices.getUserMedia({audio:true,video:{width:{ideal:640},height:{ideal:480},frameRate:{ideal:20,max:30}}});
            if(!valid()){acquired.getTracks().forEach(t=>t.stop());return;}
            stream=acquired;local.srcObject=stream;
            const data=await api(path+'/join','POST',{token});
            if(!valid()){clearMedia();return;}
            if(data.state==='ended'){stop('Call already ended.',true);return;}
            ice=data.ice;generation=data.generation;joined=true;failures=0;ending=false;restartRequested=false;
            join.hidden=true;mediaControls(true);mic.textContent='Mute mic';camera.textContent='Turn camera off';
            await process(data);schedule();
        }catch(e){if(valid())stop(e.message||'Unable to join call. Check permissions and retry.');}
        finally{joining=false;if(valid()&&!joined)join.disabled=false;}
    })());
    mic.addEventListener('click',()=>{const tracks=stream?.getAudioTracks()||[];if(!tracks.length)return;const enable=!tracks[0].enabled;tracks.forEach(t=>t.enabled=enable);mic.textContent=enable?'Mute mic':'Unmute mic';});
    camera.addEventListener('click',()=>{const tracks=stream?.getVideoTracks()||[];if(!tracks.length)return;const enable=!tracks[0].enabled;tracks.forEach(t=>t.enabled=enable);camera.textContent=enable?'Turn camera off':'Turn camera on';});
    restart.addEventListener('click',()=>{if(joined){closePeer();signal=null;restartRequested=true;status.textContent='Reconnecting…';if(!polling){clearTimeout(timer);void tick();}}});
    end.addEventListener('click',()=>void (async()=>{
        if(!joined||ending||!window.confirm('End this video call for both participants?'))return;
        ending=true;clearTimeout(timer);const currentToken=token;
        // Stop capture immediately, even if the end request fails.
        clearMedia();
        try{await api(path+'/end','POST',{token:currentToken});if(valid())stop('Call ended. No payment collected.',true);}
        catch(e){if(valid())stop('Local media stopped. Server could not confirm the end; the room will expire automatically.');}
        finally{ending=false;}
    })());
    complete.addEventListener('click',()=>void (async()=>{
        if(!window.confirm('Complete the synthetic encounter? An attested clinical record and ended call are required.'))return;
        complete.disabled=true;
        try{await api(path+'/complete','POST',{confirmed:true});if(valid())status.textContent='Demo encounter completed. No payment collected.';}
        catch(e){if(valid()){status.textContent=e.message;complete.disabled=false;}}
    })());
    return {ended(){if(valid()&&!endedSeen)stop('Call ended. Complete clinical documentation if needed.',true);}};
}
return {renderVideoRoom};
})();
