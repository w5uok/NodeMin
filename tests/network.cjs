// W5UOK edit 2026-12-29: network UI checks without contacting a real adapter.
const fs=require('node:fs'),vm=require('node:vm'),assert=require('node:assert/strict');
const elements=new Map(),buttons=[],listeners={},timers=new Map(),requests=[];let nextTimer=0;
class E{
 constructor(tag='div'){this.tagName=tag;this.children=[];this.listeners={};this.dataset={};this.value='';this.hidden=false;this.disabled=false;this.classList={toggle(){}};}
 append(...e){this.children.push(...e);if(this.tagName==='select'&&!this.value&&e.length)this.value=e[0].value;}
 replaceChildren(...e){this.children=[];if(this.tagName==='select')this.value='';this.append(...e);}
 addEventListener(n,f){this.listeners[n]=f;}focus(){this.focused=true;}
}
const get=id=>{if(!elements.has(id))elements.set(id,new E(id==='network-adapter'?'select':'div'));return elements.get(id);};
for(const id of ['network-save','network-scan','network-refresh','network-confirm','network-rollback','network-fallback-enable','network-fallback-disable'])buttons.push(get(id));get('network-module').dataset.csrf='fixture-csrf';get('network-security').value='wpa2';
const state={ok:true,available:true,devices:[{name:'wlan0',type:'wifi',state:'connected',connection:'Home'}],adapters:[{name:'wlan0',state:'connected',addresses:['192.0.2.5']}],profiles:[],fallback:{available:true,enabled:true,active:false,ssid:'Fallback'},pending:null};
const document={hidden:false,getElementById:get,createElement:tag=>{const e=new E(tag);if(tag==='button')buttons.push(e);return e;},querySelectorAll:s=>s==='.network-panel button'?buttons:buttons.filter(b=>s.includes('unsupported')?b.dataset.networkUnsupported==='true':b.dataset.networkActive==='true'),addEventListener:(n,f)=>listeners[n]=f};
const window={addEventListener:(n,f)=>listeners[n]=f,prompt:()=>null};
const fetch=async(url,opts)=>{requests.push({url,opts,body:opts.body?new URLSearchParams(opts.body):null});const op=opts.body?.get('operation');return{ok:true,json:async()=>op==='network-scan'?{ok:true,networks:[{ssid:'<script>',signal:90,security:'WPA2'},{ssid:'Enterprise',signal:70,security:'802.1X'}]}:op?{ok:true,message:'Saved'}:structuredClone(state)};};
vm.runInNewContext(fs.readFileSync(require('node:path').join(__dirname,'../web/assets/network.js'),'utf8'),{document,window,fetch,URLSearchParams,AbortController,FormData:class{constructor(){return [['wifi_ssid','Home'],['wifi_security','wpa2'],['wifi_password',get('network-wifi-password').value]];}},setTimeout:(f,ms)=>{timers.set(++nextTimer,{f,ms});return nextTimer;},clearTimeout:id=>timers.delete(id),setInterval:(f,ms)=>{timers.set(++nextTimer,{f,ms});return nextTimer;},clearInterval:id=>timers.delete(id),Date,console});
const tick=()=>new Promise(r=>setImmediate(r));
(async()=>{
 await tick();assert.equal(requests.length,1);assert.equal(requests[0].url,'index.php?api=network');assert.equal(timers.size,0);assert.equal(get('network-fallback-enable').disabled,true);assert.equal(get('network-fallback-disable').disabled,false);
 get('network-save-form').listeners.submit({preventDefault(){},currentTarget:{}});await tick();assert.equal(requests.length,1);assert.match(get('network-message').textContent,/current NodeMin password/);
 get('network-admin-password').value='private administrator password';get('network-wifi-password').value='private wifi passphrase';get('network-save-form').listeners.submit({preventDefault(){},currentTarget:{}});await tick();const save=requests.find(r=>r.body?.get('operation')==='network-save');assert.equal(save.body.get('wifi_password'),'private wifi passphrase');assert.equal(save.body.get('current_password'),'private administrator password');assert.equal(get('network-admin-password').value,'');assert.equal(get('network-wifi-password').value,'');assert.equal(save.url,'index.php');assert.equal(save.body.get('csrf'),'fixture-csrf');assert.equal(save.body.get('wifi_ifname'),'wlan0');assert.equal(timers.size,0);
 await get('network-scan').listeners.click();await tick();const uses=buttons.filter(b=>b.textContent==='Use');assert.equal(uses.length,2);assert.equal(uses[1].disabled,true);uses[0].listeners.click();assert.equal(get('network-ssid').value,'<script>');assert.equal(get('network-security').value,'wpa2');
 state.fallback.active=true;await get('network-refresh').listeners.click();await tick();assert.equal(get('network-fallback-disable').disabled,true);
 get('network-admin-password').value='secret';get('network-wifi-password').value='secret';document.hidden=true;listeners.visibilitychange();assert.equal(get('network-admin-password').value,'');assert.equal(get('network-wifi-password').value,'');assert.equal(timers.size,0);
 assert.equal(requests.filter(r=>r.body?.get('operation')?.includes('connect')).length,0);console.log('PASS initial status only, no idle polling, password-gated saving, body-only secrets, cleared fields, manual scan, safe text and active-hotspot controls');
})().catch(e=>{console.error(e);process.exitCode=1;});
