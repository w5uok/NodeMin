'use strict';
// W5UOK edit 2026-12-29: fresh, centered authorization for ordinary POST and JavaScript forms.
(() => {
 if(document.body.dataset.preview==='true')return;
 const forms=[...document.querySelectorAll('form[data-nm-authorize="nodemin"]')];if(!forms.length)return;
 const make=(tag,text)=>{const e=document.createElement(tag);if(text)e.textContent=text;return e;};
 const dialog=make('dialog');dialog.id='nm-authorization-dialog';dialog.className='nm-auth-dialog';dialog.setAttribute('aria-labelledby','nm-authorization-title');dialog.setAttribute('aria-describedby','nm-authorization-note');
 const prompt=make('form'),title=make('h2'),note=make('p','Password required: your NodeMin account password.'),label=make('label','NodeMin password'),input=make('input'),row=make('div'),cancel=make('button','Cancel'),confirm=make('button','Continue');
 title.id='nm-authorization-title';note.id='nm-authorization-note';note.className='notice';input.id='nm-authorization-password';input.type='password';input.autocomplete='current-password';input.maxLength=72;input.required=true;label.htmlFor=input.id;row.className='button-row';cancel.type='button';cancel.className='button secondary';confirm.type='submit';confirm.className='button primary';row.append(cancel,confirm);prompt.method='dialog';prompt.append(title,note,label,input,row);dialog.append(prompt);document.body.append(dialog);
 let pending=null;const approved=new WeakSet();
 function dismiss(){const old=pending;pending=null;input.value='';if(dialog.open)dialog.close();if(old)old.form.dataset.nmAuthorizing='';}
 cancel.addEventListener('click',dismiss);dialog.addEventListener('cancel',e=>{e.preventDefault();dismiss();});dialog.addEventListener('close',dismiss);
 for(const form of forms)form.addEventListener('submit',event=>{
  if(approved.has(form))return;event.preventDefault();event.stopImmediatePropagation();if(pending)return;
  const submitter=event.submitter||form.querySelector('button[type=submit],button:not([type])');const action=form.dataset.nmAuthorizeTitle||submitter?.textContent?.trim()||'Authorize change';pending={form,submitter};form.dataset.nmAuthorizing='true';input.value='';title.textContent=action;confirm.textContent=action;
  try{dialog.showModal();input.focus();}catch{dismiss();let error=form.querySelector('[data-nm-auth-error]');if(!error){error=make('p');error.dataset.nmAuthError='true';error.setAttribute('role','alert');form.append(error);}error.textContent='The password prompt could not open. Refresh NodeMin or use a current browser.';}
 },true);
 prompt.addEventListener('submit',event=>{
  event.preventDefault();if(!pending)return;if(!input.value){input.reportValidity();return;}
  const action=pending;pending=null;const field=make('input');field.type='hidden';field.name='current_password';field.value=input.value;input.value='';if(dialog.open)dialog.close();action.form.dataset.nmAuthorizing='';
  try{action.form.append(field);approved.add(action.form);if(action.submitter)action.form.requestSubmit(action.submitter);else action.form.requestSubmit();}finally{approved.delete(action.form);field.value='';field.remove();}
 });
 document.addEventListener('visibilitychange',()=>{if(document.hidden)dismiss();});window.addEventListener('pagehide',dismiss);
})();
