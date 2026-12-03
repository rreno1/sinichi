export const formData=form=>Object.fromEntries(new FormData(form));
export function mount(root,id){root.replaceChildren(document.getElementById(id).content.cloneNode(true));}
export function element(tag,text,classes=''){const node=document.createElement(tag);node.textContent=String(text??'');node.className=classes;return node;}
export const serviceLabel=value=>({telehealth:'Telehealth',after_hours:'After-hours visit'})[value]||'Care request';
export const payerLabel=value=>({philhealth:'PhilHealth',hmo:'Private HMO',government_employee_hmo:'Government employee HMO'})[value]||'Other coverage';
