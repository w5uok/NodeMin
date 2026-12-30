'use strict';
// W5UOK edit 2026-12-29: bounded browser-local recording; no radio transport.
(() => {
  const byId = id => document.getElementById(id);
  const controls = Object.fromEntries(['record', 'stop', 'discard', 'notice', 'elapsed', 'record-status', 'level', 'playback', 'playback-panel', 'download', 'save-wav', 'save-note'].map(id => [id, byId(id)]));
  // W5UOK edit 2026-12-29: recording and playback share the station's selected devices.
  const stationInput=byId('radio-input'),stationOutput=byId('radio-output'),stationVolume=byId('radio-volume');
  // W5UOK edit 2026-12-29: reuse this recorder on Voice Announcements with its local device selectors.
  const deviceArea=document.body?.dataset?.view==='voice-announcements'?'Record and review':'Talk with your station';
  let outputReady=false,outputVersion=0,outputQueue=Promise.resolve();
  function playbackVolume(){const n=Number(stationVolume.value);controls.playback.volume=Number.isFinite(n)?Math.max(0,Math.min(1,n/100)):.7;}
  function routePlayback(){
    const version=++outputVersion,id=stationOutput.value||'';outputReady=false;controls.playback.pause();playbackVolume();
    outputQueue=outputQueue.catch(()=>false).then(async()=>{
      if(version!==outputVersion)return false;
      try{
        if(typeof controls.playback.setSinkId==='function')await controls.playback.setSinkId(id);
        else if(id)throw Error('Output selection unavailable');
        if(version!==outputVersion)return false;outputReady=true;return true;
      }catch(_){if(version===outputVersion)notice('Cannot play through the selected speakers. Choose System default speakers above or allow audio device access.',true);return false;}
    });return outputQueue;
  }
  // W5UOK edit 2026-12-30: new capture/play-over-radio controls exist only on Web Radio.
  const sourceSelect=byId('record-source'),radioSources=document.body?.dataset?.view==='radio'&&sourceSelect?.dataset?.radioRecording==='true';
  const radioPlay=radioSources?byId('record-radio-play'):null,radioStop=radioSources?byId('record-radio-stop'):null,radioDialog=radioSources?byId('record-radio-dialog'):null;
  let sourceCleanup=null,replaying=false;if(radioSources)sourceSelect.value='microphone';
  const recordingSource=()=>radioSources&&['incoming','both'].includes(sourceSelect.value)?sourceSelect.value:'microphone';
  const liveBlocks=()=>radioConnected&&!radioSources;
  const formatSelect=byId('record-format');if(formatSelect)formatSelect.value='wav';let cancelEncoding=null;
  const maximumSeconds = 60, maximumBytes = 4 * 1024 * 1024;
  let state = 'idle', stream = null, recorder = null, audioContext = null;
  let chunks = [], size = 0, objectUrl = null, tick = null, meterFrame = null;
  let savedBlob = null, savedName = '', saving = false;
  const Audio = window.AudioContext || window.webkitAudioContext;
  const canPickSave = typeof window.showSaveFilePicker === 'function';
  let started = 0, generation = 0, lastMeter = 0, locked = false, radioConnected = false;
  const supported = window.isSecureContext && !!navigator.mediaDevices?.getUserMedia && typeof MediaRecorder !== 'undefined' && !!Audio;

  function notice(message, error = false) {
    controls.notice.textContent = message;
    controls.notice.classList.toggle('error', error);
  }
  function buttons() {
    if(formatSelect)formatSelect.disabled=saving||replaying||state!=='idle'||!!savedBlob;
    if(radioSources){sourceSelect.disabled=saving||replaying||state!=='idle'||!!savedBlob;const label=byId('record-level-label');if(label)label.textContent=recordingSource()==='incoming'?'Incoming audio level':recordingSource()==='both'?'Combined audio level':'Microphone level';radioPlay.disabled=!savedBlob||!radioConnected||locked||saving||replaying||state!=='idle';radioStop.disabled=!replaying;}
    controls.download.hidden=false;controls.download.setAttribute?.('aria-disabled',savedBlob?'false':'true');controls.download.tabIndex=savedBlob?0:-1;if(controls.download.style)controls.download.style.opacity=savedBlob?'':'.55';controls.download.textContent='Download file';
    controls.record.disabled = !supported || locked || saving || replaying || liveBlocks() || (radioSources&&recordingSource()!=='microphone'&&!radioConnected) || state !== 'idle';
    controls.stop.disabled = !['requesting', 'recording'].includes(state);
    controls.discard.disabled = !objectUrl || saving || replaying || state !== 'idle';
    controls['save-wav'].hidden = !canPickSave;
    controls['save-wav'].disabled = !savedBlob || saving || replaying || locked || state !== 'idle';
  }
  function releaseMicrophone() {
    if (tick !== null) clearInterval(tick);
    if (meterFrame !== null) cancelAnimationFrame(meterFrame);
    tick = meterFrame = null;
    if (stream) stream.getTracks().forEach(track => track.stop());
    stream = null;
    sourceCleanup?.();sourceCleanup=null;
    if (audioContext) audioContext.close().catch(() => {});
    audioContext = null;
    controls.level.value = 0;
  }
  function discard() {
    controls.playback.pause();
    controls.playback.removeAttribute('src');
    controls.playback.load();
    controls.download.removeAttribute('href');
    if (objectUrl) URL.revokeObjectURL(objectUrl);
    objectUrl = null; savedBlob = null; savedName = '';
    controls['playback-panel'].hidden = true;
    chunks = []; size = 0;
    buttons();
  }
  function stop(message = 'Recording stopped. Review your audio below.') {
    if(radioSources&&replaying)window.NodeMinRadioRecording?.stopPlayback();
    if (state === 'processing') {
      generation++;cancelEncoding?.();state = 'idle';
    } else if (state === 'requesting') {
      generation++;
      state = 'idle';
      controls['record-status'].textContent = 'Microphone request cancelled.';
    } else if (state === 'recording') {
      state = 'stopping';
      controls['record-status'].textContent = message;
      if (recorder?.state !== 'inactive') recorder.stop();
    }
    releaseMicrophone();
    buttons();
  }
  function meter() {
    try {
      const Audio = window.AudioContext || window.webkitAudioContext;
      if (!Audio) return;
      audioContext = new Audio();
      const analyser = audioContext.createAnalyser();
      analyser.fftSize = 256;
      audioContext.createMediaStreamSource(stream).connect(analyser);
      const data = new Uint8Array(analyser.fftSize);
      const update = time => {
        if (state !== 'recording') return;
        if (time - lastMeter >= 100) {
          analyser.getByteTimeDomainData(data);
          let sum = 0;
          for (const value of data) sum += ((value - 128) / 128) ** 2;
          controls.level.value = Math.min(1, Math.sqrt(sum / data.length) * 3);
          lastMeter = time;
        }
        meterFrame = requestAnimationFrame(update);
      };
      meterFrame = requestAnimationFrame(update);
      audioContext.resume().catch(() => {});
    } catch (_) { /* Recording still works if the optional level meter fails. */ }
  }
  // W5UOK edit 2026-12-29: actual PCM WAV encoding in the browser; no server conversion or upload.
  async function asWav(compressed) {
    const decoder = new Audio({sampleRate:16000});
    try {
      const audio = await decoder.decodeAudioData(await compressed.arrayBuffer());
      if (audio.sampleRate !== 16000 || audio.numberOfChannels < 1 || audio.numberOfChannels > 2 || !audio.length) throw Error('Invalid decoded recording');
      const frames = Math.min(audio.length, maximumSeconds * 16000);
      const bytes = new ArrayBuffer(44 + frames * 2), view = new DataView(bytes);
      const word = (offset, text) => {for (let i=0;i<text.length;i++) view.setUint8(offset+i,text.charCodeAt(i));};
      word(0,'RIFF');view.setUint32(4,36+frames*2,true);word(8,'WAVE');word(12,'fmt ');
      view.setUint32(16,16,true);view.setUint16(20,1,true);view.setUint16(22,1,true);
      view.setUint32(24,16000,true);view.setUint32(28,32000,true);view.setUint16(32,2,true);view.setUint16(34,16,true);
      word(36,'data');view.setUint32(40,frames*2,true);
      const channels=Array.from({length:audio.numberOfChannels},(_,i)=>audio.getChannelData(i));
      for(let i=0;i<frames;i++){let value=0;for(const channel of channels)value+=channel[i];value=Math.max(-1,Math.min(1,value/channels.length));if(!Number.isFinite(value))value=0;view.setInt16(44+i*2,Math.round(value*(value<0?32768:32767)),true);}
      return new Blob([bytes],{type:'audio/wav'});
    } finally {await decoder.close().catch(()=>{});}
  }
  // W5UOK edit 2026-12-30: MP3 runs in an optional browser worker; no Pi encoding workload.
  async function asMp3(wav){const bytes=await wav.arrayBuffer();return new Promise((resolve,reject)=>{if(typeof window.Worker!=='function'){reject(Error('MP3 worker unavailable'));return;}const worker=new window.Worker('assets/recording-mp3-worker.js?v=1');let done=false;const finish=(error,audio)=>{if(done)return;done=true;clearTimeout(timer);worker.terminate();cancelEncoding=null;if(error)reject(error);else resolve(new Blob([audio],{type:'audio/mpeg'}));};const timer=setTimeout(()=>finish(Error('MP3 timed out')),30000);cancelEncoding=()=>finish(Error('Cancelled'));worker.onerror=()=>finish(Error('MP3 worker failed'));worker.onmessage=({data})=>{if(data.error||!(data.audio instanceof ArrayBuffer))finish(Error('MP3 failed'));else finish(null,data.audio);};worker.postMessage(bytes,[bytes]);});}
  // W5UOK edit 2026-12-29: native Save As picker when supported; ordinary WAV download remains available.
  async function saveWav() {
    if (!canPickSave || !savedBlob || saving || locked || state !== 'idle') return;
    const blob=savedBlob, name=savedName;let writer=null;saving=true;buttons();
    try {
      const handle=await window.showSaveFilePicker({id:'nodemin-recordings',suggestedName:name,types:[savedName.endsWith('.mp3')?{description:'MP3 audio',accept:{'audio/mpeg':['.mp3']}}:{description:'WAV audio',accept:{'audio/wav':['.wav']}}]});
      if(locked || savedBlob!==blob) return;
      writer=await handle.createWritable();await writer.write(blob);await writer.close();writer=null;
      notice((name.endsWith('.mp3')?'MP3':'WAV')+' recording saved to your selected location.');
    } catch(error) {
      if(writer)await writer.abort().catch(()=>{});
      notice(error.name==='AbortError'?'Save cancelled. Your recording is still available.':'Could not save there. Try another location or use Download file.',error.name!=='AbortError');
    } finally {saving=false;buttons();}
  }
  async function openRadioSource(source,selected){
    let local=null,tap=null,mix=null,destination=null;const release=()=>{local?.getTracks().forEach(t=>t.stop());tap?.release();if(destination)destination.stream.getTracks().forEach(t=>t.stop());mix?.close().catch(()=>{});};sourceCleanup=release;
    try{if(source!=='microphone'){const bridge=window.NodeMinRadioRecording;if(!bridge?.connected)throw Error('Connect receive audio before recording Incoming node audio or Both.');tap=bridge.receive();await tap.ready;}
      if(source!=='incoming')local=window.NodeMinRadioRecording?.cloneMicrophone()||await navigator.mediaDevices.getUserMedia({video:false,audio:{channelCount:1,echoCancellation:true,...(selected?{deviceId:{exact:selected}}:{})}});
      if(source==='microphone')return{stream:local,release};if(source==='incoming')return{stream:tap.stream,release};
      mix=new Audio();destination=mix.createMediaStreamDestination();for(const input of[local,tap.stream]){const gain=mix.createGain();gain.gain.value=.5;mix.createMediaStreamSource(input).connect(gain).connect(destination);}await mix.resume();return{stream:destination.stream,release};
    }catch(error){release();throw error;}
  }
  async function record() {
    if (!supported || locked || saving || replaying || liveBlocks() || (radioSources&&recordingSource()!=='microphone'&&!radioConnected) || state !== 'idle') return;
    const request = ++generation,format=formatSelect?.value==='mp3'?'mp3':'wav';
    discard(); controls.elapsed.textContent = '00:00 / 01:00'; state = 'requesting'; buttons();
    controls['record-status'].textContent = 'Waiting for microphone permission...';
    try {
      const selected = stationInput.value;
      const capture=radioSources?await openRadioSource(recordingSource(),selected):{stream:await navigator.mediaDevices.getUserMedia({video: false, audio: {channelCount: 1, echoCancellation: true, ...(selected ? {deviceId: {exact: selected}} : {})}})};
      const opened=capture.stream;
      if (request !== generation || locked || document.hidden) {
        opened.getTracks().forEach(track => track.stop());capture.release?.();
        if (request === generation) { state = 'idle'; buttons(); }
        return;
      }
      stream = opened;sourceCleanup=capture.release||null;
      const mimeType = ['audio/webm;codecs=opus', 'audio/mp4', 'audio/ogg;codecs=opus'].find(type => MediaRecorder.isTypeSupported(type));
      recorder = new MediaRecorder(stream, {audioBitsPerSecond: 64000, ...(mimeType ? {mimeType} : {})});
      const active = recorder;
      let failed = false;
      active.ondataavailable = event => {
        if (!event.data.size || failed) return;
        size += event.data.size;
        if (size > maximumBytes) {
          failed = true; chunks = [];
          stop('Recording discarded: the browser exceeded the size limit.');
          notice('Recording exceeded the 4 MiB limit. Please make a shorter recording.', true);
          return;
        }
        chunks.push(event.data);
      };
      active.onerror = () => {
        failed = true; chunks = [];
        notice('The browser could not finish recording. Please try again.', true);
        stop('Recording failed.');
      };
      active.onstop = async () => {
        releaseMicrophone();
        const parts=chunks;chunks=[];size=0;recorder=null;
        if(failed || !parts.length || locked || request!==generation){if(state==='stopping'||request===generation)state='idle';buttons();return;}
        state='processing';buttons();notice('Preparing your '+format.toUpperCase()+' recording...');
        try {
          const wav=await asWav(new Blob(parts,{type:active.mimeType}));let blob=wav,extension=format,fallback=false;if(format==='mp3'){try{blob=await asMp3(wav);}catch(_){extension='wav';fallback=true;if(formatSelect)formatSelect.value='wav';}}
          if(request!==generation || locked || liveBlocks())return;
          savedBlob=blob;savedName='nodemin-recording-'+new Date().toISOString().replace(/[:.]/g,'-')+'.'+extension;
          objectUrl=URL.createObjectURL(blob);controls.playback.src=objectUrl;
          controls.download.href=objectUrl;controls.download.download=savedName;
          controls['playback-panel'].hidden=false;
          void window.NodeMinRecordings?.stage(blob,savedName);
          const routed=await routePlayback();
          if(request!==generation || locked || liveBlocks())return;
          if(routed)notice((fallback?'MP3 could not be prepared; a correctly labeled WAV copy is ready instead. ':extension.toUpperCase()+' ready. ')+'Playback uses the speakers selected in '+deviceArea+'.');
        } catch(_) {if(request===generation)notice('Could not prepare this recording. Please record again.',true);}
        finally {if(request===generation)state='idle';buttons();}
      };
      stream.getTracks().forEach(track => track.addEventListener('ended', () => stop('Microphone disconnected.')));
      recorder.start(1000); started = performance.now(); state = 'recording';
      controls['record-status'].textContent = radioSources?'Recording '+(recordingSource()==='incoming'?'incoming node audio':recordingSource()==='both'?'microphone and incoming node audio':'microphone')+' locally. Recording does not activate PTT.':'Recording locally. Nothing is being transmitted.';
      notice('Recording is local to your browser. This recording is not transmitted.');
      buttons(); meter();
      tick = setInterval(() => {
        const seconds = Math.min(maximumSeconds, Math.floor((performance.now() - started) / 1000));
        controls.elapsed.textContent = `${String(Math.floor(seconds / 60)).padStart(2, '0')}:${String(seconds % 60).padStart(2, '0')} / 01:00`;
        if (performance.now() - started >= maximumSeconds * 1000) stop('60-second recording limit reached.');
      }, 250);
    } catch (error) {
      if (request !== generation) return;
      releaseMicrophone(); recorder = null; state = 'idle';
      controls['record-status'].textContent = 'Microphone is off.';
      notice(radioSources&&error.name!=='NotAllowedError'?error.message:error.name === 'NotAllowedError' ? 'Microphone permission was denied. Allow microphone access in your browser settings.' : 'Microphone unavailable. Check the selected input and browser permissions.', true);
      buttons();
    }
  }
  async function session() {
    if (document.hidden || locked) return;
    const controller = new AbortController();
    const timeout = setTimeout(() => controller.abort(), 8000);
    try {
      const response = await fetch('index.php?api=session', {credentials: 'same-origin', cache: 'no-store', signal: controller.signal});
      if (!response.ok || !(await response.json()).authorized) throw new Error('Session unavailable');
    } catch (_) {
      locked = true; generation++;
      stop('Recording stopped because the login could not be verified.');
      discard();
      notice('Login could not be verified. Return to NodeMin, sign in, and reload this page.', true);
      buttons();
    } finally { clearTimeout(timeout); }
  }
  // W5UOK edit 2026-12-29: keep local recording separate from live radio microphone use.
  document.addEventListener('nodemin-radio-connected',()=>{radioConnected=true;if(!radioSources){generation++;stop('Recording stopped for the live radio connection.');discard();}buttons();});
  document.addEventListener('nodemin-radio-disconnected',()=>{radioConnected=false;if(radioSources&&recordingSource()!=='microphone'&&['requesting','recording'].includes(state))stop('Node disconnected. Review the audio already recorded.');buttons();});
  if(radioSources){
    document.addEventListener('nodemin-radio-transmit',()=>controls.playback.pause());
    radioConnected=!!window.NodeMinRadioRecording?.connected;sourceSelect.addEventListener('change',buttons);
    radioPlay.addEventListener('click',()=>{if(radioPlay.disabled)return;try{radioDialog.showModal();}catch(_){notice('Your browser could not open the radio playback confirmation.',true);}});
    byId('record-radio-cancel').addEventListener('click',()=>radioDialog.close());
    byId('record-radio-confirm').addEventListener('click',async()=>{radioDialog.close();if(!savedBlob||locked||saving||replaying||state!=='idle')return;controls.playback.pause();replaying=true;buttons();try{notice(await window.NodeMinRadioRecording.play(savedBlob));}catch(error){notice(error.message||'Radio playback failed.',true);}finally{replaying=false;buttons();}});
    radioStop.addEventListener('click',()=>window.NodeMinRadioRecording?.stopPlayback());
  }
  controls.download.addEventListener('click',event=>{if(!savedBlob||locked)event.preventDefault();});
  controls['save-wav'].addEventListener('click',saveWav);
  controls['save-note'].textContent=canPickSave?'Save file as... lets you choose a filename and folder on this device.':'Download file uses your browser download settings. To choose a folder each time, enable the browser option to ask where to save downloads.';
  stationOutput.addEventListener('change',routePlayback);
  stationVolume.addEventListener('input',playbackVolume);
  stationInput.addEventListener('change',()=>{if((!radioSources||recordingSource()!=='incoming')&&['requesting','recording'].includes(state))stop('Recording stopped because the selected station microphone changed.');});
  controls.playback.addEventListener('play',()=>{if(!outputReady || locked || replaying || liveBlocks() || (radioSources&&window.NodeMinRadioRecording?.transmitting)){controls.playback.pause();if(!outputReady)notice('Playback output is not ready. Select your speakers under '+deviceArea+'.',true);}});
  controls.playback.addEventListener('error',()=>{if(objectUrl)notice('The browser could not play this WAV recording. Try Download file or make another recording.',true);});
  controls.record.addEventListener('click', record);
  controls.stop.addEventListener('click', () => stop());
  controls.discard.addEventListener('click', discard);
  document.addEventListener('visibilitychange', () => {
    if (document.hidden) {controls.playback.pause();stop('Recording stopped because the page was hidden.');}
    else session();
  });
  window.addEventListener('pagehide', () => { generation++; stop(); discard(); });
  window.addEventListener('beforeunload', () => { generation++; releaseMicrophone(); });
  setInterval(session, 30000);
  notice(supported ? 'Ready to record. This recording is not transmitted.' : 'Microphone recording needs HTTPS (or localhost) and a browser that supports MediaRecorder.', !supported);
  buttons();routePlayback();
})();
