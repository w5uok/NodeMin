'use strict';
// W5UOK edit 2026-12-30: local, momentary password visibility; nothing is transmitted or saved.
(() => {
 const active=new Set();
 function hide(input,button){input.type='password';button.setAttribute('aria-pressed','false');active.delete(input);}
 function hideAll(){for(const input of [...active]){input.type='password';active.delete(input);}for(const b of document.querySelectorAll('.password-view-button'))b.setAttribute('aria-pressed','false');}
 for(const input of document.querySelectorAll('input[type="password"]')){
  if(input.dataset.passwordView)continue;input.dataset.passwordView='true';const wrap=document.createElement('span'),button=document.createElement('button');wrap.className='password-view-wrap';button.type='button';button.className='button secondary password-view-button';button.textContent='Hold to view';button.setAttribute('aria-label','Press and hold to show this password; release to hide');button.setAttribute('aria-pressed','false');if(input.id)button.setAttribute('aria-controls',input.id);
  input.before(wrap);wrap.append(input,button);
  const show=()=>{if(input.disabled)return;hideAll();input.type='text';button.setAttribute('aria-pressed','true');active.add(input);};
  button.addEventListener('pointerdown',e=>{if(e.button!==0)return;e.preventDefault();show();});
  for(const name of ['pointerup','pointercancel','pointerleave','lostpointercapture','blur'])button.addEventListener(name,()=>hide(input,button));
  button.addEventListener('keydown',e=>{if(e.code==='Space'||e.code==='Enter'){e.preventDefault();if(!e.repeat)show();}});button.addEventListener('keyup',e=>{if(e.code==='Space'||e.code==='Enter'){e.preventDefault();hide(input,button);}});
  button.addEventListener('click',e=>e.preventDefault());button.addEventListener('contextmenu',e=>e.preventDefault());input.form?.addEventListener('submit',hideAll);
 }
 for(const event of ['pointerup','pointercancel','keyup','blur','pagehide'])window.addEventListener(event,hideAll);document.addEventListener('visibilitychange',()=>{if(document.hidden)hideAll();});document.addEventListener('close',hideAll,true);
})();
