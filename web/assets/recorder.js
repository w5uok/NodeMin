'use strict';
// W5UOK edit 2026-12-29: bounded browser-local recording; no radio transport.
(() => {
  const byId = id => document.getElementById(id);
  const controls = Object.fromEntries(['record', 'stop', 'discard', 'microphone', 'notice', 'elapsed', 'record-status', 'level', 'playback', 'playback-panel', 'download'].map(id => [id, byId(id)]));
  const maximumSeconds = 60, maximumBytes = 4 * 1024 * 1024;
  let state = 'idle', stream = null, recorder = null, audioContext = null;
  let chunks = [], size = 0, objectUrl = null, tick = null, meterFrame = null;
  let started = 0, generation = 0, lastMeter = 0, locked = false, radioConnected = false;
  const supported = window.isSecureContext && !!navigator.mediaDevices?.getUserMedia && typeof MediaRecorder !== 'undefined';

  function notice(message, error = false) {
    controls.notice.textContent = message;
    controls.notice.classList.toggle('error', error);
  }
  function buttons() {
    controls.record.disabled = !supported || locked || radioConnected || state !== 'idle';
    controls.stop.disabled = !['requesting', 'recording'].includes(state);
    controls.discard.disabled = !objectUrl || state !== 'idle';
    controls.microphone.disabled = state !== 'idle' || locked;
  }
  function releaseMicrophone() {
    if (tick !== null) clearInterval(tick);
    if (meterFrame !== null) cancelAnimationFrame(meterFrame);
    tick = meterFrame = null;
    if (stream) stream.getTracks().forEach(track => track.stop());
    stream = null;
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
    objectUrl = null;
    controls['playback-panel'].hidden = true;
    chunks = []; size = 0;
    buttons();
  }
  function stop(message = 'Recording stopped. Review your audio below.') {
    if (state === 'requesting') {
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
  async function devices() {
    try {
      const selected = controls.microphone.value;
      const inputs = (await navigator.mediaDevices.enumerateDevices()).filter(device => device.kind === 'audioinput');
      controls.microphone.replaceChildren(new Option('Default microphone', ''));
      inputs.forEach((device, index) => controls.microphone.add(new Option(device.label || `Microphone ${index + 1}`, device.deviceId)));
      if (inputs.some(device => device.deviceId === selected)) controls.microphone.value = selected;
    } catch (_) { /* The browser may withhold device labels or enumeration. */ }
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
  async function record() {
    if (!supported || locked || radioConnected || state !== 'idle') return;
    const request = ++generation;
    discard(); controls.elapsed.textContent = '00:00 / 01:00'; state = 'requesting'; buttons();
    controls['record-status'].textContent = 'Waiting for microphone permission...';
    try {
      const selected = controls.microphone.value;
      const opened = await navigator.mediaDevices.getUserMedia({video: false, audio: {channelCount: 1, echoCancellation: true, ...(selected ? {deviceId: {exact: selected}} : {})}});
      if (request !== generation || locked || document.hidden) {
        opened.getTracks().forEach(track => track.stop());
        if (request === generation) { state = 'idle'; buttons(); }
        return;
      }
      stream = opened;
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
      active.onstop = () => {
        releaseMicrophone();
        if (!failed && chunks.length && !locked) {
          const blob = new Blob(chunks, {type: active.mimeType});
          objectUrl = URL.createObjectURL(blob);
          controls.playback.src = objectUrl;
          controls.download.href = objectUrl;
          const extension = blob.type.includes('mp4') ? 'm4a' : blob.type.includes('ogg') ? 'ogg' : 'webm';
          controls.download.download = 'nodemin-recording-' + new Date().toISOString().replace(/[:.]/g, '-') + '.' + extension;
          controls['playback-panel'].hidden = false;
        }
        chunks = []; size = 0; recorder = null; state = 'idle'; buttons();
      };
      stream.getTracks().forEach(track => track.addEventListener('ended', () => stop('Microphone disconnected.')));
      recorder.start(1000); started = performance.now(); state = 'recording';
      controls['record-status'].textContent = 'Recording locally. Nothing is being transmitted.';
      notice('Recording is local to your browser. This recording is not transmitted.');
      buttons(); meter(); devices();
      tick = setInterval(() => {
        const seconds = Math.min(maximumSeconds, Math.floor((performance.now() - started) / 1000));
        controls.elapsed.textContent = `${String(Math.floor(seconds / 60)).padStart(2, '0')}:${String(seconds % 60).padStart(2, '0')} / 01:00`;
        if (performance.now() - started >= maximumSeconds * 1000) stop('60-second recording limit reached.');
      }, 250);
    } catch (error) {
      if (request !== generation) return;
      releaseMicrophone(); recorder = null; state = 'idle';
      controls['record-status'].textContent = 'Microphone is off.';
      notice(error.name === 'NotAllowedError' ? 'Microphone permission was denied. Allow microphone access in your browser settings.' : 'Microphone unavailable. Check the selected input and browser permissions.', true);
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
  document.addEventListener('nodemin-radio-connected',()=>{radioConnected=true;generation++;stop('Recording stopped for the live radio connection.');discard();buttons();});
  document.addEventListener('nodemin-radio-disconnected',()=>{radioConnected=false;buttons();});
  controls.record.addEventListener('click', record);
  controls.stop.addEventListener('click', () => stop());
  controls.discard.addEventListener('click', discard);
  document.addEventListener('visibilitychange', () => {
    if (document.hidden) stop('Recording stopped because the page was hidden.');
    else session();
  });
  window.addEventListener('pagehide', () => { generation++; stop(); discard(); });
  window.addEventListener('beforeunload', () => { generation++; releaseMicrophone(); });
  setInterval(session, 30000);
  notice(supported ? 'Ready to record. This recording is not transmitted.' : 'Microphone recording needs HTTPS (or localhost) and a browser that supports MediaRecorder.', !supported);
  buttons();
})();
