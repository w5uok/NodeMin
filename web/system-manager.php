<?php
// W5UOK edit 2026-12-29: lightweight NodeMin System Manager home; tools have separate protected pages.
declare(strict_types=1);
define('NODEMIN',true);
require __DIR__.'/app/Manager.php';
NmManager::open();
session_write_close();
$tools=[
    ['Backup & Restore','Save station settings, accounts, ASL3 configuration, favorites and announcements. Download to your PC or restore a saved archive.','backup.php','shield'],
    ['Firewall','View inbound services, outbound policies and port forwarding. Preview and confirm firewall changes.','system-firewall.php','shield'],
    ['System Status','View CPU, memory, temperature, disks, network traffic, connections and processes.','system-status.php','activity'],
    ['Access History','Review recorded access to NodeMin System Manager.','system-login-history.php','nodes'],
];
?>
<!doctype html><html lang="en" data-theme="dark"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>NodeMin System Manager</title>
<link rel="stylesheet" href="assets/nodemin.css?v=application-titles-1"><script src="assets/nodemin.js?v=sidebar-1" defer></script>
<script src="assets/skywarn-alerts.js?v=1" defer></script></head><body class="nm-manager"><div class="nm-manager-brand"><a href="index.php"><span class="brand-mark">N<span></span></span><span class="standalone-brand-text">NodeMin<small>STATION CONSOLE</small></span></a><?php require_once __DIR__.'/app/AlertDisplay.php';NmAlertDisplay::compact(); ?><strong>NodeMin System Manager</strong><button type="button" id="theme-toggle" class="button" aria-label="Cycle Midnight, Dusk and Daylight themes">Switch theme</button></div>
<main class="system-manager-home"><header><p class="eyebrow">STATION ADMINISTRATION</p><h1>NodeMin System Manager</h1><p>Choose the tool you want to open.</p><nav><a class="button" href="index.php?view=applications">Applications</a><a class="button" href="index.php">NodeMin overview</a></nav></header>
<div class="application-grid">
<?php // W5UOK edit 2026-12-30: tool titles open the same destination as their existing buttons. ?>
<?php foreach($tools as[$title,$description,$url,$icon]): ?>
<section class="panel application"><span class="feature-icon"><?= nm_icon($icon) ?></span><h2><a class="application-title-link" href="<?= nm_h($url) ?>"><?= nm_h($title) ?></a></h2><p class="muted"><?= nm_h($description) ?></p><a class="button" href="<?= nm_h($url) ?>">Open <?= nm_h($title) ?></a></section>
<?php endforeach; ?>
</div><p class="caption">Uses your authorized NodeMin login. Each tool checks access on every request.</p></main></body></html>
