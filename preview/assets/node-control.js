'use strict';
// W5UOK edit 2026-12-29: explicit operator actions; no command retries, automatic links, or background graph polling.
(() => {
  const $=id=>document.getElementById(id),root=$('node-controls');if(!root||document.body.dataset.preview==='true')return;
  const node=document.body.dataset.node,operator=root.dataset.operator==='true',csrf=$('node-control-csrf').value;let busy=false;
  function say(message,error=false){const p=$('node-command-message');p.textContent=message;p.hidden=!message;p.classList.toggle('command-error',error);}
  function output(text){const p=$('node-command-output');p.textContent=typeof text==='string'?text:'';p.hidden=!p.textContent;}
  function target(){const n=$('remote-node').value.trim();if(!/^[0-9]{3,10}$/.test(n))throw Error('Enter a remote node number.');return n;}
  function panel(name){for(const key of ['dtmf','control','favorites','bubble'])$('node-'+key+'-panel').hidden=key!==name;}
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
  async function bubble(){
    const controller=new AbortController(),timeout=setTimeout(()=>controller.abort(),8000);let r;try{const response=await fetch('index.php?api=node&node='+encodeURIComponent(node),{credentials:'same-origin',cache:'no-store',signal:controller.signal});r=await response.json();if(!response.ok)throw Error(r.error||'Node status unavailable.');}finally{clearTimeout(timeout);}
    const normalized=window.NodeMinStatus?.normalize?window.NodeMinStatus.normalize(JSON.stringify(r),node):null;
    if(!r||r.node!==node||!Array.isArray(r.links)||!Number.isFinite(Date.parse(r.sampled_utc))||Date.now()-Date.parse(r.sampled_utc)>20000)throw Error('Current link data is unavailable.');
    const rows=(normalized?.rows||r.links).slice(0,50),ns='http://www.w3.org/2000/svg',svg=document.createElementNS(ns,'svg');svg.setAttribute('viewBox','0 0 700 500');svg.setAttribute('role','img');svg.setAttribute('aria-label','Direct links for local node '+node);
    function el(name,attrs,text){const e=document.createElementNS(ns,name);for(const [k,v]of Object.entries(attrs))e.setAttribute(k,String(v));if(text!==undefined)e.textContent=text;return e;}
    const points=rows.map((row,i)=>{const a=2*Math.PI*i/Math.max(rows.length,1)-Math.PI/2;return {row,x:350+260*Math.cos(a),y:250+190*Math.sin(a)};});
    for(const p of points)svg.append(el('line',{x1:350,y1:250,x2:p.x,y2:p.y,class:'node-chart-line'}));
    function dot(x,y,label,local){svg.append(el('circle',{cx:x,cy:y,r:local?40:29,class:local?'node-chart-local':'node-chart-peer'}));svg.append(el('text',{x,y:y+5,'text-anchor':'middle',class:'node-chart-text'},String(label).slice(0,24)));}
    for(const p of points)dot(p.x,p.y,p.row.number,false);dot(350,250,node,true);$('node-bubble-chart').replaceChildren(svg);say(rows.length+' direct links. Sampled '+new Date(r.sampled_utc).toLocaleTimeString()+'.');
  }
  root.querySelectorAll('[data-node-action]').forEach(button=>button.addEventListener('click',()=>task(async()=>{
    const action=button.dataset.nodeAction;output('');
    if(['connect','disconnect','monitor','local-monitor'].includes(action)){await command(action,{target:target(),permanent:$('permanent-link').checked?'1':'0'});return;}
    if(action==='lookup'){const r=await request('lookup',{target:target()}),e=r.entry;output(e.found===false?'Node '+e.number+' was not found in the local ASL3 directory.':[e.number,e.callsign,e.description,e.location].filter(Boolean).join('\n'));say('Lookup uses this server’s ASL3 directory.');return;}
    if(action==='stats'){const remote=$('remote-node').value.trim();if(remote){const n=target();window.open('https://www.allstarlink.org/stats/'+encodeURIComponent(n),'_blank','noopener,noreferrer');say('Opened public statistics for node '+n+'.');}else await command('control',{control:'stats'});return;}
    if(action==='dtmf'||action==='control'){requireOperator();panel(action);say('Select a command for local node '+node+'.');return;}
    if(action==='favorites'){panel('favorites');await favorites();say('Choose a favorite, or save the remote node entered above.');return;}
    if(action==='bubble'){panel('bubble');await bubble();}
  })));
  $('node-unlock')?.addEventListener('submit',event=>{event.preventDefault();const field=event.currentTarget.elements.current_password,password=field.value;field.value='';task(async()=>{const r=await request('authorize',{current_password:password},true);root.dataset.enabled='true';$('node-unlock').hidden=true;say(r.message);});});
  $('node-dtmf-form').addEventListener('submit',event=>{event.preventDefault();task(async()=>{await command('dtmf',{digits:$('node-dtmf').value.trim().toUpperCase()});$('node-dtmf').value='';});});
  $('node-control-form').addEventListener('submit',event=>{event.preventDefault();task(()=>command('control',{control:$('node-control-choice').value}));});
  $('node-favorite-form')?.addEventListener('submit',event=>{event.preventDefault();task(async()=>{requireOperator();const r=await request('favorite-save',{target:target(),label:$('node-favorite-label').value},true);await favorites();say(r.message);});});
  $('node-bubble-refresh').addEventListener('click',()=>task(bubble));
})();
