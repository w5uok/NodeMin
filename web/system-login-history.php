<?php
// W5UOK edit 2026-12-29: NodeMin-protected existing manager audit history.
define('NODEMIN',true);
require __DIR__.'/app/Manager.php';
NmManager::open();
session_write_close();
function mon_report(string $kind): array { return NmManager::report($kind,['action'=>'history']); }
function mon_h($v): string { return nm_h($v); }
$data=null; $error=null;
try { $data=mon_report('audit'); } catch (Throwable $e) { $error=$e->getMessage(); }
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Login History / NodeMin</title><link rel="stylesheet" href="assets/nodemin.css?v=skywarn-header-1"><script src="assets/nodemin.js?v=dusk-1" defer></script><script src="assets/skywarn-alerts.js?v=1" defer></script></head><body class="nm-manager"><div class="nm-manager-brand"><a href="/nodemin/"><span class="brand-mark">N<span></span></span><span class="standalone-brand-text">NodeMin<small>STATION CONSOLE</small></span></a><?php require_once __DIR__.'/app/AlertDisplay.php';NmAlertDisplay::compact(); ?><strong>NodeMin System Manager</strong><button type="button" id="theme-toggle" aria-label="Cycle Midnight, Dusk and Daylight themes">Switch theme</button></div><main><header><h1>System Manager Access History</h1><p>NodeMin System Manager access events. History starts with the native NodeMin backend.</p><nav><a class="button" href="system-manager.php">System Manager</a><a class="button" href="system-firewall.php">Firewall</a><a class="button" href="system-status.php">System Status</a><a class="button" href="system-login-history.php">Refresh history</a></nav></header>
<?php if($error): ?><div class="notice error"><?= mon_h($error) ?></div><?php endif; ?>
<?php if($data): ?><section><p><?= mon_h($data['retention']??'') ?></p><p class="subtle">Times are UTC. NodeMin manager entries identify the authenticated account in the Browser field. Logs from a separately installed System Manager remain with that package. Passwords, candidate passwords, tokens and session cookies are never included.</p><div class="scroll"><table><thead><tr><th>Time (UTC)</th><th>Event</th><th>Source IP</th><th>Actor</th><th>Browser</th></tr></thead><tbody><?php foreach(($data['entries']??[]) as $entry): ?><tr><td><?= mon_h($entry['utc']??'') ?></td><td><?= mon_h($entry['event']??'') ?></td><td><?= mon_h($entry['ip']??'') ?></td><td><?= mon_h($entry['actor']??'') ?></td><td><?= mon_h($entry['browser']??'') ?></td></tr><?php endforeach; ?></tbody></table></div></section><?php endif; ?>
</main></body></html>
