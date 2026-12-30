// W5UOK edit 2026-12-29: state/lifecycle tests with simulated microphone APIs.
const fs = require('node:fs');
const vm = require('node:vm');
const assert = require('node:assert/strict');
const source = fs.readFileSync(require('node:path').join(__dirname, '../web/assets/recorder.js'), 'utf8');
const settle = () => new Promise(resolve => setImmediate(resolve));
function fixture({secure = true, permissionPending = false, workerFails=false, picker = true, saveError = null, decodeError = false, sinkSupport = true, sinkError = false, view = 'radio', radioSources = false} = {}) {
  const elements = new Map();
  function element() {
    return {disabled:false, hidden:true, value:'', textContent:'', listeners:{}, classList:{toggle(){}},
      addEventListener(name, fn){this.listeners[name]=fn;}, removeAttribute(name){delete this[name];},
      showModal(){this.open=true;},close(){this.open=false;},pause(){this.paused=true;}, load(){}, replaceChildren(){}, add(){}, click(){return this.listeners.click?.();}, setSinkId: sinkSupport ? async function(id){if(sinkError)throw Error('output denied');this.sinkId=id;}:undefined};
  }
  const document = {hidden:false,body:{dataset:{view}}, listeners:{}, getElementById(id){if(!elements.has(id))elements.set(id,element());return elements.get(id);},addEventListener(name,fn){this.listeners[name]=fn;}};
  if(radioSources)document.getElementById('record-source').dataset={radioRecording:'true'};
  document.getElementById('radio-input').value='selected-station-mic';
  document.getElementById('radio-output').value='';
  document.getElementById('radio-volume').value='70';
  const staged=[],workerUrls=[];const captureOptions=[];
  const intervals = new Map(), timeouts = new Map(), recorders = [], tracks = [];
  let clock = 0, nextId = 0, captureCalls = 0, urls = 0, revoked = 0, resolveCapture, authenticated = true, lastBlob = null;
  const writes=[], picks=[];let writerClosed=0, writerAborted=0;
  const pending = new Promise(resolve => {resolveCapture=resolve;});
  const track = {stopped:0, addEventListener(){},stop(){this.stopped++;}};
  const stream = {getTracks:()=>[track]}; tracks.push(track);
  class MediaRecorder {
    static isTypeSupported(type){return type.startsWith('audio/webm');}
    constructor(stream, options){this.stream=stream;this.state='inactive';this.mimeType=options.mimeType;recorders.push(this);}
    start(){this.state='recording';}
    stop(){this.state='inactive';queueMicrotask(()=>{this.ondataavailable?.({data:new Blob(['voice'])});this.onstop?.();});}
  }
  const mixConnections=[],destinations=[];class Audio {constructor(){this.sampleRate=16000;}async resume(){}createGain(){return{gain:{value:1},connect(node){return node;}};}createMediaStreamSource(input){return{connect(node){mixConnections.push({input,node});return node;}};}createMediaStreamDestination(){const t={stopped:0,stop(){this.stopped++;},addEventListener(){}};const destination={stream:{getTracks:()=>[t]}};destinations.push(destination);return destination;}async decodeAudioData(){if(decodeError)throw Error('bad recording');return{sampleRate:16000,numberOfChannels:1,length:4,getChannelData:()=>new Float32Array([0,.5,-.5,2])};}async close(){} }
  class Worker {constructor(url){workerUrls.push(url);}postMessage(){queueMicrotask(()=>workerFails?this.onerror?.():this.onmessage?.({data:{audio:new Uint8Array([255,243,128,0]).buffer}}));}terminate(){}}
  const rxTrack={stopped:0,stop(){this.stopped++;},addEventListener(){}},rxStream={getTracks:()=>[rxTrack]};let receiveTaps=0,tapReleased=0,replays=0,endReplay;
  const bridge={connected:false,receive(){receiveTaps++;if(!this.connected)throw Error('Not connected');return{stream:rxStream,release(){tapReleased++;}};},cloneMicrophone(){return null;},play(){replays++;return new Promise(r=>{endReplay=r;});},stopPlayback(){endReplay?.('Radio playback stopped.');}};
  const window = {NodeMinRadioRecording:radioSources?bridge:undefined,Worker,NodeMinRecordings:{stage:async(blob,name)=>{staged.push({blob,name});}},AudioContext:Audio,isSecureContext:secure, listeners:{},addEventListener(name,fn){this.listeners[name]=fn;}};
  if(picker)window.showSaveFilePicker=async options=>{picks.push(options);if(saveError)throw saveError;return{createWritable:async()=>({write:async blob=>writes.push(blob),close:async()=>{writerClosed++;},abort:async()=>{writerAborted++;}})};};
  const context = {window, document, navigator:{mediaDevices:{getUserMedia:async options=>{captureOptions.push(options);captureCalls++;return permissionPending?pending:stream;},enumerateDevices:async()=>[]}},
    MediaRecorder, Blob, ArrayBuffer, Option:class{constructor(label,value){this.label=label;this.value=value;}},
    URL:{createObjectURL(blob){lastBlob=blob;urls++;return 'blob:local-voice';},revokeObjectURL(){revoked++;}},
    AbortController, performance:{now:()=>clock},requestAnimationFrame:()=>++nextId,cancelAnimationFrame(){},
    setInterval(fn,delay){const id=++nextId;intervals.set(id,{fn,delay});return id;},clearInterval:id=>intervals.delete(id),
    setTimeout(fn,delay){const id=++nextId;timeouts.set(id,{fn,delay});return id;},clearTimeout:id=>timeouts.delete(id),
    fetch:async()=>({ok:authenticated,json:async()=>({authorized:authenticated})})};
  vm.runInNewContext(source, context);
  const get=id=>document.getElementById(id);
  return {get, document, window, tracks, recorders, intervals, timeouts,rxStream,rxTrack,mixConnections,receiveTaps:()=>receiveTaps,tapReleased:()=>tapReleased,replays:()=>replays,endReplay:()=>endReplay?.('Radio playback finished.'),setRadio(value){bridge.connected=value;document.listeners[value?'nodemin-radio-connected':'nodemin-radio-disconnected']();},
    blob:()=>lastBlob,writes,picks,staged,workerUrls,captureOptions,writerClosed:()=>writerClosed,writerAborted:()=>writerAborted,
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
    assert.match(f.get('download').download,/\.wav$/);assert.equal(f.intervals.size,1);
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
  await test('saved output has a real PCM WAV header, sample rate, samples and byte count',async()=>{
    const f=fixture();await f.get('record').click();f.get('stop').click();await settle();
    const blob=f.blob();assert.equal(blob.type,'audio/wav');const bytes=await blob.arrayBuffer(),v=new DataView(bytes);
    assert.equal(Buffer.from(bytes).subarray(0,4).toString(),'RIFF');assert.equal(Buffer.from(bytes).subarray(8,12).toString(),'WAVE');
    assert.equal(v.getUint32(4,true),bytes.byteLength-8);assert.equal(v.getUint16(20,true),1);assert.equal(v.getUint16(22,true),1);
    assert.equal(v.getUint32(24,true),16000);assert.equal(v.getUint16(34,true),16);assert.equal(v.getUint32(40,true),8);
    assert.equal(v.getInt16(44,true),0);assert.equal(v.getInt16(46,true),16384);assert.equal(v.getInt16(48,true),-16384);assert.equal(v.getInt16(50,true),32767);
  });
  await test('Save WAV as uses the location picker and writes the same reviewed WAV',async()=>{
    const f=fixture();await f.get('record').click();f.get('stop').click();await settle();await f.get('save-wav').click();
    assert.equal(f.picks.length,1);assert.match(f.picks[0].suggestedName,/\.wav$/);assert.equal(f.picks[0].types[0].accept['audio/wav'][0],'.wav');
    assert.equal(f.writes[0],f.blob());assert.equal(f.writerClosed(),1);assert.match(f.get('notice').textContent,/selected location/);
  });
  await test('cancelled location picker keeps the recording available without writing',async()=>{
    const error=Object.assign(Error('cancelled'),{name:'AbortError'}),f=fixture({saveError:error});await f.get('record').click();f.get('stop').click();await settle();await f.get('save-wav').click();
    assert.equal(f.writes.length,0);assert.equal(f.get('playback-panel').hidden,false);assert.equal(f.get('save-wav').disabled,false);assert.match(f.get('notice').textContent,/cancelled/);
  });
  await test('browsers without a location picker retain the WAV download fallback',async()=>{
    const f=fixture({picker:false});await f.get('record').click();f.get('stop').click();await settle();assert.equal(f.get('save-wav').hidden,true);
    assert.match(f.get('download').download,/\.wav$/);assert.match(f.get('save-note').textContent,/browser download settings/);
  });
  await test('failed WAV decoding never offers a mislabeled compressed recording',async()=>{
    const f=fixture({decodeError:true});await f.get('record').click();f.get('stop').click();await settle();assert.equal(f.urls(),0);assert.match(f.get('notice').textContent,/prepare/);assert.equal(f.get('record').disabled,false);
  });
  await test('recording captures the microphone selected in Talk with your station',async()=>{
    const f=fixture();await f.get('record').click();assert.equal(f.captureOptions[0].audio.deviceId.exact,'selected-station-mic');
  });
  await test('System default microphone omits an exact device constraint',async()=>{
    const f=fixture();f.get('radio-input').value='';await f.get('record').click();assert.equal(f.captureOptions[0].audio.deviceId,undefined);
  });
  await test('playback follows station speaker and volume changes',async()=>{
    const f=fixture();f.get('radio-output').value='realtek-speakers';await f.get('radio-output').listeners.change();
    assert.equal(f.get('playback').sinkId,'realtek-speakers');assert.equal(f.get('playback').volume,.7);
    f.get('radio-volume').value='35';f.get('radio-volume').listeners.input();assert.equal(f.get('playback').volume,.35);
    await f.get('record').click();f.get('stop').click();await settle();assert.equal(f.get('playback').sinkId,'realtek-speakers');
  });
  await test('a failed output route pauses playback and reports the selected-speaker error',async()=>{
    const f=fixture({sinkError:true});await settle();f.get('playback').listeners.play();assert.equal(f.get('playback').paused,true);assert.match(f.get('notice').textContent,/speakers/);
  });
  await test('a browser without output routing supports default speakers and refuses a different selected output',async()=>{
    const f=fixture({sinkSupport:false});await settle();f.get('playback').paused=false;f.get('playback').listeners.play();assert.equal(f.get('playback').paused,false);
    f.get('radio-output').value='other';await f.get('radio-output').listeners.change();f.get('playback').listeners.play();assert.equal(f.get('playback').paused,true);
  });
  await test('changing the station microphone stops the current recording',async()=>{
    const f=fixture();await f.get('record').click();f.get('radio-input').listeners.change();await settle();assert.ok(f.tracks[0].stopped>0);assert.match(f.get('record-status').textContent,/microphone changed/);
  });
  await test('announcement recorder exports a local WAV using its own device selectors',async()=>{
    const f=fixture({view:'voice-announcements'});f.get('radio-output').value='announcement-speakers';await f.get('radio-output').listeners.change();await f.get('record').click();f.get('stop').click();await settle();
    assert.equal(f.captureOptions[0].audio.deviceId.exact,'selected-station-mic');assert.equal(f.get('playback').sinkId,'announcement-speakers');assert.equal(f.blob().type,'audio/wav');assert.match(f.get('notice').textContent,/Record and review/);
  });
  await test('review pauses when leaving either recorder page',async()=>{for(const view of ['radio','voice-announcements']){const f=fixture({view});await f.get('record').click();f.get('stop').click();await settle();f.get('playback').paused=false;f.document.hidden=true;f.document.listeners.visibilitychange();assert.equal(f.get('playback').paused,true);}});
  await test('a live radio connection blocks recording and cancels an active capture',async()=>{
    const f=fixture();f.document.listeners['nodemin-radio-connected']();await f.get('record').click();assert.equal(f.captureCalls(),0);assert.equal(f.get('record').disabled,true);f.document.listeners['nodemin-radio-disconnected']();await f.get('record').click();f.document.listeners['nodemin-radio-connected']();await settle();assert.ok(f.tracks[0].stopped>0);assert.equal(f.get('record').disabled,true);assert.equal(f.get('playback-panel').hidden,true);
  });
  await test('MP3 choice produces an audio/mpeg file and stages it without a radio operation',async()=>{const f=fixture();f.get('record-format').value='mp3';await f.get('record').click();assert.equal(f.get('record-format').disabled,true);f.get('stop').click();await settle();await settle();assert.equal(f.blob().type,'audio/mpeg');assert.match(f.get('download').download,/\.mp3$/);assert.equal(f.workerUrls.length,1);assert.equal(f.staged.length,1);assert.equal(f.staged[0].blob.type,'audio/mpeg');await f.get('save-wav').click();assert.equal(f.picks[0].types[0].accept['audio/mpeg'][0],'.mp3');});
  await test('MP3 encoder failure preserves an honestly named WAV rather than losing or mislabeling the recording',async()=>{const f=fixture({workerFails:true});f.get('record-format').value='mp3';await f.get('record').click();f.get('stop').click();await settle();await settle();assert.equal(f.blob().type,'audio/wav');assert.match(f.get('download').download,/\.wav$/);assert.match(f.get('notice').textContent,/WAV copy/);});
  await test('download control stays visible before recording but has no stale file URL',async()=>{const f=fixture();assert.equal(f.get('download').hidden,false);assert.equal(f.get('download').href,undefined);});
  await test('Web Radio incoming source records the receive stream without requesting a microphone',async()=>{const f=fixture({radioSources:true});f.get('record-source').value='incoming';f.get('record-source').listeners.change();assert.equal(f.get('record').disabled,true);f.setRadio(true);assert.equal(f.get('record').disabled,false);await f.get('record').click();assert.equal(f.captureCalls(),0);assert.equal(f.recorders[0].stream,f.rxStream);f.get('stop').click();await settle();assert.equal(f.get('playback-panel').hidden,false);assert.ok(f.tapReleased()>0);assert.equal(f.replays(),0);});
  await test('Web Radio both mixes microphone and receive audio into an isolated recording destination',async()=>{const f=fixture({radioSources:true});f.setRadio(true);f.get('record-source').value='both';await f.get('record').click();assert.equal(f.captureCalls(),1);assert.equal(f.receiveTaps(),1);assert.equal(f.mixConnections.length,2);assert(f.mixConnections.some(x=>x.input===f.rxStream));assert.notEqual(f.recorders[0].stream,f.rxStream);f.get('stop').click();await settle();assert.ok(f.tracks[0].stopped>0);assert.ok(f.tapReleased()>0);assert.equal(f.replays(),0);});
  await test('Web Radio microphone recording remains available while receive is connected',async()=>{const f=fixture({radioSources:true});f.setRadio(true);await f.get('record').click();assert.equal(f.captureCalls(),1);assert.equal(f.receiveTaps(),0);f.get('stop').click();await settle();assert.equal(f.get('playback-panel').hidden,false);f.get('playback').paused=false;f.get('playback').listeners.play();assert.equal(f.get('playback').paused,false);});
  await test('disconnecting receive finishes incoming capture and preserves review',async()=>{const f=fixture({radioSources:true});f.setRadio(true);f.get('record-source').value='incoming';await f.get('record').click();f.setRadio(false);await settle();assert.equal(f.get('playback-panel').hidden,false);assert.match(f.get('record-status').textContent,/disconnected/);assert.equal(f.replays(),0);});
  await test('Web Radio transmit requires explicit confirmation; cancel and normal review never replay',async()=>{const f=fixture({radioSources:true});f.setRadio(true);await f.get('record').click();f.get('stop').click();await settle();f.get('playback').listeners.play();assert.equal(f.replays(),0);f.get('record-radio-play').click();assert.equal(f.get('record-radio-dialog').open,true);assert.equal(f.replays(),0);f.get('record-radio-cancel').click();assert.equal(f.get('record-radio-dialog').open,false);f.get('record-radio-play').click();const p=f.get('record-radio-confirm').click();assert.equal(f.replays(),1);assert.equal(f.get('record').disabled,true);f.get('record-radio-stop').click();await p;assert.equal(f.get('record-radio-stop').disabled,true);});
  await test('announcement recorder has no Web Radio source or transmit behavior',async()=>{const f=fixture({radioSources:true,view:'voice-announcements'});f.get('record-source').value='incoming';await f.get('record').click();assert.equal(f.captureCalls(),1);assert.equal(f.receiveTaps(),0);assert.equal(f.get('record-radio-play').listeners.click,undefined);f.get('stop').click();await settle();assert.equal(f.replays(),0);});
  await test('cancelled Both permission promptly detaches receive and stops a late microphone',async()=>{const f=fixture({radioSources:true,permissionPending:true});f.setRadio(true);f.get('record-source').value='both';const p=f.get('record').click();await settle();f.get('stop').click();assert.ok(f.tapReleased()>0);f.resolve();await p;assert.ok(f.tracks[0].stopped>0);assert.equal(f.recorders.length,0);assert.equal(f.replays(),0);});
  console.log(count+' recording lifecycle checks passed.');
})().catch(error=>{console.error(error);process.exitCode=1;});
