<?php
// W5UOK edit 2026-12-30: seven-day private staging, visible downloads and explicit permanent-library copies.
if(!defined('NODEMIN')){http_response_code(404);exit;}
?>
<div class="recording-files" id="recording-files" data-csrf="<?= nm_h($csrf??$model['csrf']??'') ?>">
<p id="recording-stage-note" class="caption" role="status">Finished recordings are saved temporarily on this Pi for seven days. Wait for the save confirmation before closing the page.</p>
<button type="button" id="recording-files-toggle" class="button secondary" aria-expanded="false" aria-controls="recording-files-list">Browse saved recordings / Download</button>
<div id="recording-files-list" hidden><h4>Temporary recordings on the Pi</h4><p>Only your NodeMin account can access these staged files. Download file copies a recording from the Pi to your PC.</p><button type="button" id="recording-files-refresh" class="button secondary">Refresh recordings</button><div class="table-scroll"><table><thead><tr><th>Recording / format</th><th>Expires</th><th>Actions</th></tr></thead><tbody id="recording-files-rows"><tr><td colspan="3">Open this list to read saved recordings.</td></tr></tbody></table></div></div>
<p class="caption"><strong>Archive and disk space:</strong> Download recordings to your PC for safekeeping. Temporary Pi recordings expire after seven days and are purged automatically. Keep in announcement library makes a separate permanent copy; review and purge unneeded library files periodically to conserve Pi disk space. Existing announcement-library files are never automatically purged. Clear review only clears the browser copy.</p>
</div>
