'use strict';
// W5UOK edit 2026-12-29: compact announcement layout and local recorder devices; no radio connection or transmission.
(() => {
  const byId=id=>document.getElementById(id),record=byId('voice-recorder'),panel=byId('announcement-manager');if(!record||!panel)return;
  const section=id=>byId(id)?.closest('.section'),speech=section('tts_text'),upload=section('mp3_upload'),schedule=section('mp3_select'),cron=section('cron_table');
  if(speech&&upload&&schedule&&cron){
    const left=document.createElement('div'),right=document.createElement('div');left.className=right.className='voice-column';
    panel.insertBefore(left,speech);panel.insertBefore(right,left.nextSibling);
    left.append(speech,record);right.append(upload,schedule);panel.append(cron);
    panel.classList.add('has-local-recorder');
  }
  const input=byId('radio-input'),output=byId('radio-output'),volume=byId('radio-volume'),access=byId('voice-device-access'),refresh=byId('voice-devices-refresh'),note=byId('voice-device-note');
  const read=(key,fallback='')=>{try{const v=localStorage.getItem('nodemin.radio.'+key);return typeof v==='string'&&v.length<=512&&!/[\x00-\x1f]/.test(v)?v:fallback;}catch(_){return fallback;}},save=(key,value)=>{try{localStorage.setItem('nodemin.radio.'+key,String(value));}catch(_){}};
  let preferredInput=read('input'),preferredOutput=read('output'),listing=false,closed=false;
  const canRoute=typeof HTMLMediaElement!=='undefined'&&typeof HTMLMediaElement.prototype.setSinkId==='function';
  const remembered=Number(read('volume','70'));volume.value=String(Number.isFinite(remembered)?Math.max(0,Math.min(100,remembered)):70);
  function options(select,devices,kind,preferred){
    const list=[],first=document.createElement('option');first.value='';first.textContent=kind==='audioinput'?'System default microphone':'System default speakers';list.push(first);
    const seen=new Set(['','default']);for(const d of devices.filter(d=>d.kind===kind).slice(0,128)){if(!d.deviceId||seen.has(d.deviceId))continue;seen.add(d.deviceId);const o=document.createElement('option');o.value=d.deviceId;o.textContent=(d.label||(kind==='audioinput'?'Microphone ':'Speakers ')+list.length).slice(0,180);list.push(o);}
    if(preferred&&!seen.has(preferred)){const o=document.createElement('option');o.value=preferred;o.textContent='Saved device unavailable — choose System default';o.disabled=true;list.push(o);}
    select.replaceChildren(...list);select.value=preferred;
  }
  options(input,[],'audioinput',preferredInput);options(output,[],'audiooutput',canRoute?preferredOutput:'');output.disabled=!canRoute;
  async function listDevices(){
    if(listing||closed||!navigator.mediaDevices?.enumerateDevices)return;listing=true;refresh.disabled=true;
    try{const devices=await navigator.mediaDevices.enumerateDevices();if(closed)return;options(input,devices,'audioinput',preferredInput);options(output,canRoute?devices:[],'audiooutput',canRoute?preferredOutput:'');output.disabled=!canRoute;note.textContent=canRoute?'Recording and review use these selected devices. Changes are saved in this browser.':'Playback uses your system default speakers in this browser. Select the output in Windows sound settings.';}
    catch(_){note.textContent='Cannot list audio devices. Use System default or allow microphone access.';}
    finally{listing=false;refresh.disabled=false;}
  }
  input.addEventListener('change',()=>{preferredInput=input.value;save('input',preferredInput);});
  output.addEventListener('change',()=>{preferredOutput=output.value;save('output',preferredOutput);});
  volume.addEventListener('input',()=>save('volume',volume.value));refresh.addEventListener('click',listDevices);
  access.addEventListener('click',async()=>{if(closed||!navigator.mediaDevices?.getUserMedia)return;access.disabled=true;let stream=null;try{stream=await navigator.mediaDevices.getUserMedia({video:false,audio:true});note.textContent='Audio device access allowed.';}catch(_){note.textContent='Microphone access was not allowed. Check browser permissions.';}finally{stream?.getTracks().forEach(t=>t.stop());access.disabled=false;}await listDevices();});
  navigator.mediaDevices?.addEventListener?.('devicechange',listDevices);window.addEventListener('pagehide',()=>{closed=true;});window.addEventListener('pageshow',event=>{if(event.persisted){closed=false;listDevices();}});listDevices();
})();
