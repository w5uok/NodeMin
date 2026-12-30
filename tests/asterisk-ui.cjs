// W5UOK edit 2026-12-29: simulated Asterisk UI; no real service controls or radio operations.
const fs=require('node:fs'),vm=require('node:vm'),assert=require('node:assert/strict');
const source=fs.readFileSync(require('node:path').join(__dirname,'../web/assets/asterisk.js'),'utf8');
const settle=()=>new Promise(r=>setImmediate(r));
function fixture(){
 const els=new Map(),events={},requests=[],timers=new Map();let next=0;
 class E {constructor(){this.value='';this.textContent='';this.hidden=false;this.disabled=false;this.dataset={};this.listeners={};this.checked=true;const s=new Set();this.classList={toggle:(n,v)=>v?s.add(n):s.delete(n)};}addEventListener(n,f){this.listeners[n]=f;}setAttribute(n,v){this[n]=v;}focus(){}showModal(){this.open=true;}close(){this.open=false;}click(){return this.listeners.click?.();}}
 const get=id=>{if(!els.has(id))els.set(id,new E());return els.get(id);};const tabs=['status','settings','console'].map(n=>{const e=new E();e.dataset.asteriskTab=n;return e;}),actions=['start','restart','stop'].map(n=>{const e=new E();e.dataset.asteriskService=n;return e;});
 const document={body:{dataset:{preview:'false'}},hidden:false,getElementById:get,querySelectorAll:s=>s==='[data-asterisk-tab]'?tabs:actions,addEventListener:(n,f)=>events[n]=f};
 get('asterisk-settings').hidden=get('asterisk-console').hidden=get('asterisk-service-form').hidden=true;
 const reports=Object.fromEntries(['version','uptime','http','iax','nodes'].map(n=>[n,{output:n==='http'?'29326 Registered':'<script>literal report</script>'}]));
 vm.runInNewContext(source,{document,window:{addEventListener:(n,f)=>events[n]=f},AbortController,Date,setTimeout:(f,ms)=>{timers.set(++next,{f,ms});return next;},clearTimeout:id=>timers.delete(id),fetch:async(url,o)=>{requests.push({url,options:o});return {ok:true,json:async()=>o.method==='POST'?JSON.parse(o.body).operation==='console'?{ok:true,report_ok:true,output:'<script>console</script>'}:{ok:true,message:'queued'}:{ok:true,reports,service:{Id:'asterisk.service',ActiveState:'active',SubState:'running',MainPID:'123'},iax_port:4569,http_config_present:true,sampled_utc:'2026-12-29T12:00:00Z'}};}});
 return {get,events,requests,timers,tabs,actions,document};
}
(async()=>{
 const f=fixture();await settle();assert.equal(f.requests.length,1);assert.equal(f.requests[0].options.method,'GET');assert.match(f.get('asterisk-http').textContent,/Registered/);assert.equal(f.get('asterisk-port').textContent,'4569 / UDP');
 assert.equal(f.get('asterisk-version').textContent,'<script>literal report</script>');
 f.tabs[1].click();assert.equal(f.get('asterisk-settings').hidden,false);assert.equal(f.get('asterisk-status').hidden,true);f.tabs[2].click();assert.equal(f.get('asterisk-console').hidden,false);
 const beforePreset=f.requests.length;f.get('asterisk-report-select').value='core show version';f.get('asterisk-report-select').listeners.change();assert.equal(f.get('asterisk-command').value,'core show version');assert.equal(f.requests.length,beforePreset);
 f.get('asterisk-command').value='core show uptime';f.get('asterisk-command').listeners.input();assert.equal(f.get('asterisk-report-select').value,'');assert.equal(f.requests.length,beforePreset);await f.get('asterisk-console-form').listeners.submit({preventDefault(){}});assert.equal(JSON.parse(f.requests.at(-1).options.body).command,'core show uptime');assert.match(f.get('asterisk-output').textContent,/<script>console<\/script>/);
 f.actions[1].click();assert.equal(f.get('asterisk-confirm-dialog').open,true);assert.equal(f.get('asterisk-service-form').hidden,false);assert.equal(f.requests.length,2);f.get('asterisk-password').value='fixture password';f.get('asterisk-cancel').click();assert.equal(f.get('asterisk-password').value,'');assert.equal(f.requests.length,2);
 f.actions[0].click();f.get('asterisk-password').value='fixture password';f.get('asterisk-confirm').value='START';await f.get('asterisk-service-form').listeners.submit({preventDefault(){}});assert.equal(JSON.parse(f.requests.at(-1).options.body).operation,'service');assert.equal(JSON.parse(f.requests.at(-1).options.body).action,'start');assert.equal(f.get('asterisk-password').value,'');assert.equal(f.get('asterisk-service-form').hidden,true);
 f.document.hidden=true;f.events.visibilitychange();assert.equal(f.timers.size,0);const before=f.requests.length;f.events.pagehide();assert.equal(f.requests.length,before);
 console.log('PASS initial status, native tabs, escaped report text, diagnostic command, explicit service confirmation, password clearing, cancel and hidden-page polling');
})().catch(e=>{console.error(e);process.exitCode=1;});
