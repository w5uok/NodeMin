<?php
// W5UOK edit 2026-12-29: browser-local announcement recorder, reusing NodeMin's tested WAV encoder.
if(!defined('NODEMIN')){http_response_code(404);exit;}
?>
<section class="section voice-recorder" id="voice-recorder" aria-labelledby="voice-recorder-title">
<h3 id="voice-recorder-title">Record and review</h3>
<p class="caption">Record up to 60 seconds, listen back and save a WAV file. Recording and review are local; they do not activate PTT or transmit to ASL3.</p>
<div class="voice-recorder-devices"><label>Microphone<select id="radio-input"><option value="">System default microphone</option></select></label><label>Speakers<select id="radio-output"><option value="">System default speakers</option></select></label></div>
<label for="radio-volume">Playback volume</label><input id="radio-volume" type="range" min="0" max="100" value="70">
<div class="button-row"><button type="button" id="voice-device-access" class="button secondary">Allow audio devices</button><button type="button" id="voice-devices-refresh" class="button secondary">Refresh devices</button></div>
<p id="voice-device-note" class="caption" role="status">Uses the audio choices saved in this browser. Allow audio devices if names are unavailable.</p>
<div class="meter-heading"><span>Microphone level</span><span id="elapsed">00:00 / 01:00</span></div><meter id="level" min="0" max="1" value="0" aria-label="Recording microphone level"></meter>
<div class="button-row"><button type="button" id="record" class="button primary" disabled>Record</button><button type="button" id="stop" class="button" disabled>Stop recording</button><button type="button" id="discard" class="button secondary" disabled>Discard</button></div>
<p id="record-status" class="caption" aria-live="polite">Microphone is off.</p><p id="notice" class="caption" role="status">Checking browser recording support...</p>
<div id="playback-panel" hidden><label for="playback">Review your recording</label><audio id="playback" controls preload="metadata"></audio><div class="button-row"><button type="button" id="save-wav" class="button primary" disabled>Save WAV as...</button><a id="download" class="button secondary" download>Download WAV</a></div><p id="save-note" class="caption"></p></div>
<p class="caption"><strong>Note:</strong> Use this section to make your own WAV file announcements. Save your recording, then choose it under <strong>Upload Your Own MP3 / WAV Files</strong> to add it to your announcement library. Recording and review use the microphone, speakers and volume selected here.</p>
</section>
