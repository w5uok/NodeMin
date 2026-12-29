'use strict';
// W5UOK edit 2026-12-29: standalone ASL3 snapshots; no Supermon requests.
(() => {
  const text=value=>typeof value==='string'||typeof value==='number'?String(value).replace(/[\u0000-\u001f]/g,' ').slice(0,240):'';
  function normalize(raw,node){
    if(typeof raw!=='string'||raw.length>262144||!/^[0-9]{3,10}$/.test(node))throw Error('Invalid report');
    const d=JSON.parse(raw);if(!d||d.node!==node||!Array.isArray(d.links)||!d.sampled_utc)throw Error('Unknown report format');
    return {rx:typeof d.rx==='boolean'?d.rx:null,tx:typeof d.tx==='boolean'?d.tx:null,capped:d.capped||d.links.length>50,sampled:d.sampled_utc,age:typeof d.age_seconds==="number"?d.age_seconds:0,
      rows:d.links.slice(0,50).map(row=>({number:text(row.number),name:text(row.name),active:typeof row.active==='boolean'?row.active:null,direction:text(row.direction),elapsed:text(row.elapsed),mode:text(row.mode)}))};
  }
  const model=Object.freeze({text,normalize});if(typeof module!=='undefined'&&module.exports)module.exports=model;if(typeof document==='undefined')return;
  const byId=id=>document.getElementById(id),preview=document.body.dataset.preview==='true';
  function set(id,value){const el=byId(id);if(el)el.textContent=value;}
  function message(value){const el=byId('dashboard-message');if(el){el.textContent=value;el.hidden=!value;}}
  function theme(value){if(!['light','dark'].includes(value))value='dark';document.documentElement.dataset.theme=value;try{localStorage.setItem('nodemin.theme',value);}catch(_){}}
  try{theme(localStorage.getItem('nodemin.theme')||'dark');}catch(_){theme('dark');}
  byId('theme-toggle')?.addEventListener('click',()=>theme(document.documentElement.dataset.theme==='dark'?'light':'dark'));
  document.querySelectorAll('[data-set-theme]').forEach(button=>button.addEventListener('click',()=>theme(button.dataset.setTheme)));
  const live=byId('live-toggle'),node=document.body.dataset.node||'';let started=false,timer=null,request=null,generation=0;
  function badge(label,kind='neutral'){const el=byId('feed-badge');if(el){el.textContent=label;el.className='badge '+kind;}}
  function disconnect(reason='Node status paused.',kind='neutral'){
    generation++;started=false;if(timer!==null)clearTimeout(timer);timer=null;if(request)request.abort();request=null;
    if(live)live.textContent='Start node status';badge(kind==='stale'?'Status unavailable':'Status paused',kind);set('rx-state','Unknown');set('tx-state','Unknown');set('link-count','\u2014');set('node-state','Current node state is unknown');set('feed-detail',reason);
    const body=byId('node-links');if(body){body.replaceChildren();const tr=document.createElement('tr'),td=document.createElement('td');td.colSpan=5;td.className='empty-state';td.textContent=reason;tr.append(td);body.append(tr);}
  }
  function render(d){
    const body=byId('node-links');if(!body)return;body.replaceChildren();
    for(const row of d.rows){const tr=document.createElement('tr'),station=document.createElement('td'),num=document.createElement('strong'),name=document.createElement('small');num.textContent=row.number;name.textContent=row.name;station.append(num,name);tr.append(station);
      const activity=document.createElement('td'),status=document.createElement('span');status.className='table-state'+(row.active?' active':'');status.textContent=row.active===null?'Unknown':row.active?'Active':'Idle';activity.append(status);tr.append(activity);
      for(const value of [row.direction,row.elapsed,row.mode]){const cell=document.createElement('td');cell.textContent=value||'\u2014';tr.append(cell);}body.append(tr);}
    if(!d.rows.length){const tr=document.createElement('tr'),td=document.createElement('td');td.colSpan=5;td.className='empty-state';td.textContent='ASL3 reports no connected links.';tr.append(td);body.append(tr);}
    set('rx-state',d.rx===null?'Unknown':d.rx?'COS detected':'Idle');set('tx-state',d.tx===null?'Unknown':d.tx?'Keyed':'Idle');set('link-count',String(d.rows.length)+(d.capped?'+':''));set('node-state',d.rx===null&&d.tx===null?'Radio flags unavailable':d.tx?'Radio PTT is keyed':d.rx?'Receive signal detected':'Node idle');
    badge('ASL3 snapshot','available');set('feed-detail','Sampled '+new Date(d.sampled).toLocaleTimeString()+'. Refresh every 5 seconds while enabled.');
  }
  async function poll(){
    const id=generation;if(!started||document.hidden)return;request=new AbortController();const controller=request,timeout=setTimeout(()=>controller.abort(),8000);
    try{const response=await fetch('index.php?api=node&node='+encodeURIComponent(node),{credentials:'same-origin',cache:'no-store',signal:controller.signal});const raw=await response.text();if(id!==generation)return;if(!response.ok){let reason='Node status is unavailable.';try{reason=model.text(JSON.parse(raw).error)||reason;}catch(_){}throw Error(reason);}const d=model.normalize(raw,node);if(d.age>20||!Number.isFinite(Date.parse(d.sampled)))throw Error('Node status is stale.');render(d);}
    catch(error){if(id===generation)disconnect(model.text(error.message)||'Node status unavailable.','stale');}
    finally{clearTimeout(timeout);if(id===generation){request=null;if(started)timer=setTimeout(poll,5000);}}
  }
  live?.addEventListener('click',()=>{if(preview||!node)return;if(started){disconnect();return;}started=true;generation++;live.textContent='Pause node status';badge('Connecting');set('node-state','Reading ASL3 status...');poll();});
  document.addEventListener('visibilitychange',()=>{if(document.hidden&&started)disconnect('Paused while this tab is hidden. Start node status when you return.');});window.addEventListener('pagehide',()=>{if(started)disconnect();});
  byId('refresh-health')?.addEventListener('click',async()=>{
    if(preview)return;const button=byId('refresh-health');button.disabled=true;const controller=new AbortController(),timeout=setTimeout(()=>controller.abort(),8000);
    try{const response=await fetch('index.php?api=health',{credentials:'same-origin',cache:'no-store',signal:controller.signal});if(!response.ok)throw Error('Unavailable');const h=await response.json();set('health-host',model.text(h.hostname));const s=h.uptime_seconds;set('health-uptime',typeof s==='number'?`${Math.floor(s/86400)}d ${Math.floor(s%86400/3600)}h ${Math.floor(s%3600/60)}m`:'Unavailable');set('health-memory',typeof h.memory_percent==='number'?h.memory_percent+'%':'Unavailable');set('health-temp',typeof h.temperature_f==='number'?h.temperature_f+'\u00B0F':'Unavailable');set('health-sampled','Updated '+new Date(h.sampled_utc).toLocaleTimeString()+'. Manual refresh.');message('');}
    catch(_){message('System snapshot unavailable. Check your NodeMin login and try again.');}finally{clearTimeout(timeout);button.disabled=false;}
  });
})();
