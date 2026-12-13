const root=document.documentElement;root.classList.toggle('light',localStorage.getItem('nmc-theme')==='light');document.getElementById('theme')?.addEventListener('click',()=>{root.classList.toggle('light');localStorage.setItem('nmc-theme',root.classList.contains('light')?'light':'dark')});document.querySelectorAll('[data-col]').forEach(x=>x.addEventListener('change',()=>document.querySelectorAll('.col-'+x.dataset.col).forEach(c=>c.hidden=!x.checked)));

// Only checked workflow steps contribute fields to the submitted form.
document.querySelectorAll('[data-step-toggle]').forEach(toggle => {
  const fields = toggle.closest('[data-workflow-step]').querySelector('.step-options');
  const sync = () => { fields.disabled = !toggle.checked; };
  toggle.addEventListener('change', sync); sync();
});
const contractSelect=document.querySelector('[data-contract]');
const deviceTypeSelect=document.querySelector('[data-device-type]');
const templateSelect=document.querySelector('[data-template]');
if(contractSelect&&deviceTypeSelect&&templateSelect){
  const filterTemplates=()=>{
    const workType=contractSelect.selectedOptions[0]?.dataset.workType||'';
    const deviceType=deviceTypeSelect.value;
    for(const option of templateSelect.options){
      if(!option.value)continue;
      const valid=(!option.dataset.workType||option.dataset.workType===workType)&&(!option.dataset.deviceType||option.dataset.deviceType===deviceType);
      option.hidden=option.disabled=!valid;
    }
    if(templateSelect.selectedOptions[0]?.disabled)templateSelect.value='';
  };
  contractSelect.addEventListener('change',filterTemplates);deviceTypeSelect.addEventListener('change',filterTemplates);filterTemplates();
}
document.querySelectorAll('[data-entity-type]').forEach(select=>{
  const roles=select.closest('form').querySelectorAll('[data-role-scope]');
  const sync=()=>roles.forEach(role=>{
    const incompatible=select.value!=='unknown'&&role.dataset.roleScope!=='both'&&role.dataset.roleScope!==select.value;
    role.disabled=!role.checked&&(incompatible||role.dataset.roleInactive==='1');
    role.closest('label').classList.toggle('role-incompatible',incompatible);
  });
  select.addEventListener('change',sync);roles.forEach(role=>role.addEventListener('change',sync));sync();
});

// Compact UI: accessible native dialogs; no iframe and no external CDN.
function initCompact(scope=document){
 scope.querySelectorAll('[data-col]').forEach(x=>{const sync=()=>document.querySelectorAll('.col-'+x.dataset.col).forEach(c=>c.hidden=!x.checked);sync()});
 scope.querySelectorAll('[data-jalali]').forEach(input=>{
  if(input.dataset.calendarReady)return;input.dataset.calendarReady='1';input.autocomplete='off';input.placeholder='۱۴۰۵/۰۹/۰۱';
  const wrap=document.createElement('span');wrap.className='date-wrap';input.before(wrap);wrap.append(input);
  const btn=document.createElement('button');btn.type='button';btn.className='secondary';btn.textContent='▦';btn.title='انتخاب تاریخ شمسی';btn.setAttribute('aria-label','انتخاب تاریخ شمسی');wrap.append(btn);btn.addEventListener('click',()=>openCalendar(input));
 });
 scope.querySelectorAll('form.device-editor').forEach(form=>{
  const status=form.querySelector('[data-device-status]'),archive=form.querySelector('[data-archive-choice]');if(status&&archive){const check=archive.querySelector('input');const syncArchive=()=>{const completed=status.selectedOptions[0]?.dataset.semantic==='completed';archive.hidden=!completed;check.disabled=!completed;if(!completed)check.checked=false;};status.addEventListener('change',syncArchive);syncArchive();}
  const c=form.querySelector('[data-contract]'),d=form.querySelector('[data-device-type]'),t=form.querySelector('[data-template]');if(!c||!d||!t)return;
  const sync=()=>{for(const o of t.options){if(!o.value)continue;const valid=(!o.dataset.workType||o.dataset.workType===c.selectedOptions[0]?.dataset.workType)&&(!o.dataset.deviceType||o.dataset.deviceType===d.value);o.hidden=o.disabled=!valid;}if(t.selectedOptions[0]?.disabled)t.value='';};c.addEventListener('change',sync);d.addEventListener('change',sync);sync();
 });
}
async function openCalendar(input){
 const dialog=document.createElement('dialog');dialog.className='calendar-dialog';document.body.append(dialog);dialog.addEventListener('close',()=>dialog.remove());dialog.showModal();
 const names=['فروردین','اردیبهشت','خرداد','تیر','مرداد','شهریور','مهر','آبان','آذر','دی','بهمن','اسفند'];
 let y,m;const normalize=s=>s.replace(/[۰-۹٠-٩]/g,c=>'۰۱۲۳۴۵۶۷۸۹'.includes(c)?'۰۱۲۳۴۵۶۷۸۹'.indexOf(c):'٠١٢٣٤٥٦٧٨٩'.indexOf(c));const match=normalize(input.value).match(/^(\d{4})[/.\-](\d{1,2})[/.\-]\d{1,2}$/);if(match&&+match[1]>=1200&&+match[1]<=1600&&+match[2]>=1&&+match[2]<=12){y=+match[1];m=+match[2];}
 const button=(label,handler,cls='secondary')=>{const b=document.createElement('button');b.type='button';b.textContent=label;b.className=cls;b.addEventListener('click',handler);return b};
 const choose=v=>{input.value=v;input.dispatchEvent(new Event('change',{bubbles:true}));dialog.close()};
 async function draw(year,month){
  dialog.textContent='در حال دریافت تقویم…';try{const response=await fetch('/calendar/jalali'+(year&&month?'?year='+year+'&month='+month:''),{headers:{Accept:'application/json'}});if(!response.ok)throw Error();const data=await response.json();y=data.year;m=data.month;dialog.replaceChildren();
   const head=document.createElement('div');head.className='calendar-head';const title=document.createElement('strong');title.textContent=names[m-1]+' '+y.toLocaleString('fa-IR',{useGrouping:false});
   const shift=delta=>{let mm=m+delta,yy=y;if(mm<1){mm=12;yy--}if(mm>12){mm=1;yy++}if(yy>=1200&&yy<=1600)draw(yy,mm)};
   head.append(button('‹',()=>shift(-1)),title,button('›',()=>shift(1)));dialog.append(head);
   const jump=document.createElement('div');jump.className='actions';const yearInput=document.createElement('input');yearInput.type='number';yearInput.min='1200';yearInput.max='1600';yearInput.value=y;yearInput.style.width='95px';yearInput.setAttribute('aria-label','سال');const monthInput=document.createElement('select');monthInput.style.width='125px';monthInput.setAttribute('aria-label','ماه');names.forEach((n,i)=>{let o=new Option(n,i+1);monthInput.add(o)});monthInput.value=m;jump.append(yearInput,monthInput,button('برو',()=>{if(yearInput.checkValidity())draw(+yearInput.value,+monthInput.value)}));dialog.append(jump);
   const grid=document.createElement('div');grid.className='calendar-grid';for(const name of ['ش','ی','د','س','چ','پ','ج']){const span=document.createElement('span');span.textContent=name;grid.append(span)}for(let i=0;i<data.offset;i++)grid.append(document.createElement('span'));for(const day of data.days){const b=button(day.day.toLocaleString('fa-IR'),()=>choose(day.value),'');if(day.value===normalize(input.value))b.classList.add('selected');grid.append(b)}dialog.append(grid);const footer=document.createElement('div');footer.className='actions';footer.append(button('امروز',()=>choose(data.today)),button('پاک کردن',()=>choose('')),button('بستن',()=>dialog.close()));dialog.append(footer);
  }catch{dialog.textContent='دریافت تقویم ناموفق بود؛ تاریخ را دستی وارد کنید. ';dialog.append(button('بستن',()=>dialog.close()));}}
 await draw(y,m);
}
async function openRemoteForm(url){
 const dialog=document.createElement('dialog');dialog.className='modal-shell';document.body.append(dialog);dialog.addEventListener('close',()=>dialog.remove());dialog.showModal();dialog.textContent='در حال دریافت فرم…';
 try{const response=await fetch(url);if(!response.ok||response.redirected)throw Error();const doc=new DOMParser().parseFromString(await response.text(),'text/html');const source=doc.querySelector('form.device-editor');if(!source)throw Error();const form=document.importNode(source,true);dialog.replaceChildren();const top=document.createElement('div');top.className='modal-top';const title=document.createElement('h2');title.textContent=doc.querySelector('h1')?.textContent||'اطلاعات دستگاه';const close=document.createElement('button');close.type='button';close.className='secondary';close.textContent='بستن ×';close.addEventListener('click',()=>dialog.close());top.append(title,close);const error=document.createElement('div');error.className='modal-error';error.setAttribute('role','alert');dialog.append(top,error,form);initCompact(dialog);form.querySelector('[data-modal-cancel]')?.addEventListener('click',e=>{e.preventDefault();dialog.close()});
 form.addEventListener('submit',async e=>{if(e.defaultPrevented)return;e.preventDefault();const submit=form.querySelector('button:not([type=button])');if(submit)submit.disabled=true;error.textContent='';try{const res=await fetch(form.action,{method:'POST',body:new FormData(form),headers:{Accept:'application/json','X-Requested-With':'XMLHttpRequest'}});if(res.status===422){const j=await res.json();error.textContent=Object.values(j.errors||{}).flat().join('\n')||j.message;return}if(!res.ok)throw Error('ذخیره ناموفق بود ('+res.status+')');location.reload();}catch(e){error.textContent=e.message||'ارتباط برقرار نشد';}finally{if(submit)submit.disabled=false;}});
 }catch{dialog.textContent='دریافت فرم ناموفق بود. ';const a=document.createElement('a');a.href=url;a.textContent='باز کردن صفحه کامل';dialog.append(a);const b=document.createElement('button');b.type='button';b.textContent='بستن';b.addEventListener('click',()=>dialog.close());dialog.append(b);}
}
document.addEventListener('click',e=>{const a=e.target.closest('a[data-modal]');if(a&&typeof HTMLDialogElement!=='undefined'&&!e.ctrlKey&&!e.metaKey&&!e.shiftKey){e.preventDefault();openRemoteForm(a.href)}const b=e.target.closest('[data-dialog-open]');if(b){const d=document.getElementById(b.dataset.dialogOpen);d?.showModal()}const close=e.target.closest('[data-dialog-close]');if(close)close.closest('dialog')?.close();const tab=e.target.closest('[data-detail-tab]');if(tab){document.querySelectorAll('[data-detail-tab]').forEach(t=>t.setAttribute('aria-selected',String(t===tab)));document.querySelectorAll('[data-detail-pane]').forEach(p=>p.hidden=p.dataset.detailPane!==tab.dataset.detailTab)}});
initCompact();

// A fresh visit always starts at overview. Same-page form submissions preserve the active tab.
const detailTabs=[...document.querySelectorAll('[data-detail-tab]')];
if(detailTabs.length){const key='nmc-detail-return:'+location.pathname;try{const old=sessionStorage.getItem(key);sessionStorage.removeItem(key);if(old)detailTabs.find(t=>t.dataset.detailTab===old)?.click();}catch{}document.addEventListener('submit',e=>{if(e.defaultPrevented)return;const pane=e.target.closest('[data-detail-pane]');if(pane)try{sessionStorage.setItem(key,pane.dataset.detailPane)}catch{}},false);}
// Close only when both pointer-down and pointer-up occur outside the top dialog.
let outsideDialog=null;
function outsideBounds(d,e){const r=d.getBoundingClientRect();return e.clientX<r.left||e.clientX>r.right||e.clientY<r.top||e.clientY>r.bottom;}
document.addEventListener('pointerdown',e=>{outsideDialog=e.target instanceof HTMLDialogElement&&e.target.open&&outsideBounds(e.target,e)?e.target:null;});
document.addEventListener('click',e=>{const d=outsideDialog;outsideDialog=null;if(d&&e.target===d&&d.open&&outsideBounds(d,e)){d.close('cancel');}});
// Local project/contract dialogs retain inputs on validation errors.
document.querySelectorAll('dialog.modal-shell form').forEach(form=>{
 form.addEventListener('submit',async e=>{if(e.defaultPrevented)return;e.preventDefault();let error=form.querySelector('.modal-error');if(!error){error=document.createElement('div');error.className='modal-error';error.setAttribute('role','alert');form.prepend(error)}error.textContent='';const button=form.querySelector('button:not([type=button])');if(button)button.disabled=true;
 try{const res=await fetch(form.action,{method:'POST',body:new FormData(form),headers:{Accept:'application/json','X-Requested-With':'XMLHttpRequest'}});if(res.status===422){const data=await res.json();error.textContent=Object.values(data.errors||{}).flat().join('\n')||data.message;return;}if(!res.ok)throw Error('عملیات ناموفق بود ('+res.status+')');const pane=form.closest('[data-detail-pane]');if(pane)try{sessionStorage.setItem('nmc-detail-return:'+location.pathname,pane.dataset.detailPane)}catch{}location.reload();}catch(e){error.textContent=e.message;}finally{if(button)button.disabled=false;}
 });
});

const colChecks=[...document.querySelectorAll('[data-col]')];
if(colChecks.length){
 const key='nmc-v03-device-columns';
 try{const saved=JSON.parse(localStorage.getItem(key)||'null');if(Array.isArray(saved))colChecks.forEach(x=>{x.checked=saved.includes(x.dataset.col);document.querySelectorAll('.col-'+x.dataset.col).forEach(c=>c.hidden=!x.checked)});}catch{}
 const store=()=>{try{localStorage.setItem(key,JSON.stringify(colChecks.filter(x=>x.checked).map(x=>x.dataset.col)))}catch{}};
 colChecks.forEach(x=>x.addEventListener('change',store));document.querySelector('[data-columns-reset]')?.addEventListener('click',()=>{colChecks.forEach(x=>{x.checked=x.dataset.default==='1';x.dispatchEvent(new Event('change'))});store()});
}

// Themed confirmations for both static and dynamically loaded forms.
const confirmedForms=new WeakSet();
const pendingConfirmations=new WeakSet();
function askConfirmation(message){
 return new Promise(resolve=>{
  const dialog=document.createElement('dialog');dialog.className='confirm-dialog';dialog.setAttribute('aria-label','تأیید عملیات');
  const heading=document.createElement('h2');heading.textContent='تأیید عملیات';
  const text=document.createElement('p');text.textContent=message;
  const actions=document.createElement('div');actions.className='actions confirm-actions';
  const cancel=document.createElement('button');cancel.type='button';cancel.className='secondary';cancel.textContent='انصراف';cancel.autofocus=true;
  const ok=document.createElement('button');ok.type='button';ok.textContent='تأیید';ok.className=/حذف|غیرفعال/.test(message)?'danger confirm-danger':'';
  cancel.addEventListener('click',()=>dialog.close('cancel'));ok.addEventListener('click',()=>dialog.close('yes'));
  dialog.addEventListener('close',()=>{const accepted=dialog.returnValue==='yes';dialog.remove();resolve(accepted)},{once:true});
  actions.append(cancel,ok);dialog.append(heading,text,actions);document.body.append(dialog);dialog.showModal();cancel.focus();
 });
}
document.addEventListener('submit',async e=>{
 const form=e.target;if(!(form instanceof HTMLFormElement)||!form.dataset.confirm)return;
 if(confirmedForms.has(form)){confirmedForms.delete(form);return;}
 e.preventDefault();e.stopImmediatePropagation();if(pendingConfirmations.has(form))return;const submitter=e.submitter;pendingConfirmations.add(form);
 try{if(await askConfirmation(form.dataset.confirm)){confirmedForms.add(form);try{if(submitter)form.requestSubmit(submitter);else form.requestSubmit();}finally{confirmedForms.delete(form);}}}finally{pendingConfirmations.delete(form);}
},true);

// Insert at the chosen gap, using the existing themed modal.
document.addEventListener('click',e=>{const b=e.target.closest('[data-stage-slot]');if(!b)return;const d=document.getElementById('stage-add-dialog');if(!d)return;d.querySelector('[name=slot]').value=b.dataset.stageSlot;d.showModal();});

// Close account menu when leaving it or pressing Escape.
const accountMenu=document.querySelector('.account-menu');
if(accountMenu){document.addEventListener('click',e=>{if(accountMenu.open&&!accountMenu.contains(e.target))accountMenu.open=false;});document.addEventListener('keydown',e=>{if(e.key==='Escape'&&accountMenu.open){accountMenu.open=false;accountMenu.querySelector('summary')?.focus();}});}
