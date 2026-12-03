export async function api(path:string,method='GET',body?:object) {
  if(method!=='GET') {const csrf=await fetch('/sanctum/csrf-cookie',{credentials:'same-origin'});if(!csrf.ok)throw new Error('Unable to initialize secure session.');}
  const token=document.cookie.split('; ').find(x=>x.startsWith('XSRF-TOKEN='))?.slice(11);
  const response=await fetch('/api'+path,{method,credentials:'same-origin',headers:{Accept:'application/json','Content-Type':'application/json',...(token?{'X-XSRF-TOKEN':decodeURIComponent(token)}:{})},body:body?JSON.stringify(body):undefined});
  if(response.status===204)return null;
  const data=await response.json();
  if(!response.ok)throw new Error(data.message||'Unable to complete request.');
  return data;
}
