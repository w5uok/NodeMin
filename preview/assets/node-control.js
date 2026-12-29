'use strict';
// W5UOK edit 2026-12-29: explicit operator actions; no command retries, automatic links, or background graph polling.
(() => {
  const $=id=>document.getElementById(id),root=$('node-controls');if(!root||document.body.dataset.preview==='true')return;
  const node=document.body.dataset.node,operator=root.dataset.operator==='true',csrf=$('node-control-csrf').value;let busy=false;
  function say(message,error=false){const p=$('node-command-message');p.textContent=message;p.hidden=!message;p.classList.toggle('command-error',error);}
  function output(text){const p=$('node-command-output');p.textContent=typeof text==='string'?text:'';p.hidden=!p.textContent;}
  function target(){const n=$('remote-node').value.trim();if(!/^[0-9]{3,10}$/.test(n))throw Error('Enter a remote node number.');return n;}
  function panel(name){for(const key of ['dtmf','control','favorites'])$('node-'+key+'-panel').hidden=key!==name;}
  function requireOperator(){if(!operator)throw Error('Your account is not authorized for node commands.');if(root.dataset.enabled!=='true'){$('node-unlock').hidden=false;throw Error('Enable node controls with your current NodeMin password first.');}}
  async function request(action,fields={},write=false){
    const controller=new AbortController(),timeout=setTimeout(()=>controller.abort(),15000);let response;
    try{const url=new URL('node-control.php',location.href),options={credentials:'same-origin',cache:'no-store',signal:controller.signal};if(write){options.method='POST';options.body=new URLSearchParams({csrf,node,operation:action,request_id:crypto.randomUUID().replaceAll('-',''),...fields});}else{url.search=new URLSearchParams({action,node,...fields});}response=await fetch(url,options);const d=await response.json();if(!response.ok||!d.ok)throw Error(d.error||'Node request failed.');return d;}
    catch(e){if(e.name==='AbortError')throw Error('Response not confirmed. Refresh node status before sending the command again.');throw e;}finally{clearTimeout(timeout);}
  }
  async function task(fn){if(busy)return;busy=true;root.setAttribute('aria-busy','true');root.querySelectorAll('button').forEach(b=>b.disabled=true);try{say('Working...');await fn();}catch(e){say(e.message||'Request failed.',true);if(/Enable node controls again|operator session|Sign in to NodeMin/.test(e.message||'')){root.dataset.enabled='false';if($('node-unlock'))$('node-unlock').hidden=false;}}finally{busy=false;root.removeAttribute('aria-busy');root.querySelectorAll('button').forEach(b=>b.disabled=false);}}
  async function command(operation,fields={}){requireOperator();const r=await request(operation,fields,true);say(r.message);output(r.output);}
  async function favorites(){const r=await request('favorites'),list=$('node-favorites-list');list.replaceChildren();if(!r.favorites.length){list.textContent='No favorites saved for this local node.';return;}
    for(const f of r.favorites){const row=document.createElement('div'),select=document.createElement('button');row.className='node-favorite-row';select.type='button';select.className='button secondary';select.textContent=f.number+' / '+f.label;select.addEventListener('click',()=>{$('remote-node').value=f.number;say('Selected '+f.number+'. Choose a command to use it.');});row.append(select);if(operator){const remove=document.createElement('button');remove.type='button';remove.className='button secondary';remove.textContent='Remove';remove.addEventListener('click',()=>task(async()=>{requireOperator();const r=await request('favorite-delete',{target:f.number},true);await favorites();say(r.message);}));row.append(remove);}list.append(row);}}
  // W5UOK edit 2026-12-29: full network map in a separate, resizable public chart window.
  function openBubbleChart(number){
    if(!/^[0-9]{3,10}$/.test(number))throw Error('Select a configured local node.');
    window.open('https://stats.allstarlink.org/getstatus.cgi?'+encodeURIComponent(number),'NodeMinBubble'+number,'popup=yes,width=1200,height=850,resizable=yes,scrollbars=yes,noopener,noreferrer');
    say('Bubble Chart opened in a separate window. If blocked, use the Bubble Chart link to open it in a new tab.');
  }
  $('node-links-bubble')?.addEventListener('click',event=>{if(!event.ctrlKey&&!event.metaKey&&!event.shiftKey){event.preventDefault();openBubbleChart(node);}});
  root.querySelectorAll('[data-node-action]').forEach(button=>button.addEventListener('click',()=>task(async()=>{
    const action=button.dataset.nodeAction;output('');
    if(['connect','disconnect','monitor','local-monitor'].includes(action)){await command(action,{target:target(),permanent:$('permanent-link').checked?'1':'0'});return;}
    if(action==='lookup'){const r=await request('lookup',{target:target()}),e=r.entry;output(e.found===false?'Node '+e.number+' was not found in the local ASL3 directory.':[e.number,e.callsign,e.description,e.location].filter(Boolean).join('\n'));say('Lookup uses this server’s ASL3 directory.');return;}
    if(action==='stats'){const remote=$('remote-node').value.trim();if(remote){const n=target();window.open('https://www.allstarlink.org/stats/'+encodeURIComponent(n),'_blank','noopener,noreferrer');say('Opened public statistics for node '+n+'.');}else await command('control',{control:'stats'});return;}
    if(action==='dtmf'||action==='control'){requireOperator();panel(action);say('Select a command for local node '+node+'.');return;}
    if(action==='favorites'){panel('favorites');await favorites();say('Choose a favorite, or save the remote node entered above.');return;}
    if(action==='bubble')openBubbleChart(node);
  })));
  $('node-unlock')?.addEventListener('submit',event=>{event.preventDefault();const field=event.currentTarget.elements.current_password,password=field.value;field.value='';task(async()=>{const r=await request('authorize',{current_password:password},true);root.dataset.enabled='true';$('node-unlock').hidden=true;say(r.message);});});
  $('node-dtmf-form').addEventListener('submit',event=>{event.preventDefault();task(async()=>{await command('dtmf',{digits:$('node-dtmf').value.trim().toUpperCase()});$('node-dtmf').value='';});});
  $('node-control-form').addEventListener('submit',event=>{event.preventDefault();task(()=>command('control',{control:$('node-control-choice').value}));});
  $('node-favorite-form')?.addEventListener('submit',event=>{event.preventDefault();task(async()=>{requireOperator();const r=await request('favorite-save',{target:target(),label:$('node-favorite-label').value},true);await favorites();say(r.message);});});
})();
