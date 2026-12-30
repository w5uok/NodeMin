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
  // W5UOK edit 2026-12-29: hide/show navigation without reloading or interrupting radio audio.
  const sidebar=byId('primary-sidebar'),sidebarToggle=byId('sidebar-toggle');
  if(sidebar&&sidebarToggle){
    function sidebarVisible(visible,persist=true){
      if(!visible&&sidebar.contains(document.activeElement))sidebarToggle.focus();
      sidebar.hidden=!visible;document.body.classList.toggle('sidebar-collapsed',!visible);
      sidebarToggle.setAttribute('aria-expanded',String(visible));
      sidebarToggle.setAttribute('aria-label',visible?'Hide sidebar':'Show sidebar');
      sidebarToggle.title=visible?'Hide sidebar':'Show sidebar';
      if(persist)try{localStorage.setItem('nodemin.sidebarCollapsed',String(!visible));}catch(_){}
      window.dispatchEvent(new Event('resize'));
    }
    sidebarToggle.hidden=false;
    try{sidebarVisible(localStorage.getItem('nodemin.sidebarCollapsed')!=='true',false);}catch(_){sidebarVisible(true,false);}
    sidebarToggle.addEventListener('click',()=>sidebarVisible(sidebar.hidden));
  }
  function set(id,value){const el=byId(id);if(el)el.textContent=value;}
  function message(value){const el=byId('dashboard-message');if(el){el.textContent=value;el.hidden=!value;}}
  // W5UOK edit 2026-12-29: retain saved themes and add the softer Dusk palette.
  const themes=['dark','dusk','light','custom'],themeNames={dark:'Midnight',dusk:'Dusk',light:'Daylight',custom:'Custom'};
  const duskColors={page:'#bdc7c3',surface:'#d6ddd8','surface-raised':'#c8d1cb',text:'#253b3d',muted:'#4a6160',line:'#a1b1a9',sidebar:'#405455',teal:'#356f67'},colorKeys=Object.keys(duskColors);
  function colors(value){if(!value||typeof value!=='object'||Array.isArray(value))return null;const result={};for(const key of colorKeys){if(typeof value[key]!=='string'||!/^#[a-f0-9]{6}$/i.test(value[key]))return null;result[key]=value[key].toLowerCase();}return result;}
  let customColors={...duskColors};try{const saved=localStorage.getItem('nodemin.customTheme');if(saved&&saved.length<2048)customColors=colors(JSON.parse(saved))||customColors;}catch(_){}
  const rgb=hex=>[1,3,5].map(i=>parseInt(hex.slice(i,i+2),16)),luma=hex=>rgb(hex).map(v=>{v/=255;return v<=.04045?v/12.92:((v+.055)/1.055)**2.4;}).reduce((s,v,i)=>s+v*[.2126,.7152,.0722][i],0);
  function ink(hex){const l=luma(hex);return (l+.05)/(.012+.05)>(.91+.05)/(l+.05)?'#182c2d':'#f1f5f1';}
  function blend(a,b,weight){const x=rgb(a),y=rgb(b);return '#'+x.map((v,i)=>Math.round(v*(1-weight)+y[i]*weight).toString(16).padStart(2,'0')).join('');}
  function theme(value,persist=true,palette=customColors){if(!themes.includes(value))value='dark';const style=document.documentElement.style;if(style){for(const key of [...colorKeys,'faint','teal-soft','nav-active','side-text','side-muted','on-accent'])style.removeProperty('--'+key);style.removeProperty('color-scheme');if(value==='custom'){const p=colors(palette)||duskColors;for(const key of colorKeys)style.setProperty('--'+key,p[key]);for(const [key,color]of Object.entries({faint:p.muted,'teal-soft':blend(p.surface,p.teal,.18),'nav-active':blend(p.sidebar,p.teal,.25),'side-text':ink(p.sidebar),'side-muted':ink(p.sidebar),'on-accent':ink(p.teal)}))style.setProperty('--'+key,color);style.setProperty('color-scheme',luma(p.page)<.18?'dark':'light');}}document.documentElement.dataset.theme=value;document.querySelectorAll('[data-set-theme]').forEach(button=>button.setAttribute('aria-pressed',String(button.dataset.setTheme===value)));const toggle=byId('theme-toggle');if(toggle){const next=themes[(themes.indexOf(value)+1)%themes.length];toggle.setAttribute('aria-label','Current theme: '+themeNames[value]+'. Switch to '+themeNames[next]);toggle.title='Switch to '+themeNames[next];}if(persist)try{localStorage.setItem('nodemin.theme',value);}catch(_){}}
  try{theme(localStorage.getItem('nodemin.theme')||'dark');}catch(_){theme('dark');}
  byId('theme-toggle')?.addEventListener('click',()=>theme(themes[(themes.indexOf(document.documentElement.dataset.theme)+1)%themes.length]));
  document.querySelectorAll('[data-set-theme]').forEach(button=>button.addEventListener('click',()=>theme(button.dataset.setTheme)));
  // W5UOK edit 2026-12-29: native color pickers preview locally; only Save persists custom colors.
  const colorInputs=[...document.querySelectorAll('[data-theme-color]')];
  function fillColors(p){for(const input of colorInputs)input.value=p[input.dataset.themeColor];}
  function draftColors(){return colors(Object.fromEntries(colorInputs.map(input=>[input.dataset.themeColor,input.value])));}
  fillColors(customColors);
  for(const input of colorInputs)input.addEventListener('input',()=>{const p=draftColors();if(p){theme('custom',false,p);set('theme-message','Previewing custom colors. Select Save custom theme to keep them.');}});
  byId('theme-save')?.addEventListener('click',()=>{const p=draftColors();if(!p)return;customColors=p;theme('custom',false,p);try{localStorage.setItem('nodemin.customTheme',JSON.stringify(p));localStorage.setItem('nodemin.theme','custom');set('theme-message','Custom theme saved in this browser.');}catch(_){set('theme-message','Colors are previewed, but this browser is blocking saved preferences.');}});
  byId('theme-reset')?.addEventListener('click',()=>{customColors={...duskColors};fillColors(customColors);theme('dusk');try{localStorage.removeItem('nodemin.customTheme');set('theme-message','Custom colors reset. Dusk is selected.');}catch(_){set('theme-message','Dusk is selected. This browser is blocking saved preferences.');}});
  const live=byId('live-toggle'),ticker=byId('radio-node-ticker'),pollDelay=ticker?5000:2000,node=document.body.dataset.node||'';let timer=null,request=null,generation=0,failures=0,locked=false;
  function badge(label,kind='neutral'){const el=byId('feed-badge');if(el){el.textContent=label;el.className='badge '+kind;}}
  function cell(tr,value){const el=document.createElement('td');el.textContent=value;tr.append(el);return el;}
  // W5UOK edit 2026-12-30: reuse the shared ASL3 snapshot feed for the Web Radio connection ticker.
  // W5UOK edit 2026-12-30: animate only overflowing text; five-second repeat pause, without frame timers.
  let tickerAnimation=null,tickerHover=false,tickerFocus=false;
  const tickerText=byId('radio-node-ticker-text'),tickerMotion=window.matchMedia?.('(prefers-reduced-motion: reduce)');
  function tickerPlayback(){if(!tickerAnimation)return;if(document.hidden||tickerHover||tickerFocus)tickerAnimation.pause();else tickerAnimation.play();}
  function tickerMeasure(){
    tickerAnimation?.cancel();tickerAnimation=null;if(!ticker||!tickerText)return;
    if(tickerText.style){tickerText.style.animation='none';tickerText.style.transform='none';}
    if(tickerMotion?.matches||typeof tickerText.animate!=='function')return;
    const box=typeof getComputedStyle==='function'?getComputedStyle(ticker):null,inset=box?parseFloat(box.paddingLeft)+parseFloat(box.paddingRight):0,available=ticker.clientWidth-(Number.isFinite(inset)?inset:0),textWidth=tickerText.scrollWidth;if(!Number.isFinite(available)||!Number.isFinite(textWidth)||available<=0||textWidth<=available+1)return;
    const travel=Math.max(6000,Math.min(300000,textWidth/40*1000)),duration=travel+5000;
    tickerAnimation=tickerText.animate([{transform:'translateX(0)',offset:0},{transform:'translateX(-'+textWidth+'px)',offset:travel/duration},{transform:'translateX(-'+textWidth+'px)',offset:1}],{duration,iterations:Infinity,easing:'linear'});tickerPlayback();
  }
  if(ticker){ticker.addEventListener('mouseenter',()=>{tickerHover=true;tickerPlayback();});ticker.addEventListener('mouseleave',()=>{tickerHover=false;tickerPlayback();});ticker.addEventListener('focus',()=>{tickerFocus=true;tickerPlayback();});ticker.addEventListener('blur',()=>{tickerFocus=false;tickerPlayback();});if(window.ResizeObserver)new window.ResizeObserver(tickerMeasure).observe(ticker);else window.addEventListener('resize',tickerMeasure);tickerMotion?.addEventListener?.('change',tickerMeasure);}
  function tickerLine(line){if(!ticker)return;const changed=tickerText&&tickerText.textContent!==line;if(changed)tickerText.textContent=line;ticker.title=line;ticker.setAttribute?.('aria-label',line);if(changed)tickerMeasure();else tickerPlayback();}
  function unavailable(reason){
    tickerLine((ticker?.dataset.station||'Local node '+node)+' / Connection status unavailable. '+reason);
    set('rx-state','Unknown');set('tx-state','Unknown');set('link-count','\u2014');set('node-state','Current node state is unknown');set('node-local-status','Unknown');set('feed-detail',reason);
    const local=byId('node-local-row');if(local)local.className='node-local-row';
    const body=byId('node-links');if(body){body.replaceChildren();const tr=document.createElement('tr');cell(tr,reason).colSpan=7;body.append(tr);}
    const network=byId('node-network-list');if(network)network.textContent='Current network information unavailable.';
  }
  function render(d){
    tickerLine((ticker?.dataset.station||'Local node '+node)+' / '+(d.rows.length?'Connected nodes: '+d.rows.map(r=>r.number+(r.name?' '+r.name.slice(0,60):'')).join(' / ')+(d.capped?' / More links not shown':''):'No connected nodes.'));
    const body=byId('node-links');if(body){body.replaceChildren();
    for(const row of d.rows){const tr=document.createElement('tr');if(row.active){tr.className='link-receiving';tr.title='Receiving audio from node '+row.number;}const number=cell(tr,'');if(/^[0-9]{3,10}$/.test(row.number)){const a=document.createElement('a');a.href='https://www.allstarlink.org/stats/'+row.number;a.target='_blank';a.rel='noopener noreferrer';a.textContent=row.number;number.append(a);}else number.textContent=row.number;
      cell(tr,row.name||'Unknown station');cell(tr,row.received);cell(tr,row.link);cell(tr,({Inbound:'IN',Outbound:'OUT'})[row.direction]||row.direction||'Unknown');cell(tr,row.elapsed||'Unknown');cell(tr,row.mode);body.append(tr);}
    if(!d.rows.length){const tr=document.createElement('tr');cell(tr,'No connected links.').colSpan=7;body.append(tr);}
    }
    const state=radioState(d.rx,d.tx),local=byId('node-local-row');if(local)local.className='node-local-row'+(d.tx===true?' radio-transmitting':d.rx===true?' radio-receiving':'');
    set('node-local-status',state);set('rx-state',d.rx===null?'Unknown':d.rx?'COS detected':'Idle');set('tx-state',d.tx===null?'Unknown':d.tx?'Keyed':'Idle');set('link-count',String(d.rows.length)+(d.capped?'+':''));set('node-state',state==='Unknown'?'Radio flags unavailable':state==='Idle'?'Node idle':state);
    const network=byId('node-network-list');if(network){network.replaceChildren();for(const row of d.network){const p=document.createElement('p');p.textContent=[row.number,row.name,row.mode].filter(Boolean).join(' / ');network.append(p);}if(!d.network.length)network.textContent='No network nodes reported by ASL3.';}
    badge('Live status','available');set('feed-detail','Updated '+new Date(d.sampled).toLocaleTimeString()+'. Automatic refresh every '+(pollDelay/1000)+' seconds.');
  }
  function stop(){generation++;if(timer!==null)clearTimeout(timer);timer=null;if(request)request.abort();request=null;}
  async function poll(){
    if(preview||!node||document.hidden||locked)return;const id=generation;request=new AbortController();const controller=request,timeout=setTimeout(()=>controller.abort(),8000);let delay=pollDelay;
    try{const response=await fetch('index.php?api=node&node='+encodeURIComponent(node),{credentials:'same-origin',cache:'no-store',signal:controller.signal});const raw=await response.text();if(id!==generation)return;if(!response.ok){if(response.status===403)locked=true;let reason='Node status is unavailable.';try{reason=model.text(JSON.parse(raw).error)||reason;}catch(_){}throw Error(reason);}const d=model.normalize(raw,node);if(d.age>20||!Number.isFinite(Date.parse(d.sampled)))throw Error('Node status is stale.');failures=0;render(d);}
    catch(error){if(id===generation){failures++;delay=Math.min(30000,5000*2**Math.min(failures-1,3));badge(locked?'Sign in required':'Reconnecting','stale');unavailable((model.text(error.message)||'Node status unavailable.')+(locked?' Sign in to resume.':' Retrying automatically.'));}}
    finally{clearTimeout(timeout);if(id===generation){request=null;if(!locked&&!document.hidden)timer=setTimeout(poll,delay);}}
  }
  function start(){if(preview||!node||(!live&&!ticker)||document.hidden||locked)return;stop();unavailable('Reading current ASL3 status...');badge('Connecting');set('node-state','Reading ASL3 status...');poll();}
  live?.addEventListener('click',start);
  document.addEventListener('visibilitychange',()=>{if(ticker){ticker.dataset.paused=String(document.hidden);tickerPlayback();}if(document.hidden){stop();badge('Tab inactive');set('feed-detail','Automatic updates resume when you return to this tab.');}else start();});
  window.addEventListener('pagehide',()=>{stop();tickerAnimation?.pause();});window.addEventListener('pageshow',event=>{if(event.persisted)start();});
  byId('node-links-bubble')?.addEventListener('click',event=>{if(event.ctrlKey||event.metaKey||event.shiftKey)return;if(!/^[0-9]{3,10}$/.test(node))return;event.preventDefault();window.open('https://stats.allstarlink.org/getstatus.cgi?'+encodeURIComponent(node),'NodeMinBubble'+node,'popup=yes,width=1200,height=850,resizable=yes,scrollbars=yes,noopener,noreferrer');});

  byId('refresh-health')?.addEventListener('click',async()=>{
    if(preview)return;const button=byId('refresh-health');button.disabled=true;const controller=new AbortController(),timeout=setTimeout(()=>controller.abort(),8000);
    try{const response=await fetch('index.php?api=health',{credentials:'same-origin',cache:'no-store',signal:controller.signal});if(!response.ok)throw Error('Unavailable');const h=await response.json();set('health-host',model.text(h.hostname));const s=h.uptime_seconds;set('health-uptime',typeof s==='number'?`${Math.floor(s/86400)}d ${Math.floor(s%86400/3600)}h ${Math.floor(s%3600/60)}m`:'Unavailable');set('health-memory',typeof h.memory_percent==='number'?h.memory_percent+'%':'Unavailable');set('health-temp',typeof h.temperature_f==='number'?h.temperature_f+'\u00B0F':'Unavailable');set('health-sampled','Updated '+new Date(h.sampled_utc).toLocaleTimeString()+'. Manual refresh.');message('');}
    catch(_){message('System snapshot unavailable. Check your NodeMin login and try again.');}finally{clearTimeout(timeout);button.disabled=false;}
  });
  start();
})();

// W5UOK edit 2026-12-30: dedicated radio tab; other NodeMin tools share the dashboard tab.
(() => {
  if(typeof document==='undefined'||typeof location==='undefined'||typeof window==='undefined'||document.body.dataset.preview==='true')return;
  const station=location.host.replace(/[^a-zA-Z0-9]/g,'_');
  const radio=document.body.dataset.view==='radio',dashboardName='NodeMinDashboard_'+station,radioName='NodeMinWebRadio_'+station;
  const pages=new Set(['','index.php','announcement-manager.php','file-editor.php','system-manager.php','system-firewall.php','system-status.php','system-login-history.php','backup.php','digital-voice.php','skywarn-dashboard.php']);
  window.name=radio?radioName:dashboardName;
  for(const link of document.querySelectorAll('a[href]')){
    let url;try{url=new URL(link.href,location.href);}catch(_){continue;}
    if(url.origin!==location.origin||!url.pathname.startsWith('/nodemin/')||!pages.has(url.pathname.slice(9))||['api','action','download'].some(key=>url.searchParams.has(key))||link.hasAttribute('download')||link.getAttribute('href')?.startsWith('#'))continue;
    const toRadio=url.searchParams.get('view')==='radio';
    if(!toRadio&&!radio)continue;
    if(toRadio&&radio){link.removeAttribute('target');link.removeAttribute('rel');continue;}
    const target=toRadio?radioName:dashboardName;
    // Both named destinations are this same-origin NodeMin application, never an external site.
    link.target=target;link.rel='opener';
    link.addEventListener('click',event=>{
      if(event.defaultPrevented||event.button!==0||event.ctrlKey||event.metaKey||event.shiftKey||event.altKey)return;
      const tab=window.open('',target);if(!tab)return;
      event.preventDefault();
      let reuseRadio=false;
      try{const current=new URL(tab.location.href);reuseRadio=toRadio&&current.origin===url.origin&&current.pathname.startsWith('/nodemin/')&&current.searchParams.get('view')==='radio'&&current.searchParams.get('node')===url.searchParams.get('node');}catch(_){}
      if(!reuseRadio)tab.location.href=url.href;
      tab.focus();
    });
  }
})();
