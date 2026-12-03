<?php
if (! isset($scriptNonce)) {
    http_response_code(404);
    exit;
}
?>
// shared/dom
const module_shared_dom = (() => {
const formData=form=>Object.fromEntries(new FormData(form));
function mount(root,id){root.replaceChildren(document.getElementById(id).content.cloneNode(true));}
function element(tag,text,classes=''){const node=document.createElement(tag);node.textContent=String(text??'');node.className=classes;return node;}
const serviceLabel=value=>({telehealth:'Telehealth',after_hours:'After-hours visit'})[value]||'Care request';
const payerLabel=value=>({philhealth:'PhilHealth',hmo:'Private HMO',government_employee_hmo:'Government employee HMO'})[value]||'Other coverage';
return {formData, mount, element, serviceLabel, payerLabel};
})();
