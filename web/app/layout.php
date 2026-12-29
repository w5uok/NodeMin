<?php
// W5UOK edit 2026-12-29: original NodeMin layout; no reference artwork or CSS reused.
if (!defined('NODEMIN')) { http_response_code(404); exit; }
require_once __DIR__.'/NodeControls.php';
$preview = $model['preview']; $selected = $model['selected']; $health = $model['health'];
$pages = ['overview' => ['Overview','grid'], 'links' => ['Node links','nodes'], 'radio' => ['Web Radio','mic'], 'applications' => ['Applications','activity'], 'settings' => ['Settings','settings']];
$legacy = null; foreach ($model['applications'] as $app) if ($app['name'] === 'Supermon (optional)' && $app['available']) $legacy = $app['url'];
?>
<!doctype html><html lang="en" data-theme="dark"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="theme-color" content="#101c26"><title><?= nm_h($pages[$view][0]) ?> / NodeMin</title>
<link rel="stylesheet" href="assets/nodemin.css?v=live-links-3">
<script src="assets/nodemin.js?v=bubble-popup-2" defer></script>
<?php if(($model['settings_module']??'')==='wireguard'&&!$preview):?><script src="assets/wireguard.js?v=1" defer></script><?php endif;?>
<?php if(in_array($view,['overview','links'],true)):?><script src="assets/node-control.js?v=bubble-popup-2" defer></script><?php endif;?>
<?php if ($view === 'radio' && !$preview): ?><script src="assets/recorder.js?v=<?= NM_VERSION ?>" defer></script><?php endif; ?>
</head><body data-preview="<?= $preview ? 'true' : 'false' ?>" data-node="<?= nm_h($selected['number'] ?? '') ?>" data-view="<?= nm_h($view) ?>">
<a class="skip-link" href="#content">Skip to content</a>
<aside class="sidebar" aria-label="Primary navigation">
  <a class="brand" href="<?= nm_h(nm_route('overview', $model)) ?>"><span class="brand-mark">N<span></span></span><span>NodeMin<small>STATION CONSOLE</small></span></a>
  <div class="station-mini"><span class="station-label">YOUR STATION</span><strong><?= nm_h($model['settings']['callsign']) ?></strong><span><?= nm_h($model['settings']['location']) ?></span></div>
  <nav class="main-nav">
    <?php foreach ($pages as $key => [$label,$icon]): ?>
    <a href="<?= nm_h(nm_route($key, $model)) ?>" <?= $key === $view ? 'aria-current="page"' : '' ?>><?= nm_icon($icon) ?><span><?= nm_h($label) ?></span><?php if ($key === 'radio'): ?><span class="nav-tag">LAB</span><?php endif; ?></a>
    <?php endforeach; ?>
  </nav>
  <div class="sidebar-bottom"><p class="small">Your radio.<br>Your nodes.<br>One dashboard.</p>
  <?php if (!$preview && $legacy): ?><a class="legacy-link" href="<?= nm_h($legacy) ?>">Optional Supermon <?= nm_icon('arrow') ?></a><?php else: ?><span class="legacy-link muted">Independent ASL3 dashboard</span><?php endif; ?>
  <span class="version">NODEMIN <?= NM_VERSION ?> / W5UOK</span></div>
</aside>
<div class="workspace">
  <header class="topbar"><div><span class="eyebrow">STATION WORKSPACE</span><p><?= nm_h($model['settings']['station_name']) ?></p></div>
    <div class="topbar-actions"><span class="session-label"><span class="dot"></span><?= $preview ? 'Layout preview' : 'NodeMin login active' ?></span><button type="button" id="theme-toggle" class="icon-button" aria-label="Switch light and dark theme"><?= nm_icon('settings') ?></button></div>
  <?php if (!$preview): ?><form method="post" action="index.php" class="logout-form"><input type="hidden" name="action" value="logout"><input type="hidden" name="csrf" value="<?= nm_h($model['csrf']) ?>"><button class="button secondary" type="submit">Sign out</button></form><?php endif; ?></header>
  <main id="content">
    <?php if ($preview): ?><div class="preview-notice" role="status"><strong>DESIGN PREVIEW</strong> Sample station and link data. This file is not connected to a node.</div><?php endif; ?>
    <div class="page-heading"><div><p class="eyebrow"><?= $view === 'radio' ? 'BROWSER AUDIO WORKSPACE' : 'NODEMIN / ' . strtoupper(nm_h($pages[$view][0])) ?></p><h1><?= $view === 'overview' ? 'Your station, at a glance.' : nm_h($pages[$view][0]) ?></h1><p class="muted"><?= ['overview'=>'A clear view of your node, its links, and the tools you use.', 'links'=>'Read-only connection details directly from the ASL3 manager interface.', 'radio'=>'Record in your browser. Live IAX2 audio is the next development stage.', 'applications'=>'Your installed station tools, together in one place.', 'settings'=>'Display preferences and the configuration behind this dashboard.'][$view] ?></p></div>
    <?php if (in_array($view, ['overview','links'], true)): ?>
      <form class="node-select" action="<?= $preview ? 'index.html' : 'index.php' ?>" method="get"><input type="hidden" name="view" value="<?= nm_h($view) ?>"><label for="node-select">SELECT NODE</label><div><select id="node-select" name="node" <?= $preview || !$model['nodes'] ? 'disabled' : '' ?>><?php foreach ($model['nodes'] as $node): ?><option value="<?= nm_h($node['number']) ?>" <?= $selected && $node['number'] === $selected['number'] ? 'selected' : '' ?>><?= nm_h($node['number']) ?></option><?php endforeach; ?><?php if (!$model['nodes']): ?><option>No configured nodes</option><?php endif; ?></select><button class="button" <?= $preview || !$model['nodes'] ? 'disabled' : '' ?>>View</button></div></form>
    <?php endif; ?></div>

    <?php if (in_array($view, ['overview','links'], true)): ?>
    <div class="overview-grid">
      <div class="main-column">
        <section class="panel node-hero" aria-labelledby="node-title"><div class="panel-top"><span class="eyebrow">ALLSTAR / IAX2 NODE</span><span class="badge neutral" id="feed-badge"><?= $preview ? 'Sample data' : 'Connecting' ?></span></div>
          <div class="hero-content"><div><p class="hero-node-label">LOCAL NODE</p><h2 id="node-title" class="<?= $selected ? '' : 'setup-title' ?>"><?= nm_h($selected['number'] ?? 'Not configured') ?></h2><p class="node-description"><?= nm_h($selected['name'] ?? 'Add your ASL3 node to NodeMin configuration.') ?></p><p class="hero-state" id="node-state"><?= $preview ? 'Example: node idle' : 'Waiting for a status connection' ?></p></div><div class="signal-mark" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i></div></div>
          <div class="hero-metrics"><div><span>RECEIVE / COS</span><strong id="rx-state"><?= $preview ? 'Idle' : 'Unknown' ?></strong></div><div><span>RADIO PTT</span><strong id="tx-state"><?= $preview ? 'Idle' : 'Unknown' ?></strong></div><div><span>LINKS SHOWN</span><strong id="link-count"><?= $preview ? '2' : '&mdash;' ?></strong></div></div>
          <div class="hero-actions"><button id="live-toggle" class="button primary" <?= $preview || !$selected ? 'disabled' : '' ?>><?= nm_icon('activity') ?>Refresh status</button><a class="button secondary" href="#node-controls">Node controls</a></div>
          <p class="caption" id="feed-detail"><?= $preview ? 'Illustrative layout. No transmit commands or network connection.' : 'Node status and connected links update automatically while this page is open.' ?></p>
        </section>
        <section class="panel node-link-panel" aria-labelledby="links-title"><div class="section-title"><div><p class="eyebrow">LIVE NODE CONNECTIONS</p><h2 id="links-title">Connected links</h2></div><span class="badge available">Automatic</span></div>
        <div class="table-scroll"><table class="node-links-table"><thead><tr><th colspan="7" class="node-links-heading"><em>Node <a href="https://www.allstarlink.org/stats/<?= nm_h($selected['number']??'') ?>" target="_blank" rel="noopener noreferrer"><?= nm_h($selected['number']??'Not configured') ?></a> &rArr; <?= nm_h($selected['name']??'Configure your local node') ?></em><span><a class="text-link" id="node-links-bubble" href="<?= $preview?'#':'https://stats.allstarlink.org/getstatus.cgi?'.nm_h($selected['number']??'') ?>" target="_blank" rel="noopener noreferrer">Bubble Chart</a> <a href="#node-network-panel" id="node-lsnodes">LsNodes</a></span></th></tr><tr><th>Node</th><th>Node Information</th><th>Received</th><th>Link</th><th>Direction</th><th>Connected</th><th>Mode</th></tr></thead>
        <tbody><tr class="node-local-row"><td><strong><?= nm_h($selected['number']??'&mdash;') ?></strong></td><td><strong id="node-local-status"><?= $preview?'Idle':'Connecting...' ?></strong></td><td colspan="5"></td></tr></tbody>
        <tbody id="node-links"><?php if($preview):?><tr><td>1998</td><td>N0CALL Example hub</td><td>Never</td><td>ESTABLISHED</td><td>IN</td><td>00:06:49</td><td>Transceive</td></tr><tr><td>1997</td><td>N0CALL Example repeater</td><td>00:01:12 ago</td><td>ESTABLISHED</td><td>OUT</td><td>01:14:08</td><td>Monitor</td></tr><?php else:?><tr><td colspan="7">Reading live node connections...</td></tr><?php endif;?></tbody></table></div>
        <details id="node-network-panel"><summary>LsNodes / reported network nodes</summary><div id="node-network-list">Waiting for node status...</div><p class="caption">Direct and indirect nodes reported by ASL3, up to 200. The table above shows direct connections.</p></details>
        <p class="caption">Refreshes automatically while this page is visible. Receive history comes from ASL3; unavailable fields remain Unknown. Up to 50 direct links are displayed.</p></section>
        <?php require __DIR__.'/NodeControlPanel.php'; ?>

        <?php if ($view === 'overview'): ?><section class="panel next-step"><span class="feature-icon"><?= nm_icon('mic') ?></span><div><p class="eyebrow">YOUR NEXT WORKSPACE</p><h2>Radio, from your browser.</h2><p class="muted">Microphone recording is ready to try. Live receive, IAX2 transmit, and USB PTT are on the roadmap.</p><a class="text-link" href="<?= nm_h(nm_route('radio', $model)) ?>">Open Web Radio <?= nm_icon('arrow') ?></a></div></section><?php endif; ?>
      </div>
      <aside class="detail-column" aria-label="Station details">
        <section class="panel"><div class="section-title"><div><p class="eyebrow">DEBIAN HOST</p><h2>System snapshot</h2></div><span class="mini-icon"><?= nm_icon('activity') ?></span></div>
          <dl class="system-list"><div><dt>Host</dt><dd id="health-host"><?= nm_h($health['hostname']) ?></dd></div><div><dt>Uptime</dt><dd id="health-uptime"><?= nm_h(nm_uptime($health['uptime_seconds'])) ?></dd></div><div><dt>Memory used</dt><dd id="health-memory"><?= $health['memory_percent'] !== null ? nm_h($health['memory_percent']) . '%' : 'Unavailable' ?></dd></div><div><dt>CPU temperature</dt><dd id="health-temp"><?= $health['temperature_f'] !== null ? nm_h($health['temperature_f']) . '&deg;F' : 'Unavailable' ?></dd></div></dl>
          <p class="caption" id="health-sampled"><?= $preview ? 'Sample values for layout review.' : 'Snapshot at page load. Refresh manually when needed.' ?></p><button id="refresh-health" class="button full-width" <?= $preview ? 'disabled' : '' ?>>Refresh snapshot</button>
        </section>
        <section class="panel"><p class="eyebrow">WORKSPACE SHORTCUTS</p><h2>Station tools</h2><a class="shortcut" href="<?= nm_h(nm_route('applications', $model)) ?>"><span><?= nm_icon('grid') ?>Applications</span><?= nm_icon('arrow') ?></a><a class="shortcut" href="<?= nm_h(nm_route('radio', $model)) ?>"><span><?= nm_icon('mic') ?>Web Radio</span><?= nm_icon('arrow') ?></a><a class="shortcut" href="<?= nm_h(nm_route('settings', $model)) ?>"><span><?= nm_icon('settings') ?>Settings</span><?= nm_icon('arrow') ?></a></section>
        <div class="quiet-note"><strong>Built to stay light.</strong><p>Small PHP pages. Local assets. Manual system refresh. Automatic visible-page node updates with a shared 5-second cache.</p></div>
      </aside>
    </div>
    <?php elseif ($view === 'radio'): ?>
      <div class="notice" id="notice" role="status"><?= $preview ? 'Microphone controls become available after installing the standalone NodeMin website.' : 'Checking browser microphone support...' ?></div>
      <div class="radio-grid"><section class="panel"><div class="section-title"><div><p class="eyebrow">MICROPHONE / LOCAL AUDIO</p><h2>Record and review</h2></div><span class="badge neutral">Browser only</span></div><p class="muted">Capture up to 60 seconds. Listen back or save a copy. Audio is not uploaded to the Pi.</p>
        <label for="microphone">Audio input</label><select id="microphone"><option value="">Default microphone</option></select>
        <div class="meter-heading"><span>Microphone level</span><span id="elapsed">00:00 / 01:00</span></div><meter id="level" min="0" max="1" value="0" aria-label="Microphone level"></meter>
        <div class="button-row"><button id="record" class="button primary" disabled>Record</button><button id="stop" class="button" disabled>Stop recording</button><button id="discard" class="button secondary" disabled>Discard</button></div><p class="caption" id="record-status" aria-live="polite">Microphone is off.</p>
        <div id="playback-panel" hidden><label for="playback">Review your recording</label><audio id="playback" controls preload="metadata"></audio><a id="download" class="button" download>Save recording</a></div>
      </section><section class="panel radio-standby"><p class="eyebrow">IAX2 / LIVE AUDIO</p><h2>Ready for the next connection.</h2><span class="badge pending">Bridge not installed</span><button class="ptt-button" disabled><?= nm_icon('mic') ?><span>HOLD TO TALK</span><small>Live transmission is not enabled</small></button><p class="muted">The browser-to-IAX2 bridge, receive audio, and independent transmit timeout still need implementation and real-node testing.</p><div class="roadmap-line"><span>USB PTT</span><span class="badge neutral">Planned</span></div><p class="caption">No button on this page can key your radio in this build.</p></section></div>
      <section class="panel compact"><h2>Audio access</h2><p class="muted">Use a trusted HTTPS address and allow microphone access. Recording stops when this page is hidden. A saved recording stays on the device you download it to.</p></section>
    <?php elseif ($view === 'applications'): ?>
      <?php // W5UOK edit 2026-12-29: station application links open in separate tabs. ?>
      <div class="application-grid"><?php foreach ($model['applications'] as $application): ?><section class="panel application"><div class="application-top"><span class="feature-icon"><?= nm_icon($application['icon']) ?></span><span class="badge <?= $application['available'] ? 'available' : 'neutral' ?>"><?= $application['available'] ? ($preview ? 'Example' : 'Detected') : 'Not detected' ?></span></div><p class="eyebrow"><?= nm_h($application['category']) ?></p><h2><?= nm_h($application['name']) ?></h2><p class="muted"><?= nm_h($application['detail']) ?></p><?php if ($application['available'] && !$preview): ?><a class="text-link" href="<?= nm_h($application['url']) ?>" target="_blank" rel="noopener noreferrer">Open application <?= nm_icon('arrow') ?></a><?php else: ?><button class="button secondary" disabled><?= $preview ? 'Preview only' : 'Not installed at the expected path' ?></button><?php endif; ?></section><?php endforeach; ?></div>
      <div class="quiet-note"><strong>Existing tools keep their own permissions.</strong><p>These links open in a new browser tab. External applications keep their own logins; integrated System Manager uses your authorized NodeMin session.</p></div>
    <?php elseif ($view === 'settings'): ?>
      <div class="radio-grid"><section class="panel"><p class="eyebrow">INTERFACE</p><h2>Make yourself at home.</h2><p class="muted">Choose a display theme. This preference is saved only in this browser.</p><div class="button-row"><button class="button" data-set-theme="dark">Midnight</button><button class="button" data-set-theme="light">Daylight</button></div><dl class="system-list"><div><dt>Version</dt><dd><?= NM_VERSION ?> foundation</dd></div><div><dt>Authentication</dt><dd>Independent NodeMin login</dd></div><div><dt>System refresh</dt><dd>Manual</dd></div><div><dt>Node status feed</dt><dd>Automatic while visible</dd></div></dl></section>
</div><?php require __DIR__.'/AdminPanel.php'; ?>
    <?php endif; ?>
    <div id="dashboard-message" class="notice" role="status" hidden></div>
    <footer class="page-footer"><span>NodeMin / Your radio. Your nodes. One dashboard.</span><span>W5UOK <span class="footer-dot">/</span> <?= NM_VERSION ?> foundation</span></footer>
  </main>
</div>
</body></html>
