// W5UOK edit 2026-12-30: simulated same-origin Skywarn workspace; no upstream action or radio request.
const fs=require('node:fs'),vm=require('node:vm'),assert=require('node:assert/strict');
const code=fs.readFileSync(__dirname+'/../web/assets/skywarn-dashboard.js','utf8');
function fixture(){let status=200,interval,mutation,removed=false;const requests=[],events={},childEvents={},styles={},root={dataset:{},style:{setProperty:(k,v)=>styles[k]=v}},links=[];
let signedOut=false;const child={documentElement:root,getElementById:()=>links[0],querySelector:()=>signedOut?{}:null,createElement:()=>({}),head:{append:l=>links.push(l)},addEventListener:(k,f)=>childEvents[k]=f};
const frame={contentDocument:child,contentWindow:{location:{href:'https://example.test/skywarnplus-ng/configuration'}},addEventListener:(k,f)=>events[k]=f,remove:()=>removed=true};const message={textContent:''};
const docroot={dataset:{theme:'dusk'}};vm.runInNewContext(code,{document:{documentElement:docroot,getElementById:id=>id==='sw-frame'?frame:message,addEventListener(){}},location:{origin:'https://example.test'},getComputedStyle:()=>({getPropertyValue:n=>n==='--page'?'#123456':'#abcabc'}),MutationObserver:class{constructor(f){mutation=f;}observe(){}disconnect(){}},URL,Date,AbortController,setInterval:f=>{interval=f;return 1;},clearInterval(){},window:{addEventListener(){}},fetch:async(url,o)=>{requests.push({url,o});return{ok:status===200,status};}});
return{events,requests,styles,links,root,docroot,mutation:()=>mutation(),poll:()=>interval(),status:n=>status=n,guest:v=>signedOut=v,removed:()=>removed,message,frame};}
(async()=>{
 const f=fixture();f.guest(true);await f.events.load();
 assert.equal(f.removed(),false);assert.match(f.message.textContent,/Sign in with your Skywarn account/);
 assert.match(f.message.textContent,/NodeMin login does not sign you in/);
 f.frame.contentWindow.location.href='https://example.test/skywarnplus-ng/login';await f.events.load();
 assert.equal(f.removed(),false);assert.match(f.message.textContent,/Sign in/);
 f.guest(false);f.frame.contentWindow.location.href='https://example.test/skywarnplus-ng/configuration';await f.events.load();
 assert.equal(f.removed(),false);assert.match(f.message.textContent,/Configure Skywarn/);
 assert.equal(f.root.dataset.nmSkywarn,'dusk');assert.equal(f.links.length,1);
 assert.ok(f.requests.every(r=>r.o.method==='HEAD'));
 console.log('PASS guest guidance, upstream login and configuration navigation retain the theme and authentication.');
})().catch(e=>{console.error(e);process.exitCode=1;});
(async()=>{const f=fixture();assert.equal(f.requests.length,0);await f.events.load();assert.equal(f.requests.length,1);assert.equal(f.requests[0].o.method,'HEAD');assert.equal(f.requests[0].url,'skywarn-dashboard.php?check=1');assert.equal(f.root.dataset.nmSkywarn,'dusk');assert.equal(f.styles['--nm-page'],'#123456');assert.equal(f.links[0].href,'/nodemin/assets/skywarn-dashboard.css');await f.events.load();assert.equal(f.links.length,1);f.docroot.dataset.theme='light';f.mutation();assert.equal(f.root.dataset.nmSkywarn,'light');f.status(401);await f.poll();assert.equal(f.removed(),true);assert.match(f.message.textContent,/expired/);assert.ok(f.requests.every(r=>r.o.method==='HEAD'&&!r.url.includes('activity')));const other=fixture();other.frame.contentWindow.location.href='https://other.test/';await other.events.load();assert.equal(other.removed(),true);console.log('PASS Skywarn themes, full-frame preservation, duplicate loads, fixed stylesheet, passive auth checks, expiry removal and foreign navigation fallback.');})().catch(e=>{console.error(e);process.exitCode=1;});
