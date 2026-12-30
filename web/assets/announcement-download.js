'use strict';
// W5UOK edit 2026-12-30: native speech-completed event; no jQuery or radio action.
(() => {const link=document.getElementById('tts-download'),note=document.getElementById('tts-download-note');if(!link)return;
 const reset=()=>{link.removeAttribute('href');link.removeAttribute('download');link.setAttribute('aria-disabled','true');link.tabIndex=-1;};reset();
 document.addEventListener('nodemin-wav-starting',()=>{reset();note.textContent='Generating WAV. Download becomes available after success.';});
 link.addEventListener('click',e=>{if(link.getAttribute('aria-disabled')==='true')e.preventDefault();});
 document.addEventListener('nodemin-wav-generated',e=>{const name=e.detail;if(typeof name!=='string'||!/^[A-Za-z0-9_-]{1,64}\.wav$/.test(name))return;link.href='announcement-manager.php?action=download_wav&filename='+encodeURIComponent(name);link.download=name;link.setAttribute('aria-disabled','false');link.tabIndex=0;note.textContent='Ready: '+name+'. Download file copies it from the Pi to your PC without playing or transmitting audio.';});
})();
