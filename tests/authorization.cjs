// W5UOK edit 2026-12-29: native and JavaScript form authorization with simulated DOM and HTTPS.
const fs=require('node:fs'),vm=require('node:vm'),assert=require('node:assert/strict');
const all=[],events={},posts=[],requests=[];let document;class E{
 constructor(tag='div'){this.tagName=tag;this.children=[];this.listeners={};this.dataset={};this.value='';this.hidden=false;this.elements={};all.push(this);}
 append(...children){for(const c of children){this.children.push(c);c.parent=this;if(c.name)this.elements[c.name]=c;}}
 remove(){if(this.parent){this.parent.children=this.parent.children.filter(e=>e!==this);if(this.name)delete this.parent.elements[this.name];}}
 setAttribute(n,v){this[n]=v;}addEventListener(n,f,capture=false){(this.listeners[n]??=[]).push({f,capture});}
 querySelector(s){if(s.includes('button'))return this.children.find(c=>c.tagName==='button');return null;}
 showModal(){this.open=true;}close(){this.open=false;this.fire('close');}focus(){document.activeElement=this;}reportValidity(){this.invalid=true;}
 fire(name,extra={}){const event={preventDefault(){this.prevented=true;},stopImmediatePropagation(){this.stopped=true;},currentTarget:this,...extra};for(const {f}of this.listeners[name]||[]){f(event);if(event.stopped)break;}return event;}
 requestSubmit(submitter){const event={submitter,currentTarget:this,preventDefault(){this.prevented=true;},stopImmediatePropagation(){this.stopped=true;}};const list=this.listeners.submit||[];for(const phase of [true,false]){for(const {f,capture}of list.filter(l=>l.capture===phase)){f(event);if(event.stopped)break;}if(event.stopped)break;}if(!event.prevented)posts.push(Object.fromEntries(this.children.filter(c=>c.name).map(c=>[c.name,c.value])));}
}
const native=new E('form'),save=new E('button');save.textContent='Save station settings';native.dataset.nmAuthorize='nodemin';native.append(save);
const wire=new E('form'),reveal=new E('button');wire.id='wg-key-form';wire.hidden=true;wire.dataset.nmAuthorize='nodemin';reveal.textContent='View key for 60 seconds';wire.append(reveal);
const get=id=>all.find(e=>e.id===id)||Object.assign(new E(),{id});for(const id of ['wireguard-module','wg-message','wg-private-key','wg-hide','wg-information','wg-refresh','wg-reveal'])get(id);get('wireguard-module').dataset.csrf='fixture';
document={body:new E('body'),hidden:false,hasFocus:()=>true,activeElement:null,createElement:t=>new E(t),getElementById:get,querySelectorAll:s=>s.includes('form[data-')?[native,wire]:[],addEventListener:(n,f)=>(events[n]??=[]).push(f)};document.body.dataset.preview='false';
const context={document,window:{addEventListener:(n,f)=>(events[n]??=[]).push(f)},URLSearchParams,FormData:class{constructor(form){return form.children.filter(c=>c.name).map(c=>[c.name,c.value]);}},AbortController,Date,setTimeout:()=>1,clearTimeout(){},fetch:async(url,o)=>{requests.push(o);return{ok:true,json:async()=>o.method==='GET'?{ok:true,status:{available:true},message:'Ready'}:{ok:true,private_key:Buffer.alloc(32,65).toString('base64')}};}};
vm.runInNewContext(fs.readFileSync(__dirname+'/../web/assets/authorization.js','utf8'),context);vm.runInNewContext(fs.readFileSync(__dirname+'/../web/assets/wireguard.js','utf8'),context);
const tick=()=>new Promise(r=>setImmediate(r));
(async()=>{
 await tick();native.requestSubmit(save);assert.equal(posts.length,0);assert.equal(get('nm-authorization-dialog').open,true);assert.equal(get('nm-authorization-title').textContent,'Save station settings');assert.equal(get('nm-authorization-note').textContent,'Password required: your NodeMin account password.');
 const input=get('nm-authorization-password'),prompt=input.parent; // input belongs directly to dialog form
 prompt.fire('submit');assert.equal(input.invalid,true);assert.equal(posts.length,0);input.value='not submitted';get('nm-authorization-dialog').fire('cancel');assert.equal(input.value,'');assert.equal(posts.length,0);
 native.requestSubmit(save);input.value='fixture NodeMin password';prompt.fire('submit');assert.equal(posts.length,1);assert.equal(posts[0].current_password,'fixture NodeMin password');assert.equal(native.elements.current_password,undefined);assert.equal(input.value,'');assert.equal(get('nm-authorization-dialog').open,false);
 get('wg-reveal').fire('click');assert.equal(get('nm-authorization-dialog').open,true);assert.equal(requests.length,1);assert.equal(get('wg-private-key').hidden,true);input.value='fixture key password';prompt.fire('submit');await tick();assert.equal(requests.length,2);assert.equal(requests[1].body.get('current_password'),'fixture key password');assert.equal(requests[1].body.get('operation'),'wireguard-key');assert.equal(wire.elements.current_password,undefined);assert.equal(get('wg-private-key').hidden,false);
 native.requestSubmit(save);input.value='private draft';document.hidden=true;for(const f of events.visibilitychange)f();assert.equal(input.value,'');assert.equal(get('nm-authorization-dialog').open,false);assert.equal(posts.length,1);
 assert.equal(fs.readFileSync(__dirname+'/../web/assets/authorization.js','utf8').includes('localStorage'),false);console.log('PASS native submit, validation, Cancel/Escape, NodeMin label, temporary password field cleanup, WireGuard interception and hidden-page cancellation');
})().catch(e=>{console.error(e);process.exitCode=1;});
