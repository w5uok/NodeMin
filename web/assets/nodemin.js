'use strict';
// W5UOK edit 2026-12-29: standalone ASL3 snapshots; no Supermon requests.
(() => {
  const text=value=>typeof value==='string'||typeof value==='number'?String(value).replace(/[\u0000-\u001f]/g,' ').slice(0,240):'';
  // W5UOK edit 2026-12-29: show actual SawStat receive activity and local COS/PTT states.
  function received(row){const s=row.last_key_seconds,n=typeof s==='number'&&Number.isFinite(s)&&s>=0?Math.floor(s):null,t=n===null?'':[Math.floor(n/3600),Math.floor(n%3600/60),n%60].map(v=>String(v).padStart(2,'0')).join(':');if(row.active===true)return 'Receiving'+(t?' / '+t:'');if(s===-1)return 'Never';return t?t+' ago':'Unknown';}
  function radioState(rx,tx){return rx===true&&tx===true?'COS + PTT-Keyed':tx===true?'PTT-Keyed':rx===true?'COS-Keyed':rx===false&&tx===false?'Idle':'Unknown';}
  function normalize(raw,node){
    if(typeof raw!=='string'||raw.length>262144||!/^[0-9]{3,10}$/.test(node))throw Error('Invalid report');
    const d=JSON.parse(raw);if(!d||d.node!==node||!Array.isArray(d.links)||!d.sampled_utc)throw Error('Unknown report format');
    return {rx:typeof d.rx==='boolean'?d.rx:null,tx:typeof d.tx==='boolean'?d.tx:null,capped:d.capped||d.links.length>50,sampled:d.sampled_utc,age:typeof d.age_seconds==="number"?d.age_seconds:0,
      rows:d.links.slice(0,50).map(row=>({number:text(row.number),name:text(row.name),active:typeof row.active==='boolean'?row.active:null,received:received(row),link:text(row.link_state)||'Unknown',direction:text(row.direction),elapsed:text(row.elapsed),mode:text(row.mode)||'Unknown'})),network:Array.isArray(d.linked_nodes)?d.linked_nodes.slice(0,200).map(row=>({number:text(row.number),name:text(row.name),mode:text(row.mode)})):[]};
  }
  const model=Object.freeze({text,normalize,received,radioState});if(typeof module!=='undefined'&&module.exports)module.exports=model;if(typeof document==='undefined')return;
  const byId=id=>document.getElementById(id),preview=document.body.dataset.preview==='true';
  function set(id,value){const el=byId(id);if(el)el.textContent=value;}
  function message(value){const el=byId('dashboard-message');if(el){el.textContent=value;el.hidden=!value;}}
  function theme(value){if(!['light','dark'].includes(value))value='dark';document.documentElement.dataset.theme=value;try{localStorage.setItem('nodemin.theme',value);}catch(_){}}
  try{theme(localStorage.getItem('nodemin.theme')||'dark');}catch(_){theme('dark');}
  byId('theme-toggle')?.addEventListener('click',()=>theme(document.documentElement.dataset.theme==='dark'?'light':'dark'));
  document.querySelectorAll('[data-set-theme]').forEach(button=>button.addEventListener('click',()=>theme(button.dataset.setTheme)));
  const live=byId('live-toggle'),node=document.body.dataset.node||'';let timer=null,request=null,generation=0,failures=0,locked=false;
  function badge(label,kind='neutral'){const el=byId('feed-badge');if(el){el.textContent=label;el.className='badge '+kind;}}
  function cell(tr,value){const el=document.createElement('td');el.textContent=value;tr.append(el);return el;}
  function unavailable(reason){
    set('rx-state','Unknown');set('tx-state','Unknown');set('link-count','\u2014');set('node-state','Current node state is unknown');set('node-local-status','Unknown');set('feed-detail',reason);
    const local=byId('node-local-row');if(local)local.className='node-local-row';
    const body=byId('node-links');if(body){body.replaceChildren();const tr=document.createElement('tr');cell(tr,reason).colSpan=7;body.append(tr);}
    const network=byId('node-network-list');if(network)network.textContent='Current network information unavailable.';
  }
  function render(d){
    const body=byId('node-links');if(body){body.replaceChildren();
    for(const row of d.rows){const tr=document.createElement('tr');if(row.active){tr.className='link-receiving';tr.title='Receiving audio from node '+row.number;}const number=cell(tr,'');if(/^[0-9]{3,10}$/.test(row.number)){const a=document.createElement('a');a.href='https://www.allstarlink.org/stats/'+row.number;a.target='_blank';a.rel='noopener noreferrer';a.textContent=row.number;number.append(a);}else number.textContent=row.number;
      cell(tr,row.name||'Unknown station');cell(tr,row.received);cell(tr,row.link);cell(tr,({Inbound:'IN',Outbound:'OUT'})[row.direction]||row.direction||'Unknown');cell(tr,row.elapsed||'Unknown');cell(tr,row.mode);body.append(tr);}
    if(!d.rows.length){const tr=document.createElement('tr');cell(tr,'No connected links.').colSpan=7;body.append(tr);}
    }
    const state=radioState(d.rx,d.tx),local=byId('node-local-row');if(local)local.className='node-local-row'+(d.tx===true?' radio-transmitting':d.rx===true?' radio-receiving':'');
    set('node-local-status',state);set('rx-state',d.rx===null?'Unknown':d.rx?'COS detected':'Idle');set('tx-state',d.tx===null?'Unknown':d.tx?'Keyed':'Idle');set('link-count',String(d.rows.length)+(d.capped?'+':''));set('node-state',state==='Unknown'?'Radio flags unavailable':state==='Idle'?'Node idle':state);
    const network=byId('node-network-list');if(network){network.replaceChildren();for(const row of d.network){const p=document.createElement('p');p.textContent=[row.number,row.name,row.mode].filter(Boolean).join(' / ');network.append(p);}if(!d.network.length)network.textContent='No network nodes reported by ASL3.';}
    badge('Live status','available');set('feed-detail','Updated '+new Date(d.sampled).toLocaleTimeString()+'. Automatic refresh every 2 seconds.');
  }
  function stop(){generation++;if(timer!==null)clearTimeout(timer);timer=null;if(request)request.abort();request=null;}
  async function poll(){
    if(preview||!node||document.hidden||locked)return;const id=generation;request=new AbortController();const controller=request,timeout=setTimeout(()=>controller.abort(),8000);let delay=2000;
    try{const response=await fetch('index.php?api=node&node='+encodeURIComponent(node),{credentials:'same-origin',cache:'no-store',signal:controller.signal});const raw=await response.text();if(id!==generation)return;if(!response.ok){if(response.status===403)locked=true;let reason='Node status is unavailable.';try{reason=model.text(JSON.parse(raw).error)||reason;}catch(_){}throw Error(reason);}const d=model.normalize(raw,node);if(d.age>20||!Number.isFinite(Date.parse(d.sampled)))throw Error('Node status is stale.');failures=0;render(d);}
    catch(error){if(id===generation){failures++;delay=Math.min(30000,5000*2**Math.min(failures-1,3));badge(locked?'Sign in required':'Reconnecting','stale');unavailable((model.text(error.message)||'Node status unavailable.')+(locked?' Sign in to resume.':' Retrying automatically.'));}}
    finally{clearTimeout(timeout);if(id===generation){request=null;if(!locked&&!document.hidden)timer=setTimeout(poll,delay);}}
  }
  function start(){if(preview||!node||!live||document.hidden||locked)return;stop();unavailable('Reading current ASL3 status...');badge('Connecting');set('node-state','Reading ASL3 status...');poll();}
  live?.addEventListener('click',start);
  document.addEventListener('visibilitychange',()=>{if(document.hidden){stop();badge('Tab inactive');set('feed-detail','Automatic updates resume when you return to this tab.');}else start();});
  window.addEventListener('pagehide',stop);window.addEventListener('pageshow',event=>{if(event.persisted)start();});
  byId('node-links-bubble')?.addEventListener('click',event=>{if(event.ctrlKey||event.metaKey||event.shiftKey)return;if(!/^[0-9]{3,10}$/.test(node))return;event.preventDefault();window.open('https://stats.allstarlink.org/getstatus.cgi?'+encodeURIComponent(node),'NodeMinBubble'+node,'popup=yes,width=1200,height=850,resizable=yes,scrollbars=yes,noopener,noreferrer');});
  byId('node-lsnodes')?.addEventListener('click',()=>{const details=byId('node-network-panel');if(details)details.open=true;});

  byId('refresh-health')?.addEventListener('click',async()=>{
    if(preview)return;const button=byId('refresh-health');button.disabled=true;const controller=new AbortController(),timeout=setTimeout(()=>controller.abort(),8000);
    try{const response=await fetch('index.php?api=health',{credentials:'same-origin',cache:'no-store',signal:controller.signal});if(!response.ok)throw Error('Unavailable');const h=await response.json();set('health-host',model.text(h.hostname));const s=h.uptime_seconds;set('health-uptime',typeof s==='number'?`${Math.floor(s/86400)}d ${Math.floor(s%86400/3600)}h ${Math.floor(s%3600/60)}m`:'Unavailable');set('health-memory',typeof h.memory_percent==='number'?h.memory_percent+'%':'Unavailable');set('health-temp',typeof h.temperature_f==='number'?h.temperature_f+'\u00B0F':'Unavailable');set('health-sampled','Updated '+new Date(h.sampled_utc).toLocaleTimeString()+'. Manual refresh.');message('');}
    catch(_){message('System snapshot unavailable. Check your NodeMin login and try again.');}finally{clearTimeout(timeout);button.disabled=false;}
  });
  start();
})();
