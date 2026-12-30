// W5UOK edit 2026-12-29: simulated file editor navigation, without reading or saving real files.
const fs=require('node:fs'),vm=require('node:vm'),assert=require('node:assert/strict');
const source=fs.readFileSync(require('node:path').join(__dirname,'../web/assets/file-editor.js'),'utf8'),settle=()=>new Promise(r=>setImmediate(r));
function fixture(){
 const elements=new Map(),events={},timers=new Map(),calls=[];let document,now=1000000,nextTimer=0; const schedule=(fn,ms)=>{const id=++nextTimer;timers.set(id,{fn,ms});return id;};
 class Element{
  constructor(){this.value='';this.textContent='';this.disabled=false;this.hidden=false;this.checked=false;this.options=[];this.listeners={};this.selectionStart=this.selectionEnd=0;this.scrollTop=0;const set=new Set();this.classList={toggle:(n,v)=>{if(v===undefined)v=!set.has(n);v?set.add(n):set.delete(n);},contains:n=>set.has(n)};}
  addEventListener(name,fn){(this.listeners[name]??=[]).push(fn);}querySelectorAll(){return [];}replaceChildren(){this.options=[];}append(o){this.options.push(o);}set selectedIndex(i){this.value=this.options[i]?.value||'';}setAttribute(n,v){this[n]=v;}showModal(){this.open=true;}close(){this.open=false;}focus(){document.activeElement=this;}setSelectionRange(a,b){this.selectionStart=a;this.selectionEnd=b;}click(){if(this.disabled)return;return this.listeners.click?.[0]();}
 }
 const get=id=>{if(!elements.has(id))elements.set(id,new Element());return elements.get(id);};
 document={addEventListener:(n,fn)=>(events[n]??=[]).push(fn),body:new Element(),activeElement:null,getElementById:get,createElement:()=>new Element()};
 const text='Node one\nother NODE\nfinal node\n',requests=[];
 const context={document,URLSearchParams,window:{location:{search:''},confirm:()=>true,addEventListener:(n,fn)=>(events[n]??=[]).push(fn)},TextEncoder,TextDecoder,AbortController,URL,Blob,Date:class extends Date{static now(){return now;}},setTimeout:schedule,clearTimeout:id=>timers.delete(id),requestAnimationFrame:fn=>{setImmediate(fn);return 1;},fetch:async(url,options)=>{const body=JSON.parse(options.body);requests.push(body.operation);calls.push(options);let data={ok:true};if(body.operation==='unlock')data={...data,expires:2000000000,remaining_seconds:7200,groups:[{id:'asl-main',label:'ASL3',path:'/fixture',available:true}]};if(body.operation==='heartbeat')data.remaining_seconds=6900;if(body.operation==='list')data.files=[{name:'sample.conf',bytes:text.length,editable:true}];if(body.operation==='read')data.file={group:'asl-main',name:'sample.conf',text,path:'/fixture/sample.conf',etag:'fixture',modified_utc:'2026-12-29T00:00:00Z'};return{ok:true,json:async()=>data};}};
 vm.runInNewContext(source,context);return{get,document,events,text,requests,calls,timers,advance:ms=>{now+=ms;},fire:ms=>{const entry=[...timers].find(([,t])=>t.ms===ms);assert.ok(entry);timers.delete(entry[0]);return entry[1].fn();}};
}
(async()=>{
 const f=fixture();f.get('file-unlock-open').click();assert.equal(f.get('file-unlock-dialog').open,true);f.get('file-unlock-cancel').click();assert.equal(f.get('file-unlock-dialog').open,false);f.get('file-unlock-open').click();f.get('file-password').value='fixture password';f.get('file-unlock').listeners.submit[0]({preventDefault(){}});await settle();await f.get('file-open').click();
 assert.equal(f.get('file-text').value,f.text);assert.equal(f.get('file-line-numbers').textContent,'1\n2\n3\n4');
 f.get('file-find').value='node';f.get('file-find-next').click();assert.equal(f.get('file-text').selectionStart,0);
 f.get('file-find-next').click();assert.equal(f.get('file-text').selectionStart,f.text.indexOf('NODE'));assert.match(f.get('file-message').textContent,/line 2/);
 f.get('file-find-next').click();assert.equal(f.get('file-text').selectionStart,f.text.indexOf('node'));
 f.get('file-find-next').click();assert.equal(f.get('file-text').selectionStart,0);assert.match(f.get('file-message').textContent,/Wrapped/);
 f.get('file-find').value='n?de';f.get('file-match-case').checked=true;f.get('file-find-next').click();assert.equal(f.get('file-text').selectionStart,f.text.indexOf('node'));
 f.get('file-line').value='2';f.get('file-go').click();assert.equal(f.get('file-text').selectionStart,f.text.indexOf('other'));assert.match(f.get('file-cursor').textContent,/Line 2, column 1/);
 f.get('file-expand').click();assert.equal(f.document.body.classList.contains('file-editor-expanded'),true);assert.equal(f.get('file-expand').textContent,'Restore view');
 f.get('file-line').value='3';f.get('file-go').click();assert.equal(f.get('file-text').selectionStart,f.text.indexOf('final'));
 for(const fn of f.events.keydown)fn({key:'Escape',preventDefault(){}});assert.equal(f.document.body.classList.contains('file-editor-expanded'),false);
 assert.deepEqual(f.requests,['unlock','list','read']);assert.equal(f.get('file-text').value,f.text);
 assert.equal(f.calls[0].headers['X-NodeMin-File-Page'],f.get('file-page').value);
 f.document.visibilityState='hidden';f.events.visibilitychange[0]();assert.equal(f.get('file-workspace').hidden,false);
 f.advance(300000);await f.fire(300000);assert.equal(f.requests.at(-1),'heartbeat');
 f.get('file-text').value+='draft';f.get('file-text').listeners.input[0]();await settle();
 const before=f.requests.length;f.events.beforeunload[0]({preventDefault(){}});assert.equal(f.requests.length,before);
 f.advance(6900000);f.fire(7200000);assert.equal(f.get('file-workspace').hidden,true);assert.equal(f.get('file-unlock').hidden,false);assert.match(f.get('file-text').value,/draft/);
 f.get('file-password').value='fixture password';f.get('file-unlock').listeners.submit[0]({preventDefault(){}});await settle();
 f.events.pagehide[0]();assert.equal(f.calls.at(-1).keepalive,true);assert.equal(f.requests.at(-1),'lock');assert.equal(f.get('file-text').value,'');assert.equal(f.get('file-workspace').hidden,true);
 f.events.pageshow[0]({persisted:true});assert.equal(f.get('file-unlock').hidden,false);assert.equal(f.timers.size,0);
 console.log('PASS two-hour expiry, heartbeat, close/reopen, BFCache, canceled navigation and visibility');
 console.log('PASS full-file Find next highlights each occurrence, reports its line and wraps');
 console.log('PASS wildcard and Match case controls work in the editor');
 console.log('PASS Go to line works in normal and expanded views');
 console.log('PASS Expand view restores with Escape without saving or changing file contents');
})().catch(e=>{console.error(e);process.exitCode=1;});
