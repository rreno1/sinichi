export class ApiError extends Error {
    constructor(message,status) { super(message); this.status=status; }
}
export function csrfToken(cookie) {
    const value=cookie.split(';').map(part=>part.trim()).find(part=>part.startsWith('XSRF-TOKEN='));
    return value ? decodeURIComponent(value.slice(11)) : '';
}
export async function api(path,method='GET',body) {
    if (!path.startsWith('/') || path.startsWith('//')) throw new Error('Invalid API path.');
    if (method!=='GET') {
        const csrf=await fetch('/sanctum/csrf-cookie',{credentials:'same-origin',cache:'no-store'});
        if (!csrf.ok) throw new ApiError('Unable to initialize secure session.',csrf.status);
    }
    const token=csrfToken(document.cookie);
    const multipart=body instanceof FormData;
    const response=await fetch('/api'+path,{method,credentials:'same-origin',cache:'no-store',headers:{Accept:'application/json',...(body&&!multipart?{'Content-Type':'application/json'}:{}),...(token?{'X-XSRF-TOKEN':token}:{})},body:multipart?body:body?JSON.stringify(body):undefined});
    if(response.status===204)return null;
    const data=await response.json().catch(()=>null);
    if(!response.ok)throw new ApiError(data?.message||'Unable to complete request.',response.status);
    if(data===null)throw new ApiError('Unexpected response.',response.status);
    return data;
}
