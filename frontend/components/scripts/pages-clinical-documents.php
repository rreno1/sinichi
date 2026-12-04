<?php
if (! isset($scriptNonce)) {
    http_response_code(404);
    exit;
}
?>
// clinical-documents
const module_pages_clinical_documents = (() => {
const {api} = module_shared_api;
const {mount,element,formData} = module_shared_dom;

const labels={generic_name:'Generic name',strength:'Strength',form:'Dosage form',dose:'Dose',route:'Route',frequency:'Frequency',duration:'Duration',quantity:'Quantity',instructions:'Instructions',destination:'Receiving facility',reason:'Reason',urgency:'Urgency'};
function line(parent,label,value){if(value==null||value==='')return;parent.append(element('p',label+': '+value,'text-sm whitespace-pre-wrap break-words'));}
function documentCard(doc){
    const li=element('li','','rounded-lg border border-slate-200 p-3 space-y-1');
    li.append(element('strong',(doc.kind==='prescription'?'Prescription preview':'Referral preview')+' #'+doc.id),element('p',doc.voided?'VOIDED — do not use':'SYNTHETIC — NOT VALID FOR MEDICAL USE','text-xs font-semibold text-amber-900'));
    line(li,'Physician',doc.issuer_snapshot?.name);line(li,'Registration',doc.issuer_snapshot?.license);line(li,'Patient',doc.patient_snapshot?.name);line(li,'Attested',new Date(doc.attested_at).toLocaleString());
    if(doc.kind==='prescription'){
        for(const item of doc.payload.items){const section=element('div','','mt-2 border-t border-slate-200 pt-2');for(const [k,v] of Object.entries(item))line(section,labels[k]||k,v);li.append(section);}
    }else for(const [k,v] of Object.entries(doc.payload))line(li,labels[k]||k,v);
    if(doc.voided)line(li,'Void reason',doc.void_reason);
    return li;
}
async function renderPatientDocuments(panel,id){
    const data=await api('/encounters/'+id+'/documents');
    if(!panel.isConnected)return;
    panel.replaceChildren(element('h3','Clinical document previews','font-semibold'),element('p','Not valid for medical use.','text-xs text-amber-900'));
    const list=element('ul','','space-y-3');
    for(const doc of data.documents){
        const card=documentCard(doc);
        if(!doc.voided){
            const link=element('a','View PDF in a new tab','mt-2 inline-flex min-h-11 items-center rounded-xl bg-teal-50 px-3 text-sm font-semibold text-teal-800');
            link.href=API_ORIGIN+'/api/encounters/'+encodeURIComponent(id)+'/documents/'+encodeURIComponent(doc.id)+'/pdf';
            link.target='_blank';
            link.rel='noopener noreferrer';
            card.append(link);
        }
        list.append(card);
    }
    if(!data.documents.length)list.append(element('li','No document previews yet.','text-sm text-slate-500'));
    panel.append(list);
    for(const a of data.summary_amendments)panel.append(element('p','Summary correction · '+new Date(a.attested_at).toLocaleString()+': '+a.correction,'text-sm whitespace-pre-wrap break-words'));
}
async function renderDoctorDocuments(panel,id){
    const path='/doctor/encounters/'+id, initial=await api(path+'/documents');
    if(!panel.isConnected||panel.dataset.encounter!==String(id))return;
    mount(panel,'clinical-documents-template');panel.hidden=false;
    const form=panel.querySelector('[data-document-form]'),amend=panel.querySelector('[data-amendment-form]'),status=panel.querySelector('[data-document-status]'),items=panel.querySelector('[data-medication-items]'),meds=panel.querySelector('[data-medication-fields]'),referral=panel.querySelector('[data-referral-fields]');
    let data=initial,busy=false;
    const valid=()=>panel.isConnected&&form.isConnected&&panel.dataset.encounter===String(id);
    function addItem(){
        if(items.children.length>=10)return;
        const node=document.getElementById('medication-item-template').content.cloneNode(true),field=node.querySelector('fieldset');
        field.querySelector('[data-remove-medication]').addEventListener('click',()=>{if(items.children.length>1)field.remove();});
        items.append(node);sync();
    }
    function sync(){
        const rx=form.elements.kind.value==='prescription';meds.hidden=!rx;referral.hidden=rx;
        for(const node of meds.querySelectorAll('input,textarea,button'))node.disabled=!rx;
        for(const node of referral.querySelectorAll('input,textarea,select')){node.disabled=rx;node.required=!rx;}
        form.elements.non_controlled_confirmed.required=rx;
    }
    function show(){
        const list=panel.querySelector('[data-document-list]'),amendments=panel.querySelector('[data-amendment-list]');
        list.replaceChildren();amendments.replaceChildren();
        for(const doc of data.documents){
            const row=documentCard(doc);
            if(!doc.voided){
                const vf=document.createElement('form');vf.className='mt-3 space-y-2';
                for(const [name,type,placeholder] of [['reason','text','Reason for voiding'],['password','password','Confirm password']]){
                    const label=element('label',placeholder),input=document.createElement('input');input.name=name;input.type=type;input.required=true;input.maxLength=name==='reason'?1000:255;input.autocomplete=name==='password'?'current-password':'off';label.append(input);vf.append(label);
                }
                vf.append(element('button','Void preview','secondary'));
                vf.addEventListener('submit',e=>{e.preventDefault();if(!window.confirm('Void this preview? The original remains in the record.'))return;const d=formData(vf);vf.elements.password.value='';void submit(async()=>{await api(path+'/documents/'+doc.id+'/void','POST',{...d,confirmed:true});});});
                row.append(vf);
            }
            list.append(row);
        }
        for(const a of data.amendments){const li=element('li','','rounded-lg border border-slate-200 p-3');line(li,'Field',a.field);line(li,'Correction',a.correction);line(li,'Reason',a.reason);line(li,'Attested',new Date(a.attested_at).toLocaleString());amendments.append(li);}
    }
    async function submit(action){
        if(busy||!valid())return;busy=true;status.textContent='Saving…';
        try{await action();if(!valid())return;data=await api(path+'/documents');if(valid()){show();status.textContent='Saved securely. Synthetic preview only.';}}
        catch(e){if(valid())status.textContent=e.message||'Unable to save.';}
        finally{busy=false;}
    }
    let docKey=crypto.randomUUID(),amendKey=crypto.randomUUID();
    form.addEventListener('input',e=>{if(e.target.name!=='password'&&e.target.name!=='confirmed')docKey=crypto.randomUUID();});
    amend.addEventListener('input',e=>{if(e.target.name!=='password'&&e.target.name!=='confirmed')amendKey=crypto.randomUUID();});
    form.elements.kind.addEventListener('change',sync);panel.querySelector('[data-add-medication]').addEventListener('click',()=>{docKey=crypto.randomUUID();addItem();});
    form.addEventListener('submit',e=>{
        e.preventDefault();const d=formData(form),kind=d.kind;
        const payload=kind==='prescription'?{items:[...items.children].map(field=>Object.fromEntries([...field.querySelectorAll('input,textarea')].map(node=>[node.name,node.value]))),non_controlled_confirmed:form.elements.non_controlled_confirmed.checked}:{destination:d.destination,reason:d.reason,urgency:d.urgency,instructions:d.instructions};
        form.elements.password.value='';
        void submit(async()=>{await api(path+'/documents','POST',{kind,...payload,request_key:docKey,note_version:data.note_version,password:d.password,confirmed:d.confirmed==='on'});if(valid()){form.reset();items.replaceChildren();addItem();docKey=crypto.randomUUID();sync();}});
    });
    amend.addEventListener('submit',e=>{e.preventDefault();const d=formData(amend);amend.elements.password.value='';void submit(async()=>{await api(path+'/amendments','POST',{...d,confirmed:d.confirmed==='on',request_key:amendKey,note_version:data.note_version});if(valid()){amend.reset();amendKey=crypto.randomUUID();}});});
    addItem();sync();show();
}
async function renderCompletedHistory(panel){
    mount(panel,'completed-history-template');
    const list=panel.querySelector('[data-history-list]'),detail=panel.querySelector('[data-history-detail]'),prev=panel.querySelector('[data-history-prev]'),next=panel.querySelector('[data-history-next]');
    let page=1,loading=false;
    async function load(target=page){
        if(loading||!panel.isConnected)return;loading=true;
        try{
            const data=await api('/doctor/completed-encounters?page='+target);
            if(!panel.isConnected)return;
            page=data.current_page;prev.disabled=page<=1;next.disabled=page>=data.last_page;list.replaceChildren();
            for(const item of data.data){
                const row=element('li','','rounded-lg border border-slate-200 p-3'),button=element('button','Review consultation #'+item.id,'secondary');
                button.addEventListener('click',()=>void (async()=>{detail.dataset.encounter=String(item.id);detail.replaceChildren();detail.hidden=false;try{const result=await api('/doctor/encounters/'+item.id+'/clinical');if(detail.dataset.encounter!==String(item.id)||!detail.isConnected)return;const notes=element('div','','mb-4 space-y-1');notes.append(element('h3','Original attested record','font-semibold'));for(const key of ['subjective','objective','assessment','plan','patient_summary'])line(notes,key,result.note?.[key]);const docs=document.createElement('section');docs.dataset.encounter=String(item.id);detail.append(notes,docs);await renderDoctorDocuments(docs,item.id);}catch(e){if(detail.isConnected&&detail.dataset.encounter===String(item.id))detail.replaceChildren(element('p',e.message,'text-sm'));}})());row.append(button);list.append(row);
            }
            if(!data.data.length)list.append(element('li','No completed consultations.','text-sm text-slate-500'));
        }catch(e){if(list.isConnected)list.replaceChildren(element('li',e.message,'text-sm'));}
        finally{loading=false;}
    }
    prev.addEventListener('click',()=>void load(page-1));next.addEventListener('click',()=>void load(page+1));panel.querySelector('[data-history-refresh]').addEventListener('click',()=>void load());
    await load();
}
return {documentCard, renderPatientDocuments, renderDoctorDocuments, renderCompletedHistory};
})();
