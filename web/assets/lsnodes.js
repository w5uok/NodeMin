'use strict';
// W5UOK edit 2026-12-29: thirty-second visible-page LsNodes updates; bounded, read-only and text-only rendering.
(() => {
  const $=id=>document.getElementById(id),button=$('lsnodes-refresh');if(!button||document.body.dataset.preview==='true')return;
  const node=document.body.dataset.node||'';if(!/^[0-9]{3,10}$/.test(node))return;
  let timer=null,controller=null,generation=0,locked=false,failures=0;
  function row(body,values,kind=''){const tr=document.createElement('tr');if(kind)tr.className=kind;for(const value of values){const td=document.createElement('td');td.textContent=value===null||value===undefined||value===''?'Unknown':String(value).slice(0,240);tr.append(td);}body.append(tr);}
  function table(id,rows,empty,columns){const body=$(id);body.replaceChildren();if(!rows.length){row(body,[empty]);body.children[0].children[0].colSpan=columns;}return body;}
  function render(data){
    const stats=table('lsnodes-statistics',data.statistics,'Node statistics unavailable.',2);for(const s of data.statistics)row(stats,[s.name,s.value]);
    const network=table('lsnodes-network',[data.local,...data.network],'No network nodes reported.',6),l=data.local;
    row(network,[l.number,l.callsign,l.description,l.location,'Local node','Local'],'node-local-row');
    for(const n of data.network)row(network,[n.number,n.callsign,n.description,n.location,n.direct===true?'Direct *':n.direct===false?'Indirect':'Unknown',n.mode]);
    const direct=table('lsnodes-direct',data.direct_links,data.reports.links.ok?'No direct links.':'Direct link report unavailable.',6);for(const n of data.direct_links)row(direct,[n.number,n.peer,n.reconnects,n.direction,n.elapsed,n.state]);
    for(const key of ['registrations','iax_registry'])$('lsnodes-'+key).textContent=data.reports[key].ok?(data.reports[key].output||'No registrations reported.'):data.reports[key].error;
    $('lsnodes-raw').textContent=Object.values(data.reports).map(r=>r.title+'\n'+(r.ok?r.output:r.error)).join('\n\n');
    const incomplete=Object.values(data.reports).some(r=>!r.ok);$('lsnodes-message').textContent=(incomplete?'Some ASL3 reports are unavailable. See the report details below. ':!data.network_available?'The complete network list is unavailable. ':'')+(data.capped?'Network list capped at 200 entries. ':'')+'Updated '+new Date(data.sampled_utc).toLocaleString()+'. Automatic refresh every 30 seconds while visible.';
  }
  function stop(){generation++;if(timer!==null)clearTimeout(timer);timer=null;controller?.abort();controller=null;button.disabled=false;}
  async function load(){if(document.hidden||locked)return;const id=generation;button.disabled=true;controller=new AbortController();const request=controller,timeout=setTimeout(()=>request.abort(),9500);let delay=30000;
    try{const response=await fetch('index.php?api=lsnodes&node='+encodeURIComponent(node),{credentials:'same-origin',cache:'no-store',signal:request.signal});const data=await response.json();if(id!==generation)return;if(response.status===403)locked=true;if(!response.ok||!data.ok)throw Error(data.error||'LsNodes report unavailable.');if(data.node!==node||!Array.isArray(data.network)||data.network.length>200||!Array.isArray(data.direct_links)||data.direct_links.length>200||!Array.isArray(data.statistics)||data.statistics.length>100||!data.local||!data.reports)throw Error('Invalid LsNodes report.');render(data);failures=0;
    }catch(error){if(id===generation){failures++;delay=Math.min(120000,30000*2**Math.min(failures,2));$('lsnodes-message').textContent=locked?'Sign in to NodeMin again to refresh LsNodes.':'Current LsNodes status unavailable. '+(error.name==='AbortError'?'Request timed out.':error.message)+' Previous results, if shown, are stale.';}}
    finally{clearTimeout(timeout);if(id===generation){controller=null;button.disabled=locked;if(!locked&&!document.hidden)timer=setTimeout(load,delay);}}
  }
  function start(){stop();load();}button.addEventListener('click',start);document.addEventListener('visibilitychange',()=>{if(document.hidden){stop();$('lsnodes-message').textContent='Updates paused while this tab is hidden.';}else if(!locked)start();});window.addEventListener('pagehide',stop);if(!document.hidden)start();
})();
