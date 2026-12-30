'use strict';
// W5UOK edit 2026-12-30: DOM fixtures only; report fetch never submits firewall changes.
const fs=require('fs'),vm=require('vm'),assert=require('assert');
let main={ready:false,replaceWith(n){this.replaced=n;}},status={textContent:''},retry={hidden:true},calls=0,click,resolve;
const ready={ready:true};const document={querySelector(s){if(s==='main[data-firewall-ready]')return main;if(s==='main[data-firewall-ready="false"]')return main.ready?null:main;return null;},getElementById(id){return id==='firewall-loading-status'?status:retry;},importNode:n=>n,addEventListener:(n,f)=>{if(n==='click')click=f;}};
class Parser{parseFromString(){return{querySelector:s=>s==='main[data-firewall-ready="true"]'?ready:null};}}
vm.runInNewContext(fs.readFileSync('web/assets/firewall-report.js','utf8'),{document,DOMParser:Parser,AbortController,setTimeout:()=>1,clearTimeout(){},fetch:(url,options)=>{calls++;assert.equal(url,'system-firewall.php?report=1');assert.equal(options.credentials,'same-origin');assert.equal(options.cache,'no-store');assert.equal(options.method,undefined);return new Promise(r=>{resolve=r;});}});
(async()=>{assert.equal(calls,1);assert(!main.replaced);click({target:{closest:()=>true},preventDefault(){}});assert.equal(calls,1);resolve({ok:true,redirected:false,text:async()=>'<main></main>'});await new Promise(r=>setImmediate(r));assert.equal(main.replaced,ready);console.log('PASS shell remains visible while one read-only request runs; duplicate requests suppressed; authenticated report replaces content');})().catch(e=>{console.error(e);process.exitCode=1;});
