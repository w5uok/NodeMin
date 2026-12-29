// W5UOK edit 2026-12-29: independent, normalized NodeMin status format.
const assert=require('node:assert/strict');
const {normalize,received,radioState}=require('../web/assets/nodemin.js');
const report=(rows,extra={})=>JSON.stringify({node:'1999',rx:false,tx:true,links:rows,sampled_utc:new Date().toISOString(),...extra});
let count=0;function test(name,fn){fn();count++;console.log('PASS '+name);}
test('recognizes local flags and normalized link fields',()=>{
  const value=normalize(report([{number:'1998',name:'Hub',direction:'Inbound',active:null,mode:'Connected',elapsed:'00:01'}]),'1999');
  assert.equal(value.rx,false);assert.equal(value.tx,true);assert.equal(value.rows.length,1);assert.equal(value.rows[0].mode,'Connected');
});
test('absent flags are unknown, not idle',()=>{const value=normalize(report([{number:'1998',active:null}],{rx:null,tx:null}),'1999');assert.equal(value.rx,null);assert.equal(value.tx,null);assert.equal(value.rows[0].active,null);});
test('row cap prevents unbounded table rendering',()=>{const value=normalize(report(Array.from({length:70},(_,i)=>({number:2000+i,name:'Example'}))),'1999');assert.equal(value.rows.length,50);assert.equal(value.capped,true);});
test('malformed, oversized and wrong-node reports are rejected',()=>{assert.throws(()=>normalize('{','1999'));assert.throws(()=>normalize('x'.repeat(262145),'1999'));assert.throws(()=>normalize(report([]),'2000'));assert.throws(()=>normalize(report([]),'1999&x=1'));assert.throws(()=>normalize('{}','1999'));});
test('untrusted labels remain bounded plain text',()=>{const value=normalize(report([{number:2000,name:'<img src=x onerror=alert(1)>'+ 'x'.repeat(300),direction:'<script>'}]),'1999');assert.equal(value.rows[0].name.length,240);assert.equal(value.rows[0].direction,'<script>');});
test('an ASL3 snapshot retains its recorded timestamp',()=>{const value=normalize(report([],{sampled_utc:'2026-12-29T01:00:00Z'}),'1999');assert.equal(value.sampled,'2026-12-29T01:00:00Z');});
test('receive highlight follows the activity flag rather than a zero timer',()=>{assert.equal(received({active:true,last_key_seconds:9}),'Receiving / 00:00:09');assert.equal(received({active:false,last_key_seconds:0}),'00:00:00 ago');assert.equal(received({active:null,last_key_seconds:0}),'00:00:00 ago');assert.equal(received({active:true,last_key_seconds:null}),'Receiving');assert.equal(radioState(false,true),'PTT-Keyed');assert.equal(radioState(true,false),'COS-Keyed');assert.equal(radioState(true,true),'COS + PTT-Keyed');assert.equal(radioState(null,null),'Unknown');assert.equal(radioState(false,false),'Idle');});
console.log(count+' status adapter checks passed.');
