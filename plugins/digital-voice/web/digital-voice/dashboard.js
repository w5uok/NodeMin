// W5UOK edit 2026-12-30: local theme and manual status refresh only. No sockets, audio or transmit.
(() => {
  const root=document.documentElement, themes=['dark','dusk','light'];
  try{const t=localStorage.getItem('nodemin.theme');if(themes.includes(t))root.dataset.theme=t;}catch(_){}
  document.getElementById('dv-theme')?.addEventListener('click',()=>{const t=themes[(themes.indexOf(root.dataset.theme)+1)%themes.length];root.dataset.theme=t;try{localStorage.setItem('nodemin.theme',t);}catch(_){}});
  const button=document.getElementById('dv-refresh');
  if(document.body.dataset.preview==='true'||document.body.dataset.enabled!=='true'||!button)return;
  let busy=false;
  button.addEventListener('click',async()=>{
    if(busy||document.hidden)return;busy=true;button.disabled=true;
    const controller=new AbortController(),timeout=setTimeout(()=>controller.abort(),6000);
    try{
      const r=await fetch('digital-voice.php?format=json',{credentials:'same-origin',cache:'no-store',signal:controller.signal});
      if(r.status===401||r.status===403)throw Error('Sign in to NodeMin with an authorized administrator account.');
      if(!r.ok)throw Error('Status is unavailable. Try again shortly.');
      const d=await r.json();if(!d.enabled){location.reload();return;}
      const s=d.status,body=document.getElementById('dv-services');body.replaceChildren();
      for(const row of s.services){const tr=document.createElement('tr');for(const key of ['name','state','boot']){const td=document.createElement('td');td.textContent=row[key];tr.append(td);}body.append(tr);}
      for(const key of ['identity','route','notice'])document.getElementById('dv-'+key).textContent=s[key];
      const modes=document.getElementById('dv-modes');modes.replaceChildren();for(const m of s.modes){const item=document.createElement('span');item.className='badge neutral';item.textContent=m.name+' · '+m.state;modes.append(item);}
      document.getElementById('dv-sampled').textContent=s.sampled?'Sample: '+s.sampled+' · shared 30-second cache':'Not sampled.';
    }catch(e){document.getElementById('dv-sampled').textContent=e.name==='AbortError'?'Status refresh timed out.':e.message;}
    finally{clearTimeout(timeout);busy=false;button.disabled=false;}
  });
})();
