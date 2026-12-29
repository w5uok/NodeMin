// W5UOK edit 2026-12-29: state/lifecycle tests with simulated microphone APIs.
const fs = require('node:fs');
const vm = require('node:vm');
const assert = require('node:assert/strict');
const source = fs.readFileSync(require('node:path').join(__dirname, '../web/assets/recorder.js'), 'utf8');
const settle = () => new Promise(resolve => setImmediate(resolve));
function fixture({secure = true, permissionPending = false} = {}) {
  const elements = new Map();
  function element() {
    return {disabled:false, hidden:true, value:'', textContent:'', listeners:{}, classList:{toggle(){}},
      addEventListener(name, fn){this.listeners[name]=fn;}, removeAttribute(name){delete this[name];},
      pause(){}, load(){}, replaceChildren(){}, add(){}, click(){return this.listeners.click?.();}};
  }
  const document = {hidden:false, listeners:{}, getElementById(id){if(!elements.has(id))elements.set(id,element());return elements.get(id);},addEventListener(name,fn){this.listeners[name]=fn;}};
  const intervals = new Map(), timeouts = new Map(), recorders = [], tracks = [];
  let clock = 0, nextId = 0, captureCalls = 0, urls = 0, revoked = 0, resolveCapture, authenticated = true;
  const pending = new Promise(resolve => {resolveCapture=resolve;});
  const track = {stopped:0, addEventListener(){},stop(){this.stopped++;}};
  const stream = {getTracks:()=>[track]}; tracks.push(track);
  class MediaRecorder {
    static isTypeSupported(type){return type.startsWith('audio/webm');}
    constructor(stream, options){this.state='inactive';this.mimeType=options.mimeType;recorders.push(this);}
    start(){this.state='recording';}
    stop(){this.state='inactive';queueMicrotask(()=>{this.ondataavailable?.({data:new Blob(['voice'])});this.onstop?.();});}
  }
  const window = {isSecureContext:secure, listeners:{},addEventListener(name,fn){this.listeners[name]=fn;}};
  const context = {window, document, navigator:{mediaDevices:{getUserMedia:async()=>{captureCalls++;return permissionPending?pending:stream;},enumerateDevices:async()=>[]}},
    MediaRecorder, Blob, Option:class{constructor(label,value){this.label=label;this.value=value;}},
    URL:{createObjectURL(){urls++;return 'blob:local-voice';},revokeObjectURL(){revoked++;}},
    AbortController, performance:{now:()=>clock},requestAnimationFrame:()=>++nextId,cancelAnimationFrame(){},
    setInterval(fn,delay){const id=++nextId;intervals.set(id,{fn,delay});return id;},clearInterval:id=>intervals.delete(id),
    setTimeout(fn,delay){const id=++nextId;timeouts.set(id,{fn,delay});return id;},clearTimeout:id=>timeouts.delete(id),
    fetch:async()=>({ok:authenticated,json:async()=>({authorized:authenticated})})};
  vm.runInNewContext(source, context);
  const get=id=>document.getElementById(id);
  return {get, document, window, tracks, recorders, intervals, timeouts,
    captureCalls:()=>captureCalls, urls:()=>urls, revoked:()=>revoked,
    setClock:n=>{clock=n;}, resolve:()=>resolveCapture(stream), denySession:()=>{authenticated=false;},
    poll:()=>[...intervals.values()].find(timer=>timer.delay===30000).fn()};
}
(async()=>{
  let count = 0;
  async function test(name, fn){await fn();count++;console.log('PASS '+name);}
  await test('no microphone or server audio work before a user action', async()=>{
    const f=fixture(); assert.equal(f.captureCalls(),0); assert.equal(f.get('record').disabled,false);
    assert.equal(f.intervals.size,1); assert.equal([...f.intervals.values()][0].delay,30000);
  });
  await test('insecure origin disables recording', async()=>{const f=fixture({secure:false});assert.equal(f.get('record').disabled,true);assert.match(f.get('notice').textContent,/HTTPS/);});
  await test('record stop review and discard release the microphone and blob', async()=>{
    const f=fixture(); await f.get('record').click(); assert.equal(f.get('record').disabled,true);
    f.get('stop').click();await settle();assert.ok(f.tracks[0].stopped>0);assert.equal(f.get('playback-panel').hidden,false);
    assert.match(f.get('download').download,/\.webm$/);assert.equal(f.intervals.size,1);
    f.get('discard').click();assert.equal(f.revoked(),1);assert.equal(f.get('playback-panel').hidden,true);
  });
  await test('cancelled permission request closes a late microphone stream', async()=>{
    const f=fixture({permissionPending:true});const pending=f.get('record').click();f.get('stop').click();f.resolve();await pending;
    assert.ok(f.tracks[0].stopped>0);assert.equal(f.recorders.length,0);assert.equal(f.urls(),0);
  });
  await test('60-second timeout finishes recording', async()=>{
    const f=fixture();await f.get('record').click();f.setClock(60001);[...f.intervals.values()].find(t=>t.delay===250).fn();await settle();
    assert.ok(f.tracks[0].stopped>0);assert.match(f.get('record-status').textContent,/limit/);
  });
  await test('oversize recording is discarded rather than offered for download', async()=>{
    const f=fixture();await f.get('record').click();f.recorders[0].ondataavailable({data:{size:4*1024*1024+1}});await settle();
    assert.equal(f.urls(),0);assert.match(f.get('notice').textContent,/4 MiB/);
  });
  await test('hiding the page stops capture', async()=>{
    const f=fixture();await f.get('record').click();f.document.hidden=true;f.document.listeners.visibilitychange();await settle();assert.ok(f.tracks[0].stopped>0);
  });
  await test('failed login check stops capture, discards audio, and locks controls', async()=>{
    const f=fixture();await f.get('record').click();f.denySession();await f.poll();await settle();
    assert.ok(f.tracks[0].stopped>0);assert.equal(f.get('record').disabled,true);assert.equal(f.urls(),0);assert.equal(f.timeouts.size,0);
  });
  console.log(count+' recording lifecycle checks passed.');
})().catch(error=>{console.error(error);process.exitCode=1;});
