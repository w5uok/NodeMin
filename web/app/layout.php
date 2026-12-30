<?php
// W5UOK edit 2026-12-29: original NodeMin layout; no reference artwork or CSS reused.
if (!defined('NODEMIN')) { http_response_code(404); exit; }
require_once __DIR__.'/NodeControls.php';
$preview = $model['preview']; $selected = $model['selected']; $health = $model['health'];
// W5UOK edit 2026-12-29: identify the node operations page in navigation.
$pages = ['overview' => ['Overview','grid'], 'links' => ['Node Link/Controls','nodes'], 'diagnostics' => ['Diagnostics','activity'], 'radio' => ['Web Radio','mic'], 'terminal' => ['Terminal','settings'], 'applications' => ['Applications','activity'], 'settings' => ['Settings','settings']];
$navigation=$pages;$pages['lsnodes']=['LsNodes','nodes'];
$legacy = null; foreach ($model['applications'] as $app) if ($app['name'] === 'Supermon (optional)' && $app['available']) $legacy = $app['url'];
?>
<!doctype html><html lang="en" data-theme="dark"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="theme-color" content="#101c26"><title><?= nm_h($pages[$view][0]) ?> / NodeMin</title>
<link rel="stylesheet" href="assets/nodemin.css?v=terminal-1">
<script src="assets/nodemin.js?v=lsnodes-2" defer></script>
<?php if($view==='lsnodes'&&!$preview):?><script src="assets/lsnodes.js?v=1" defer></script><?php endif;?>
<?php if($view==='overview'&&!$preview):?><script src="assets/overview.js?v=1" defer></script><?php endif;?>
<?php if(($model['settings_module']??'')==='wireguard'&&!$preview):?><script src="assets/wireguard.js?v=1" defer></script><?php endif;?>
<?php if(in_array($view,['links','diagnostics'],true)):?><script src="assets/node-control.js?v=ini-favorites-1" defer></script><?php endif;?>
<?php if ($view === 'radio' && !$preview): ?><script src="assets/web-radio.js?v=background-receive-1" defer></script><script src="assets/recorder.js?v=shared-devices-2" defer></script><?php endif; ?>
<?php if($view==='terminal'&&!$preview): ?>
<meta name="nodemin-terminal-style" content="<?= nm_h(defined('NM_TERMINAL_STYLE_NONCE')?NM_TERMINAL_STYLE_NONCE:'') ?>">
<link rel="stylesheet" href="assets/vendor/xterm.css">
<script src="assets/terminal-style.js?v=1" defer></script>
<script src="assets/vendor/xterm.js?v=6.0.0-nonce1" defer></script>
<script src="assets/vendor/xterm-addon-fit.js?v=0.11.0" defer></script>
<script src="assets/terminal.js?v=1" defer></script>
<?php endif; ?>
</head><body data-preview="<?= $preview ? 'true' : 'false' ?>" data-node="<?= nm_h($selected['number'] ?? '') ?>" data-view="<?= nm_h($view) ?>">
<a class="skip-link" href="#content">Skip to content</a>
<aside class="sidebar" aria-label="Primary navigation">
  <a class="brand" href="<?= nm_h(nm_route('overview', $model)) ?>"><span class="brand-mark">N<span></span></span><span>NodeMin<small>STATION CONSOLE</small></span></a>
  <div class="station-mini"><span class="station-label">YOUR STATION</span><strong><?= nm_h($model['settings']['callsign']) ?></strong><span><?= nm_h($model['settings']['location']) ?></span></div>
  <nav class="main-nav">
    <?php foreach ($navigation as $key => [$label,$icon]): ?>
    <a href="<?= nm_h(nm_route($key, $model)) ?>" <?= $key === $view ? 'aria-current="page"' : '' ?>><?= nm_icon($icon) ?><span><?= nm_h($label) ?></span><?php if ($key === 'radio'): ?><span class="nav-tag">LAB</span><?php endif; ?></a>
    <?php endforeach; ?>
  </nav>
  <div class="sidebar-bottom"><p class="small">Your radio.<br>Your nodes.<br>One dashboard.</p>
  <?php if (!$preview && $legacy): ?><a class="legacy-link" href="<?= nm_h($legacy) ?>">Optional Supermon <?= nm_icon('arrow') ?></a><?php else: ?><span class="legacy-link muted">Independent ASL3 dashboard</span><?php endif; ?>
  <span class="version">NODEMIN <?= NM_VERSION ?> / W5UOK</span></div>
</aside>
<div class="workspace">
  <header class="topbar"><div><span class="eyebrow">STATION WORKSPACE</span><p><?= nm_h($model['settings']['station_name']) ?></p></div>
    <div class="topbar-actions"><span class="session-label"><span class="dot"></span><?= $preview ? 'Layout preview' : 'NodeMin login active' ?></span><button type="button" id="theme-toggle" class="icon-button" aria-label="Cycle Midnight, Dusk and Daylight themes"><?= nm_icon('settings') ?></button></div>
  <?php if (!$preview): ?><form method="post" action="index.php" class="logout-form"><input type="hidden" name="action" value="logout"><input type="hidden" name="csrf" value="<?= nm_h($model['csrf']) ?>"><button class="button secondary" type="submit">Sign out</button></form><?php endif; ?></header>
  <main id="content">
    <?php if ($preview): ?><div class="preview-notice" role="status"><strong>DESIGN PREVIEW</strong> Sample station and link data. This file is not connected to a node.</div><?php endif; ?>
    <div class="page-heading"><div><p class="eyebrow"><?= $view === 'radio' ? 'BROWSER AUDIO WORKSPACE' : 'NODEMIN / ' . strtoupper(nm_h($pages[$view][0])) ?></p><h1><?= $view === 'overview' ? 'Your station, at a glance.' : nm_h($pages[$view][0]) ?></h1><p class="muted"><?= ['overview'=>'A clear view of your node, its links, and the tools you use.', 'links'=>'Live connections and operating controls for your local node.', 'diagnostics'=>'ASL3 reports, Rpt Stats and named system controls for your local node.', 'radio'=>'Record in your browser. Receive and transmit through an authenticated IAX2 bridge.', 'applications'=>'Your installed station tools, together in one place.', 'settings'=>'Display preferences and the configuration behind this dashboard.', 'lsnodes'=>'Detailed local node statistics, reported network connections and ASL3 registrations.', 'terminal'=>'A Linux terminal in your browser.'][$view] ?></p></div>
    <?php if (in_array($view, ['overview','links','diagnostics','lsnodes'], true)): ?>
      <form class="node-select" action="<?= $preview ? 'index.html' : 'index.php' ?>" method="get"><input type="hidden" name="view" value="<?= nm_h($view) ?>"><label for="node-select">SELECT NODE</label><div><select id="node-select" name="node" <?= $preview || !$model['nodes'] ? 'disabled' : '' ?>><?php foreach ($model['nodes'] as $node): ?><option value="<?= nm_h($node['number']) ?>" <?= $selected && $node['number'] === $selected['number'] ? 'selected' : '' ?>><?= nm_h($node['number']) ?></option><?php endforeach; ?><?php if (!$model['nodes']): ?><option>No configured nodes</option><?php endif; ?></select><button class="button" <?= $preview || !$model['nodes'] ? 'disabled' : '' ?>>View</button></div></form>
    <?php endif; ?></div>

    <?php if ($view === 'overview'): require __DIR__.'/Overview.php'; ?>
    <?php elseif ($view === 'links'): ?>
    <div class="overview-grid node-links-workspace">
      <div class="main-column">
        <section class="panel node-hero" aria-labelledby="node-title"><div class="panel-top"><span class="eyebrow">ALLSTAR / IAX2 NODE</span><span class="badge neutral" id="feed-badge"><?= $preview ? 'Sample data' : 'Connecting' ?></span></div>
          <div class="hero-content"><div><p class="hero-node-label">LOCAL NODE</p><h2 id="node-title" class="<?= $selected ? '' : 'setup-title' ?>"><?= nm_h($selected['number'] ?? 'Not configured') ?></h2><p class="node-description"><?= nm_h($selected['name'] ?? 'Add your ASL3 node to NodeMin configuration.') ?></p><p class="hero-state" id="node-state"><?= $preview ? 'Example: node idle' : 'Waiting for a status connection' ?></p></div><div class="signal-mark" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i></div></div>
          <div class="hero-metrics"><div><span>RECEIVE / COS</span><strong id="rx-state"><?= $preview ? 'Idle' : 'Unknown' ?></strong></div><div><span>RADIO PTT</span><strong id="tx-state"><?= $preview ? 'Idle' : 'Unknown' ?></strong></div><div><span>LINKS SHOWN</span><strong id="link-count"><?= $preview ? '2' : '&mdash;' ?></strong></div></div>
          <div class="hero-actions"><button id="live-toggle" class="button primary" <?= $preview || !$selected ? 'disabled' : '' ?>><?= nm_icon('activity') ?>Refresh status</button><a class="button secondary" href="#node-controls">Node controls</a></div>
          <p class="caption" id="feed-detail"><?= $preview ? 'Illustrative layout. No transmit commands or network connection.' : 'Node status and connected links update automatically while this page is open.' ?></p>
        </section>
        <?php require __DIR__.'/NodeControlPanel.php'; ?>
        <?php require __DIR__.'/Connections.php'; ?>


      </div>

    </div>
    <?php elseif ($view === 'lsnodes'): ?>
    <!-- W5UOK edit 2026-12-29: independent PHP LsNodes report; no calls to Supermon CGI. -->
    <section class="panel"><div class="section-title"><h2>Status for node <?= nm_h($selected['number']??'Not configured') ?></h2><button id="lsnodes-refresh" class="button primary" <?= $preview||!$selected?'disabled':'' ?>>Refresh LsNodes</button></div><p id="lsnodes-message" class="notice" role="status"><?= $preview?'Offline layout preview.':'Reading current ASL3 reports...' ?></p><div class="button-row"><a class="button secondary" href="<?= nm_h(nm_route('links',$model)) ?>">Node Link/Controls</a><a class="button secondary" href="<?= nm_h(nm_route('diagnostics',$model)) ?>">Diagnostics</a><a class="button secondary" href="https://stats.allstarlink.org/getstatus.cgi?<?= nm_h($selected['number']??'') ?>" target="_blank" rel="noopener noreferrer">Bubble Chart</a></div></section>
    <div class="radio-grid lsnodes-grid"><section class="panel"><h2>Node statistics</h2><div class="table-scroll"><table class="node-links-table" id="lsnodes-statistics-table"><thead><tr><th>Statistic</th><th>Value</th></tr></thead><tbody id="lsnodes-statistics"><tr><td colspan="2">Waiting for node statistics...</td></tr></tbody></table></div></section>
    <section class="panel"><h2>Reported network nodes</h2><p class="caption">Local node plus direct and indirect nodes reported by ASL3. Direct links are marked with *. Frequency / Description comes from the local ASL3 directory; missing entries are shown as Unknown. Up to 200 network entries.</p><div class="table-scroll"><table class="node-links-table"><thead><tr><th>Node</th><th>Callsign</th><th>Frequency / Description</th><th>Location</th><th>Connection</th><th>Mode</th></tr></thead><tbody id="lsnodes-network"><tr><td colspan="6">Waiting for the network report...</td></tr></tbody></table></div></section></div>
    <section class="panel"><h2>Direct connection details</h2><div class="table-scroll"><table class="node-links-table"><thead><tr><th>Node / User</th><th>Peer</th><th>Reconnects</th><th>Direction</th><th>Connect time</th><th>State</th></tr></thead><tbody id="lsnodes-direct"><tr><td colspan="6">Waiting for direct links...</td></tr></tbody></table></div></section>
    <section class="panel"><h2>HTTP / RPT registrations</h2><pre id="lsnodes-registrations" class="node-command-output">Reading registration status...</pre></section><section class="panel"><h2>IAX2 registrations</h2><pre id="lsnodes-iax_registry" class="node-command-output">Reading registration status...</pre></section>
    <section class="panel"><details><summary>ASL3 report details</summary><pre id="lsnodes-raw" class="node-command-output">Waiting for reports...</pre></details><p class="caption">Read-only. Refreshes every 30 seconds while visible; server results are shared for 15 seconds. This page does not transmit, connect nodes, perform external directory requests or reverse-DNS lookups.</p></section>
    <?php elseif ($view === 'diagnostics'): ?>
    <!-- W5UOK edit 2026-12-29: move Rpt Stats and Control from Node Links to Diagnostics. -->
    <section class="panel node-controls" id="node-controls" data-operator="<?= $preview?'false':'true' ?>" aria-labelledby="diagnostics-title">
      <div class="section-title"><h2 id="diagnostics-title">Node diagnostics</h2><span class="badge neutral">Local <?= nm_h($selected['number']??'not configured') ?></span></div>
      <input type="hidden" id="node-control-csrf" value="<?= nm_h($model['csrf']??'') ?>">
      <label for="remote-node">Remote node for public stats (optional)<input id="remote-node" inputmode="numeric" pattern="[0-9]{3,10}" maxlength="10" placeholder="Leave blank for local Rpt Stats"></label>
      <div class="button-row"><button type="button" class="button primary" data-node-action="stats" <?= $preview||!$selected?'disabled':'' ?>>Rpt Stats</button><a class="button secondary" href="<?= nm_h(nm_route('lsnodes',$model)) ?>" target="_blank" rel="noopener noreferrer">LsNodes</a></div>
      <p class="caption">With the remote field blank, Rpt Stats shows a local ASL3 report below. Enter a remote node to open its public statistics in a new tab.</p>
      <section id="node-control-panel" class="node-tool-panel"><h3>Control</h3><p class="caption">Select a named report or control. Items marked radio change can affect the repeater or linked nodes.</p><form id="node-control-form"><label>ASL3 control<select id="node-control-choice"><?php foreach(NmNodeControlService::controls()as$key=>$entry):?><option value="<?= nm_h($key) ?>"><?= nm_h($entry[0]).($entry[2]?' - radio change':' - report') ?></option><?php endforeach;?></select></label><button class="button" type="submit" <?= $preview||!$selected?'disabled':'' ?>>Run selected control</button></form></section>
      <p id="node-command-message" class="notice" role="status" hidden></p><pre id="node-command-output" class="node-command-output" tabindex="0" hidden></pre>
    </section>
    <?php elseif ($view === 'terminal'): require __DIR__.'/Terminal.php'; ?>
    <?php elseif ($view === 'radio'): ?>
      <!-- W5UOK edit 2026-12-29: browser audio is bridged to an authenticated local IAX2 call. -->
      <section class="panel live-radio-panel"><div class="section-title"><div><p class="eyebrow">LIVE AUDIO / IAX2</p><h2>Talk with your station</h2></div><span class="badge neutral" id="radio-badge">Disconnected</span></div><p class="muted">Receive audio connects automatically to node <?= nm_h($selected['number']??'Not configured') ?> when this page opens. Enable your microphone, then hold PTT to transmit through ASL3.</p><div class="button-row"><button type="button" class="button primary" id="radio-connect" <?= $preview||!$selected?'disabled':'' ?>>Connect receive audio</button><button type="button" class="button secondary" id="radio-disconnect" disabled>Disconnect</button></div><div class="radio-grid live-radio-controls"><div><!-- W5UOK edit 2026-12-29: separate browser microphone and speaker dropdowns with System default. --><label for="radio-output">Speakers / audio output</label><select id="radio-output"><option value="">System default speakers</option></select><div class="button-row"><button type="button" class="button secondary" id="radio-speaker-test">Test speakers</button><button type="button" class="button secondary" id="radio-output-choose" hidden>Choose speakers</button></div><label for="radio-volume">Speaker volume</label><input id="radio-volume" type="range" min="0" max="100" value="70"><label for="radio-input">Microphone</label><select id="radio-input"><option value="">System default microphone</option></select><button type="button" class="button" id="radio-enable-mic" disabled>Enable microphone</button><label for="radio-level">Transmit microphone level</label><meter id="radio-level" min="0" max="1" value="0"></meter></div><div><!-- W5UOK edit 2026-12-29: PTT label and maximum transmit time below its button. --><button type="button" id="radio-ptt" class="ptt-button" aria-describedby="radio-ptt-help" disabled><?= nm_icon('mic') ?><span>PTT &mdash; Push to Talk</span><small>Hold to transmit; release to listen</small></button><!-- W5UOK edit 2026-12-29: microphone prerequisite directly below PTT. --><p id="radio-ptt-help" class="caption">Click <a href="#radio-enable-mic">Enable microphone</a> once before using PTT. The microphone stays ready until you disable it or disconnect; audio is transmitted only while you hold PTT.</p><label for="radio-ptt-limit">Maximum transmit time</label><select id="radio-ptt-limit"><option value="60">1 minute</option><option value="180">3 minutes</option><option value="300">5 minutes</option></select><p class="caption">Choose 1, 3 or 5 minutes per transmission. The limit is fixed when PTT is pressed. PTT releases when you switch away. Receive audio and your prepared microphone stay connected while this radio tab remains open.</p></div></div><div class="button-row audio-device-actions"><button type="button" class="button secondary" id="radio-devices-refresh">Refresh devices</button><button type="button" class="button secondary" id="radio-device-access">Allow audio device access</button></div><p id="radio-device-note" class="caption" role="status">System default devices are available. Device names may require browser permission.</p><!-- W5UOK edit 2026-12-29: explain persistent audio navigation without a second radio call. --><p class="caption" id="radio-persistence-note">Keep this Web Radio tab open to continue listening while using other browser tabs or applications. NodeMin sidebar links open another tab while radio is connected. Closing or reloading this radio tab disconnects it. A phone or tablet may pause audio if its browser is suspended.</p><p id="radio-status" class="caption" role="status">Connecting receive audio automatically. If your browser requires a click, choose Start listening.</p></section>
      <div class="notice" id="notice" role="status"><?= $preview ? 'Microphone controls become available after installing the standalone NodeMin website.' : 'Checking browser microphone support...' ?></div>
      <div class="radio-grid"><section class="panel"><div class="section-title"><div><p class="eyebrow">MICROPHONE / LOCAL AUDIO</p><h2>Record and review</h2></div><span class="badge neutral">Browser only</span></div><p class="muted">Capture up to 60 seconds. Review and save a WAV file (16-bit mono, 16 kHz). Audio stays on this device. Disconnect live radio before recording.</p>
        
        <div class="meter-heading"><span>Microphone level</span><span id="elapsed">00:00 / 01:00</span></div><meter id="level" min="0" max="1" value="0" aria-label="Microphone level"></meter>
        <div class="button-row"><button id="record" class="button primary" disabled>Record</button><button id="stop" class="button" disabled>Stop recording</button><button id="discard" class="button secondary" disabled>Discard</button></div><p class="caption" id="record-status" aria-live="polite">Microphone is off.</p>
        <div id="playback-panel" hidden><label for="playback">Review your recording</label><audio id="playback" controls preload="metadata"></audio><!-- W5UOK edit 2026-12-29: WAV export and a browser-native save-location picker. --><div class="button-row"><button type="button" id="save-wav" class="button primary" disabled>Save WAV as...</button><a id="download" class="button secondary" download>Download WAV</a></div><p id="save-note" class="caption"></p></div>
        <!-- W5UOK edit 2026-12-29: shared recording/playback audio-device footnote. --><p class="caption"><strong>Note:</strong> Recording and playback use the audio devices selected in <strong>Talk with your station</strong>. Select your microphone, speakers and speaker volume there before recording or listening.</p>
      </section></div>
      <section class="panel compact"><h2>Audio access</h2><p class="muted">Use a trusted HTTPS address and allow microphone access. Recording stops when this page is hidden. A saved recording stays on the device you download it to.</p></section>
    <?php elseif ($view === 'applications'): ?>
      <?php // W5UOK edit 2026-12-29: station application links open in separate tabs. ?>
      <div class="application-grid"><?php foreach ($model['applications'] as $application): ?><section class="panel application"><div class="application-top"><span class="feature-icon"><?= nm_icon($application['icon']) ?></span><span class="badge <?= $application['available'] ? 'available' : 'neutral' ?>"><?= $application['available'] ? ($preview ? 'Example' : 'Detected') : 'Not detected' ?></span></div><p class="eyebrow"><?= nm_h($application['category']) ?></p><h2><?= nm_h($application['name']) ?></h2><p class="muted"><?= nm_h($application['detail']) ?></p><?php if ($application['available'] && !$preview): ?><a class="text-link" href="<?= nm_h($application['url']) ?>" target="_blank" rel="noopener noreferrer">Open application <?= nm_icon('arrow') ?></a><?php else: ?><button class="button secondary" disabled><?= $preview ? 'Preview only' : 'Not installed at the expected path' ?></button><?php endif; ?></section><?php endforeach; ?></div>
      <div class="quiet-note"><strong>Existing tools keep their own permissions.</strong><p>These links open in a new browser tab. External applications keep their own logins; integrated System Manager uses your authorized NodeMin session.</p></div>
    <?php elseif ($view === 'settings'): ?>
      <div class="radio-grid"><section class="panel"><p class="eyebrow">INTERFACE</p><h2>Make yourself at home.</h2><p class="muted">Choose a display theme. This preference is saved only in this browser.</p><div class="button-row"><button class="button" data-set-theme="dark">Midnight</button><button class="button" data-set-theme="dusk">Dusk</button><button class="button" data-set-theme="light">Daylight</button><button class="button" data-set-theme="custom">Custom</button></div><dl class="system-list"><div><dt>Version</dt><dd><?= NM_VERSION ?> foundation</dd></div><div><dt>Authentication</dt><dd>Independent NodeMin login</dd></div><div><dt>System refresh</dt><dd>Manual</dd></div><div><dt>Node status feed</dt><dd>Automatic while visible</dd></div></dl><!-- W5UOK edit 2026-12-29: native color chart controls, saved only in this browser. -->
<details class="theme-editor" id="theme-editor"><summary>Customize colors</summary><p class="caption">Click a color swatch to open the color chart. Changes preview immediately; save to keep them.</p><div class="theme-colors">
<?php foreach(['page'=>['Page background','#bdc7c3'],'surface'=>['Panels','#d6ddd8'],'surface-raised'=>['Buttons and fields','#c8d1cb'],'text'=>['Main text','#253b3d'],'muted'=>['Secondary text','#4a6160'],'line'=>['Borders','#a1b1a9'],'sidebar'=>['Sidebar','#405455'],'teal'=>['Accent','#356f67']]as$key=>[$label,$color]):?><label><?= nm_h($label) ?><input type="color" data-theme-color="<?= nm_h($key) ?>" value="<?= nm_h($color) ?>" aria-label="<?= nm_h($label) ?> color"></label><?php endforeach;?>
</div><div class="button-row"><button type="button" class="button primary" id="theme-save">Save custom theme</button><button type="button" class="button secondary" id="theme-reset">Reset to Dusk</button></div><p class="caption" role="status" id="theme-message">Your custom theme stays in this browser. Preset themes remain available.</p></details></section>
</div><?php require __DIR__.'/AdminPanel.php'; ?>
    <?php endif; ?>
    <div id="dashboard-message" class="notice" role="status" hidden></div>
    <footer class="page-footer"><span>NodeMin / Your radio. Your nodes. One dashboard.</span><span>W5UOK <span class="footer-dot">/</span> <?= NM_VERSION ?> foundation</span></footer>
  </main>
</div>
</body></html>
