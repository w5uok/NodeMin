<?php
// W5UOK edit 2026-12-29: browser-local announcement recorder, reusing NodeMin's tested WAV encoder.
if(!defined('NODEMIN')){http_response_code(404);exit;}
?>
<section class="section voice-recorder" id="voice-recorder" aria-labelledby="voice-recorder-title">
<h3 id="voice-recorder-title">Record a WAV or MP3 file</h3>
<p class="caption">Record up to 60 seconds, review the audio, and save a WAV or MP3. Finished files are staged privately on the Pi for seven days. Recording does not activate PTT or transmit.</p>
<div class="voice-recorder-devices"><label>Microphone<select id="radio-input"><option value="">System default microphone</option></select></label><label>Speakers<select id="radio-output"><option value="">System default speakers</option></select></label></div>
<label for="radio-volume">Playback volume</label><input id="radio-volume" type="range" min="0" max="100" value="70">
<div class="button-row"><button type="button" id="voice-device-access" class="button secondary">Allow audio devices</button><button type="button" id="voice-devices-refresh" class="button secondary">Refresh devices</button></div>
<p id="voice-device-note" class="caption" role="status">Uses the audio choices saved in this browser. Allow audio devices if names are unavailable.</p>
<label for="record-format">Recording file format</label><select id="record-format"><option value="wav">WAV — uncompressed audio</option><option value="mp3">MP3 — smaller file</option></select><p class="caption">Choose before recording. Clear review to start a new recording in a different format.</p><div class="meter-heading"><span>Microphone level</span><span id="elapsed">00:00 / 01:00</span></div><meter id="level" min="0" max="1" value="0" aria-label="Recording microphone level"></meter>
<div class="button-row"><button type="button" id="record" class="button primary" disabled>Record</button><button type="button" id="stop" class="button" disabled>Stop recording</button><button type="button" id="discard" class="button secondary" disabled>Clear review</button></div>
<p id="record-status" class="caption" aria-live="polite">Microphone is off.</p><p id="notice" class="caption" role="status">Checking browser recording support...</p>
<div id="playback-panel" hidden><label for="playback">Review your recording</label><audio id="playback" controls preload="metadata"></audio></div><div class="button-row recording-save-actions"><button type="button" id="save-wav" class="button primary" disabled>Save file as...</button><a id="download" class="button secondary" role="button" aria-disabled="true" tabindex="-1" style="opacity:.55">Download file</a></div><p id="save-note" class="caption"></p>
<p class="caption"><strong>Note:</strong> Use this section to make your own WAV or MP3 announcements. Download a PC archive or keep a permanent announcement-library copy below. You can also use <strong>Upload Your Own MP3 / WAV Files</strong> to add it to your announcement library. Recording and review use the microphone, speakers and volume selected here.</p>
<?php require __DIR__.'/RecordingsPanel.php'; ?>
</section>
