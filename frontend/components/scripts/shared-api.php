<?php
if (! isset($scriptNonce)) {
    http_response_code(404);
    exit;
}
?>
// shared/api
const module_shared_api = (() => {
class ApiError extends Error {
    constructor(message,status) { super(message); this.status=status; }
}
function csrfToken(cookie) {
    const value=cookie.split(';').map(part=>part.trim()).find(part=>part.startsWith('XSRF-TOKEN='));
    try{return value ? decodeURIComponent(value.slice(11)) : '';}catch{return '';}
}
let initializing=null,refreshRequired=false;
async function ensureCsrf(){
    if(!refreshRequired&&csrfToken(document.cookie))return;
    if(!initializing){
        initializing=(async()=>{
            const response=await fetch(API_ORIGIN+'/sanctum/csrf-cookie',{credentials:'include',cache:'no-store',redirect:'error',signal:AbortSignal.timeout(10000)});
            if(!response.ok)throw new ApiError('Unable to initialize secure session.',response.status);
            if(!csrfToken(document.cookie))throw new ApiError('Secure session cookie unavailable.',419);
            refreshRequired=false;
        })().finally(()=>{initializing=null;});
    }
    await initializing;
}
async function api(path,method='GET',body) {
    if(typeof path!=='string'||!path.startsWith('/')||path.startsWith('//')||path.includes('\\')||path.includes('#')||!new URL('/api'+path,'https://sinichi.invalid').pathname.startsWith('/api/'))throw new Error('Invalid API path.');
    method=method.toUpperCase();
    if(method!=='GET'&&method!=='HEAD')await ensureCsrf();
    const token=csrfToken(document.cookie);
    const multipart=body instanceof FormData;
    const response=await fetch(API_ORIGIN+'/api'+path,{method,credentials:'include',cache:'no-store',redirect:'error',signal:AbortSignal.timeout(15000),headers:{Accept:'application/json',...(body&&!multipart?{'Content-Type':'application/json'}:{}),...(token?{'X-XSRF-TOKEN':token}:{})},body:multipart?body:body?JSON.stringify(body):undefined});
    // Never replay a financial or clinical mutation automatically.
    if(response.status===419){refreshRequired=true;throw new ApiError('Secure session expired. Retry the action.',419);}
    if(response.status===204)return null;
    const data=await response.json().catch(()=>null);
    if(!response.ok)throw new ApiError(data?.message||'Unable to complete request.',response.status);
    if(data===null)throw new ApiError('Unexpected response.',response.status);
    return data;
}
return {ApiError, csrfToken, api};
})();
