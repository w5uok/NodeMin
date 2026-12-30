<?php
// W5UOK edit 2026-12-29: NodeMin session and manager authorization.
define('NODEMIN',true);
require __DIR__.'/app/Manager.php';
NmManager::open();
session_write_close();
function mon_report(string $kind): array { return NmManager::report($kind); }
if (($_GET['format'] ?? '')==='json') {
    header('Content-Type: application/json; charset=utf-8');
    try { echo json_encode(mon_report('system'),JSON_INVALID_UTF8_SUBSTITUTE); }
    catch (Throwable $e) { http_response_code(503); echo json_encode(['error'=>$e->getMessage()]); }
    exit;
}
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>System Status / NodeMin</title><script src="assets/system-status.js?v=manager-2" defer></script><link rel="stylesheet" href="assets/nodemin.css?v=skywarn-header-1"><script src="assets/nodemin.js?v=dusk-1" defer></script><script src="assets/skywarn-alerts.js?v=1" defer></script></head><body class="nm-manager"><div class="nm-manager-brand"><a href="/nodemin/"><span class="brand-mark">N<span></span></span><span class="standalone-brand-text">NodeMin<small>STATION CONSOLE</small></span></a><?php require_once __DIR__.'/app/AlertDisplay.php';NmAlertDisplay::compact(); ?><strong>NodeMin System Manager</strong><button type="button" id="theme-toggle" aria-label="Cycle Midnight, Dusk and Daylight themes">Switch theme</button></div><main>
<header><h1>System Status</h1><p>Read-only computer usage, network traffic and current connections.</p><p id="sample-time" class="subtle">Waiting for the first snapshot…</p><nav><a class="button" href="system-manager.php">System Manager</a><a class="button" href="system-firewall.php">Firewall</a><a class="button" href="system-login-history.php">Access History</a><a class="button" href="#connections">Connections</a><a class="button" href="#processes">Processes</a><a class="button" href="index.php">NodeMin</a></nav>
<div class="controls"><button id="refresh">Refresh now</button><label>Automatic refresh <select id="interval"><option value="0">Manual</option><option value="5">Every 5 seconds</option><option value="10">Every 10 seconds</option><option value="30">Every 30 seconds</option></select></label></div></header>
<div id="error" class="notice error" hidden></div>
<section class="cards"><article><h2>CPU busy</h2><strong id="cpu">—</strong><div class="bar"><span id="cpu-bar"></span></div><p id="cpu-detail"></p></article><article><h2>Memory used</h2><strong id="memory">—</strong><div class="bar"><span id="memory-bar"></span></div><p id="memory-detail"></p></article><article><h2>Uptime</h2><strong id="uptime">—</strong><p id="load"></p></article><article><h2>Temperature</h2><strong id="temperature">—</strong><p id="host"></p></article></section>
<section><h2>CPU cores and swap</h2><div class="scroll"><table><thead><tr><th>CPU</th><th>Busy</th><th>I/O wait</th></tr></thead><tbody id="cores"></tbody></table></div><p id="swap"></p></section>
<section><h2>Disk usage</h2><div class="scroll"><table><thead><tr><th>Mount</th><th>Used</th><th>Free</th><th>Total</th><th>Used %</th></tr></thead><tbody id="disks"></tbody></table></div></section>
<section><h2>Network interfaces and traffic</h2><p class="subtle">Rates are sampled per interface. VPN and physical interfaces can count the same traffic, so they are not added into one total.</p><div class="scroll"><table><thead><tr><th>Interface / state</th><th>Addresses</th><th>Receive rate</th><th>Send rate</th><th>Received total</th><th>Sent total</th><th>RX / TX errors</th></tr></thead><tbody id="interfaces"></tbody></table></div></section>
<section id="connections"><h2>Inbound and outbound connections</h2><p id="flow-source"></p><p id="flow-counts"></p><div id="notes" class="notice"></div><label>Show direction <select id="direction"><option value="">All</option><option value="inbound">Inbound</option><option value="outbound">Outbound</option><option value="forwarded">Forwarded / transit</option><option value="local">Local / loopback</option></select></label>
<h3>Kernel-tracked flows</h3><p class="subtle">Direction uses the kernel's original source/destination tuple and this computer's local addresses. Tracking can retain idle or recently closed entries. Reply source can reveal a translated destination.</p><div class="scroll"><table><thead><tr><th>Direction</th><th>Protocol / state</th><th>Original source</th><th>Original destination</th><th>Reply source</th></tr></thead><tbody id="flows"></tbody></table></div>

<!-- W5UOk edit - 2026-12-28: Added Port# to the Local endpoint heading in the below string at the end from<th>Local endpoint</th> to <th>Local endpoint / Port#</th> . -->
<h3>Current host sockets</h3><p class="subtle">TCP direction below is inferred from listening ports and is not definitive. UDP socket direction is left unknown unless kernel flow tracking supplies it above.</p><div class="scroll"><table><thead><tr><th>Direction estimate</th><th>Protocol / state</th><th>Local endpoint / Port#</th><th>Peer endpoint</th><th>Process / PID</th></tr></thead><tbody id="sockets"></tbody></table></div></section>
<section id="processes"><h2>Busy processes</h2><p id="process-count"></p><p class="subtle">CPU is sampled over the snapshot interval. 100% represents one logical CPU, so a multithreaded process can exceed 100%. Command arguments and environment variables are not collected.</p><div class="scroll"><table><thead><tr><th>PID</th><th>Process</th><th>User</th><th>State</th><th>CPU</th><th>Resident memory</th><th>Memory %</th></tr></thead><tbody id="process-list"></tbody></table></div></section>
<p class="subtle">Background refresh does not extend the one-hour NodeMin login timeout. Sign in to NodeMin again when it expires.</p></main></body></html>
