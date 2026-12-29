'use strict';
// W5UOK edit 2026-12-29: explicit operator actions; no command retries, automatic links, or background graph polling.
(() => {
  const $=id=>document.getElementById(id),root=$('node-controls');if(!root||document.body.dataset.preview==='true')return;
  const node=document.body.dataset.node,operator=root.dataset.operator==='true',csrf=$('node-control-csrf').value;let busy=false;
  function say(message,error=false){const p=$('node-command-message');p.textContent=message;p.hidden=!message;p.classList.toggle('command-error',error);}
  function output(text){const p=$('node-command-output');p.textContent=typeof text==='string'?text:'';p.hidden=!p.textContent;}
  function target(){const n=$('remote-node').value.trim();if(!/^[0-9]{3,10}$/.test(n))throw Error('Enter a remote node number.');return n;}
  function panel(name){for(const key of ['dtmf','control','favorites']){const p=$('node-'+key+'-panel');if(p)p.hidden=key!==name;}}
  async function request(action,fields={},write=false){
    const controller=new AbortController(),timeout=setTimeout(()=>controller.abort(),15000);let response;
    try{const url=new URL('node-control.php',location.href),options={credentials:'same-origin',cache:'no-store',signal:controller.signal};if(write){options.method='POST';options.body=new URLSearchParams({csrf,node,operation:action,request_id:crypto.randomUUID().replaceAll('-',''),...fields});}else{url.search=new URLSearchParams({action,node,...fields});}response=await fetch(url,options);const d=await response.json();if(!response.ok||!d.ok)throw Error(d.error||'Node request failed.');return d;}
    catch(e){if(e.name==='AbortError')throw Error('Response not confirmed. Refresh node status before sending the command again.');throw e;}finally{clearTimeout(timeout);}
  }
  async function task(fn){if(busy)return;busy=true;root.setAttribute('aria-busy','true');root.querySelectorAll('button').forEach(b=>b.disabled=true);try{say('Working...');await fn();}catch(e){say(e.message||'Request failed.',true);}finally{busy=false;root.removeAttribute('aria-busy');root.querySelectorAll('button').forEach(b=>b.disabled=false);}}
  async function command(operation,fields={}){const r=await request(operation,fields,true);say(r.message);output(r.output);}
  // W5UOK edit 2026-12-29: select-and-connect favorites backed by this server's favorites.ini.
  async function favorites(){
    const r=await request('favorites'),list=$('node-favorites-list');list.replaceChildren();
    if(!r.favorites.length){list.textContent='No favorites saved. Add a node below.';return;}
    const label=document.createElement('label'),select=document.createElement('select'),placeholder=document.createElement('option');
    label.textContent='Saved favorite';select.id='node-favorite-select';placeholder.value='';placeholder.textContent='-- Select a favorite --';select.append(placeholder);
    r.favorites.forEach((f,index)=>{const option=document.createElement('option');option.value=String(index);option.textContent=f.number+' / '+f.label+' / '+(f.mode==='monitor'?'Monitor':f.mode==='local-monitor'?'Local Monitor':'Transceive')+(f.permanent?' / Permanent':'')+' / '+(f.scope==='general'?'All local nodes':'This local node');select.append(option);});
    const connect=document.createElement('button');connect.type='button';connect.className='button primary';connect.textContent='Connect favorite';
    const current=()=>{const f=select.value===''?null:r.favorites[Number(select.value)];if(!f)throw Error('Select a saved favorite first.');return f;};
    select.addEventListener('change',()=>{if(select.value==='')return;const f=current();$('remote-node').value=f.number;$('permanent-link').checked=!!f.permanent;
      connect.textContent=(f.mode==='monitor'?'Monitor':f.mode==='local-monitor'?'Local Monitor':'Connect')+' favorite';
      if(operator){$('node-favorite-number').value=f.number;$('node-favorite-label').value=f.label;$('node-favorite-scope').value=f.scope||'local';$('node-favorite-mode').value=f.mode||'connect';$('node-favorite-permanent').checked=!!f.permanent;}
      say('Selected '+f.number+'. Review the connection mode, then click '+connect.textContent+'.');});
    connect.addEventListener('click',()=>task(async()=>{const f=current();await command(f.mode||'connect',{target:f.number,permanent:f.permanent?'1':'0'});}));
    label.append(select);list.append(label,connect);
    if(operator){const remove=document.createElement('button');remove.type='button';remove.className='button secondary';remove.textContent='Remove selected favorite';remove.addEventListener('click',()=>task(async()=>{const f=current(),r=await request('favorite-delete',{target:f.number,scope:f.scope||'local'},true);await favorites();say(r.message);}));list.append(remove);}
  }
  // W5UOK edit 2026-12-29: full network map in a separate, resizable public chart window.
  function openBubbleChart(number){
    if(!/^[0-9]{3,10}$/.test(number))throw Error('Select a configured local node.');
    window.open('https://stats.allstarlink.org/getstatus.cgi?'+encodeURIComponent(number),'NodeMinBubble'+number,'popup=yes,width=1200,height=850,resizable=yes,scrollbars=yes,noopener,noreferrer');
    say('Bubble Chart opened in a separate window. If blocked, use the Bubble Chart link to open it in a new tab.');
  }
  root.querySelectorAll('[data-node-action]').forEach(button=>button.addEventListener('click',()=>task(async()=>{
    const action=button.dataset.nodeAction;output('');
    if(['connect','disconnect','monitor','local-monitor'].includes(action)){await command(action,{target:target(),permanent:$('permanent-link').checked?'1':'0'});return;}
    if(action==='lookup'){const r=await request('lookup',{target:target()}),e=r.entry;output(e.found===false?'Node '+e.number+' was not found in the local ASL3 directory.':[e.number,e.callsign,e.description,e.location].filter(Boolean).join('\n'));say('Lookup uses this server’s ASL3 directory.');return;}
    if(action==='stats'){const remote=$('remote-node').value.trim();if(remote){const n=target();window.open('https://www.allstarlink.org/stats/'+encodeURIComponent(n),'_blank','noopener,noreferrer');say('Opened public statistics for node '+n+'.');}else await command('control',{control:'stats'});return;}
    if(action==='dtmf'||action==='control'){panel(action);say('Select a command for local node '+node+'.');return;}
    if(action==='favorites'){panel('favorites');if(operator&&!$('node-favorite-number').value)$('node-favorite-number').value=$('remote-node').value.trim();await favorites();say('Choose a saved favorite or add one using the form below.');return;}
    if(action==='bubble')openBubbleChart(node);
  })));
  $('node-dtmf-form')?.addEventListener('submit',event=>{event.preventDefault();task(async()=>{await command('dtmf',{digits:$('node-dtmf').value.trim().toUpperCase()});$('node-dtmf').value='';});});
  $('node-control-form')?.addEventListener('submit',event=>{event.preventDefault();task(()=>command('control',{control:$('node-control-choice').value}));});
  $('node-favorite-form')?.addEventListener('submit',event=>{event.preventDefault();task(async()=>{const number=$('node-favorite-number').value.trim();if(!/^[0-9]{3,10}$/.test(number))throw Error('Enter a numeric favorite node.');const r=await request('favorite-save',{target:number,label:$('node-favorite-label').value,scope:$('node-favorite-scope').value,favorite_mode:$('node-favorite-mode').value,permanent:$('node-favorite-permanent').checked?'1':'0'},true);await favorites();say(r.message);});});
})();
