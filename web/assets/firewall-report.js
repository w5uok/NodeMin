'use strict';
// W5UOK edit 2026-12-30: render the authenticated page first, then fetch its current report once. No polling or mutations.
(() => {
 if(!document.querySelector('main[data-firewall-ready]'))return;
 let busy=false;
 async function load(){if(busy)return;busy=true;const status=document.getElementById('firewall-loading-status'),retry=document.getElementById('firewall-report-retry');if(status)status.textContent='Loading current firewall and routing information...';if(retry)retry.hidden=true;const controller=new AbortController(),timer=setTimeout(()=>controller.abort(),30000);
  try{const r=await fetch('system-firewall.php?report=1',{credentials:'same-origin',cache:'no-store',signal:controller.signal});if(!r.ok||r.redirected)throw Error('Firewall report unavailable. Check your NodeMin login and try again.');const parsed=new DOMParser().parseFromString(await r.text(),'text/html'),main=parsed.querySelector('main[data-firewall-ready="true"]');if(!main)throw Error('Sign in to NodeMin again, then reload Firewall & Routing.');document.querySelector('main[data-firewall-ready]').replaceWith(document.importNode(main,true));}
  catch(e){if(status)status.textContent=e.name==='AbortError'?'The report timed out. Retry to request a new snapshot.':e.message;if(retry)retry.hidden=false;}
  finally{clearTimeout(timer);busy=false;}
 }
 document.addEventListener('click',e=>{if(e.target.closest('#firewall-report-retry')){e.preventDefault();load();}});
 if(document.querySelector('main[data-firewall-ready="false"]'))load();
})();
