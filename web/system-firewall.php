<?php
// W5UOK edit 2026-12-29: dedicated firewall page; retain authenticated preview, apply and timed rollback.
define('NODEMIN',true);
require __DIR__.'/app/Manager.php';
NmManager::open(true);
// W5UOK edit 2026-12-30: show the shell immediately; a separate authenticated GET collects the report.
$isReport=($_GET['report']??'')==='1';
set_time_limit(90);
function h($value): string { return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function collect(string $which, ?array $request=null): array { return NmManager::report($which,$request); }
if (empty($_SESSION['fw_csrf'])) { $_SESSION['fw_csrf'] = bin2hex(random_bytes(32)); }
$csrf = $_SESSION['fw_csrf'];
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!is_string($_POST['csrf'] ?? null) || !hash_equals($csrf, $_POST['csrf'])) {
        http_response_code(403); exit('Invalid request token. Reload the page and try again.');
    }
    try {
        $action = $_POST['action'] ?? '';
        if ($action === 'preview') {
            $proposal = [];
            foreach (['scope','name','kind','operation'] as $key) { $proposal[$key] = is_string($_POST[$key] ?? null) ? $_POST[$key] : ''; }
            foreach (['new','old'] as $prefix) {
                $proposal[$prefix] = [];
                foreach (['service','port','protocol','toport','toaddr'] as $key) {
                    $value = $_POST[$prefix . '_' . $key] ?? '';
                    $proposal[$prefix][$key] = is_string($value) ? trim($value) : '';
                }
            }
            $result = collect('editor', ['action'=>'preview','proposal'=>$proposal]);
            $_SESSION['fw_preview'] = ['proposal'=>$proposal,'items'=>$result['items'],'fingerprint'=>$result['fingerprint']];
        } elseif ($action === 'apply') {
            $preview = $_SESSION['fw_preview'] ?? null;
            if (!is_array($preview)) { throw new RuntimeException('Preview the change first.'); }
            $result = collect('editor', ['action'=>'apply','proposal'=>$preview['proposal'],'fingerprint'=>$preview['fingerprint']]);
            $_SESSION['fw_pending'] = ['id'=>$result['id'],'token'=>$result['token']];
            unset($_SESSION['fw_preview']);
            $_SESSION['fw_message'] = 'Temporary change applied. Confirm within two minutes to save it, or it will be automatically undone.';
        } elseif ($action === 'cancel-preview') {
            unset($_SESSION['fw_preview']);
        } elseif (in_array($action, ['confirm','revert'], true)) {
            $pending = $_SESSION['fw_pending'] ?? null;
            if (!is_array($pending)) { throw new RuntimeException('No pending change belongs to this browser session.'); }
            $result = collect('editor', ['action'=>$action,'id'=>$pending['id'],'token'=>$pending['token']]);
            unset($_SESSION['fw_pending']);
            $_SESSION['fw_message'] = $result['state'] === 'confirmed' ? 'Change confirmed and saved permanently.' : 'Change reverted. Previous settings restored.';
        } else { throw new RuntimeException('Unsupported action.'); }
    } catch (Throwable $error) { $_SESSION['fw_error'] = $error->getMessage(); }
    session_write_close(); header('Location: system-firewall.php', true, 303); exit;
}
$message = $_SESSION['fw_message'] ?? null; if($isReport)unset($_SESSION['fw_message']);
$error = $_SESSION['fw_error'] ?? null; if($isReport)unset($_SESSION['fw_error']);
$pending = $_SESSION['fw_pending'] ?? null;
$pendingInfo = null;
if (is_array($pending)) {
    try {
        $pendingInfo = collect('editor', ['action'=>'status','id'=>$pending['id'],'token'=>$pending['token']]);
        if ($pendingInfo['state'] !== 'pending' && $pendingInfo['state'] !== 'rollback_failed') {
            $message = 'Previous change status: ' . $pendingInfo['state']; unset($_SESSION['fw_pending']); $pending = null;
        }
    } catch (Throwable $e) { $error = $e->getMessage(); }
}
$preview = $_SESSION['fw_preview'] ?? null;
if(!$isReport){if($message!==null)$_SESSION['fw_message']=$message;if($error!==null)$_SESSION['fw_error']=$error;}
session_write_close();
$report = null;
try { if($isReport)$report = collect('report'); } catch (Throwable $e) { $error = $e->getMessage(); }
$sections = [];
foreach (($report['sections'] ?? []) as $section) { $sections[$section['key']] = $section; }
$zones = $report['zones'] ?? ['live'=>[], 'saved'=>[]];
$policies = $report['policies'] ?? ['live'=>[], 'saved'=>[]];
$defs = $report['definitions'] ?? ['live'=>[], 'saved'=>[]];
function active_zone(array $zone): bool {
    return !empty($zone['active']) || trim($zone['fields']['interfaces'] ?? '') !== '' || trim($zone['fields']['sources'] ?? '') !== '';
}
$activeNames = [];
foreach ($zones['live'] as $zone) { if (active_zone($zone)) { $activeNames[] = $zone['name']; } }
function service_ports(string $name, array $definitions, array $seen = []): array {
    if (in_array($name, $seen, true)) { return ['Recursive definition — see details']; }
    $seen[] = $name;
    if (!isset($definitions[$name])) { return ['Definition unavailable — see details']; }
    $d = $definitions[$name];
    $ports = preg_split('/\s+/', trim($d['ports'] ?? ''), -1, PREG_SPLIT_NO_EMPTY);
    foreach (preg_split('/\s+/', trim($d['includes'] ?? ''), -1, PREG_SPLIT_NO_EMPTY) as $included) {
        $ports = array_merge($ports, service_ports($included, $definitions, $seen));
    }
    if (trim($d['protocols'] ?? '') !== '') { $ports[] = 'IP protocols: ' . $d['protocols']; }
    return array_values(array_unique($ports ?: ['No numbered ports in this definition']));
}
function direction(array $policy): string {
    $in = preg_split('/\s+/', trim($policy['fields']['ingress-zones'] ?? ''));
    $out = preg_split('/\s+/', trim($policy['fields']['egress-zones'] ?? ''));
    if (in_array('HOST', $in, true)) { return 'Outbound'; }
    if (in_array('HOST', $out, true)) { return 'Inbound'; }
    return 'Forwarded traffic';
}
function fields_form(string $prefix, string $title): void { ?>
<fieldset><legend><?= h($title) ?></legend>
<label>Service name (for Service rules)<input name="<?= h($prefix) ?>_service" maxlength="80" placeholder="e.g. iax2 or Http--888-888"></label>
<div class="columns"><label>Port (for Port / Forward rules)<input name="<?= h($prefix) ?>_port" inputmode="numeric" placeholder="1–65535"></label><label>Protocol<select name="<?= h($prefix) ?>_protocol"><option value="tcp">TCP</option><option value="udp">UDP</option></select></label></div>
<div class="columns"><label>Destination port (Forward rules)<input name="<?= h($prefix) ?>_toport" inputmode="numeric" placeholder="1–65535"></label><label>Destination IPv4 (Forward rules)<input name="<?= h($prefix) ?>_toaddr" placeholder="Blank = this server"></label></div></fieldset>
<?php }
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Firewall / NodeMin System Manager</title>
<link rel="stylesheet" href="assets/nodemin.css?v=skywarn-header-1"><script src="assets/nodemin.js?v=dusk-1" defer></script><script src="assets/firewall-report.js?v=1" defer></script><script src="assets/skywarn-alerts.js?v=1" defer></script></head><body class="nm-manager"><div class="nm-manager-brand"><a href="/nodemin/"><span class="brand-mark">N<span></span></span><span class="standalone-brand-text">NodeMin<small>STATION CONSOLE</small></span></a><?php require_once __DIR__.'/app/AlertDisplay.php';NmAlertDisplay::compact(); ?><strong>NodeMin System Manager</strong><button type="button" id="theme-toggle" aria-label="Cycle Midnight, Dusk and Daylight themes">Switch theme</button></div><main data-firewall-ready="<?= $isReport?'true':'false' ?>">
<header><h1>Firewall &amp; Routing</h1><p>Inbound services, outbound policies, port forwarding and a controlled rule editor.</p>
<?php if ($report): ?><p class="subtle">Host: <?= h($report['host']) ?> · Snapshot: <?= h($report['sampled_utc']) ?> (UTC)</p><?php endif; ?>
<nav><a class="button" href="system-manager.php">System Manager</a><a class="button" href="system-status.php">System Status</a><a class="button" href="system-login-history.php">Login History</a><a class="button" href="system-firewall.php">Refresh</a><a class="button" href="#inbound">Inbound</a><a class="button" href="#outbound">Outbound</a><a class="button" href="#forwarding">Port forwarding</a><a class="button" href="#editor">Edit rules</a><a class="button" href="index.php">Return to NodeMin</a></nav><form method="post" action="index.php"><input type="hidden" name="action" value="logout"><input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>"><button>Sign out of NodeMin</button></form></header>
<?php if ($message): ?><div class="notice ok"><?= h($message) ?></div><?php endif; ?>
<?php if ($error): ?><div class="notice error"><?= h($error) ?></div><?php endif; ?>
<?php if(!$isReport): ?><section class="panel"><p id="firewall-loading-status" role="status" aria-live="polite">Loading current firewall and routing information...</p><button type="button" class="button" id="firewall-report-retry" hidden>Retry report</button><noscript><p><a href="system-firewall.php?report=1">Load the complete report</a></p></noscript></section><?php else: ?>
<?php if ($pending): ?><section class="warning"><h2>Temporary change awaiting confirmation</h2><p>Confirm only after checking access and the intended service. Otherwise the independent timer restores the previous entries after two minutes. Saved settings have not yet been changed.</p>
<?php if ($pendingInfo): ?><p>Deadline: <?= h(gmdate('Y-m-d H:i:s', (int)$pendingInfo['expires'])) ?> UTC · State: <?= h($pendingInfo['state']) ?></p><?php endif; ?>
<div class="actions"><?php foreach (['confirm'=>'Confirm and save permanently','revert'=>'Undo change now'] as $a=>$label): ?><form method="post"><input type="hidden" name="csrf" value="<?= h($csrf) ?>"><input type="hidden" name="action" value="<?= h($a) ?>"><button class="<?= $a==='confirm'?'confirm':'danger' ?>"><?= h($label) ?></button></form><?php endforeach; ?></div></section><?php endif; ?>
<?php if ($report): ?>
<section id="inbound"><h2>Inbound — services and port numbers</h2><p>Rules applied to traffic arriving through each zone. Named services are resolved from their actual definitions, including custom names.</p>
<div class="scroll"><table><thead><tr><th>Settings</th><th>Zone / interfaces</th><th>Assigned service or rule</th><th>Port / protocol</th></tr></thead><tbody>
<?php $rows=0; foreach (['live','saved'] as $scope): foreach ($zones[$scope] as $zone): if (!in_array($zone['name'],$activeNames,true)) { continue; } $f=$zone['fields'];
foreach (preg_split('/\s+/',trim($f['services']??''),-1,PREG_SPLIT_NO_EMPTY) as $name): $rows++; ?>
<tr><td><?= h(ucfirst($scope)) ?></td><td><strong><?= h($zone['name']) ?></strong><br><?= h($f['interfaces']??'') ?></td><td><?= h($name) ?></td><td><?= h(implode(', ',service_ports($name,$defs[$scope]))) ?></td></tr>
<?php endforeach; foreach (preg_split('/\s+/',trim($f['ports']??''),-1,PREG_SPLIT_NO_EMPTY) as $entry): $rows++; ?>
<tr><td><?= h(ucfirst($scope)) ?></td><td><?= h($zone['name']) ?></td><td>Explicit port allowance</td><td><?= h($entry) ?></td></tr>
<?php endforeach; endforeach; endforeach; if(!$rows): ?><tr><td colspan="4">No service/port rows available. Check command details for errors.</td></tr><?php endif; ?>
</tbody></table></div><p class="subtle">These are configured allowances, not a guarantee of internet reachability. Removing an explicit allowance may leave another service or rich rule permitting the same port. Source-restricted rich rules are shown below.</p></section>
<section><h2>Rich rules and zone behavior</h2><div class="scroll"><table><tr><th>Settings / zone</th><th>Target / forwarding</th><th>Exact rich rules</th></tr>
<?php foreach(['live','saved'] as $scope): foreach($zones[$scope] as $zone): if(!in_array($zone['name'],$activeNames,true)){continue;} $f=$zone['fields']; ?><tr><td><?= h(ucfirst($scope).' / '.$zone['name']) ?></td><td>Target: <?= h($f['target']??'') ?><br>Intra-zone forwarding: <?= h($f['forward']??'') ?><br>Masquerade: <?= h($f['masquerade']??'') ?></td><td><pre><?= h($f['rich rules']?:'None listed') ?></pre></td></tr><?php endforeach; endforeach; ?></table></div><p class="subtle">“Forward: yes” enables intra-zone forwarding; it is separate from port-to-port translations. Rich rules are retained and displayed verbatim in this version.</p></section>
<section id="outbound"><h2>Outbound and policy directions</h2><div class="scroll"><table><tr><th>Settings</th><th>Policy / direction</th><th>From → To</th><th>Target / allowances</th></tr>
<?php $hasOutbound=false; foreach(['live','saved'] as $scope): foreach($policies[$scope] as $policy): $f=$policy['fields']; $d=direction($policy); if($scope==='live'&&$d==='Outbound'){$hasOutbound=true;} ?><tr><td><?= h(ucfirst($scope)) ?><?= $policy['active']?' · active':'' ?></td><td><?= h($policy['name']) ?><br><strong><?= h($d) ?></strong></td><td><?= h($f['ingress-zones']??'') ?> → <?= h($f['egress-zones']??'') ?></td><td>Target: <?= h($f['target']??'') ?><br>Services: <?= h($f['services']??'') ?><br>Ports: <?= h($f['ports']??'') ?><pre><?= h($f['rich rules']?:'No rich rules listed') ?></pre></td></tr><?php endforeach; endforeach; ?></table></div>
<?php if(!$hasOutbound): ?><p>No HOST-originating outbound policy was returned. This does not by itself prove that all outbound traffic is allowed; inspect the kernel rules below.</p><?php endif; ?>
<h3>Kernel base-chain defaults</h3><div class="scroll"><table><tr><th>Direction / hook</th><th>Family / table / chain</th><th>Base policy</th></tr><?php foreach(($report['chain_defaults']??[]) as $chain): ?><tr><td><?= h($chain['hook']) ?></td><td><?= h($chain['family'].' / '.$chain['table'].' / '.$chain['name']) ?></td><td><?= h($chain['policy']) ?></td></tr><?php endforeach; ?></table></div><p class="subtle">Base policies are not the final verdict for every packet: earlier rules, other base chains, and connection state can affect the result.</p></section>
<section id="forwarding"><h2>Port forwarding — incoming port → destination</h2><div class="scroll"><table><tr><th>Settings / owner</th><th>Protocol</th><th>Incoming port</th><th>Destination IP</th><th>Destination port</th></tr>
<?php $forwards=0; foreach(['live','saved'] as $scope): foreach(array_merge($zones[$scope],$policies[$scope]) as $owner): $text=$owner['fields']['forward-ports']??''; preg_match_all('/port=([^:\s]+):proto=([^:\s]+):toport=([^:\s]*):toaddr=([^\s]*)/',$text,$matches,PREG_SET_ORDER); foreach($matches as $m): $forwards++; ?><tr><td><?= h(ucfirst($scope).' / '.$owner['name']) ?></td><td><?= h($m[2]) ?></td><td><?= h($m[1]) ?></td><td><?= h($m[4]?:'This server') ?></td><td><?= h($m[3]?:'Unchanged') ?></td></tr><?php endforeach; endforeach; endforeach; if(!$forwards): ?><tr><td colspan="5">No firewalld forward-port entries were returned. Rich-rule translations or other nftables rules, if present, remain in the detailed output.</td></tr><?php endif; ?></table></div><p class="subtle">This is Debian's forwarding configuration. External router translations are outside this report.</p></section>
<?php endif; ?>
<section id="editor"><h2>Edit firewall allowances and forward ports</h2><p>Preview → Apply temporarily → Confirm and save. Unconfirmed changes are rolled back after two minutes. This version preserves web/SSH management services and supports one port per entry.</p><p class="subtle">Zone targets, interface assignments, masquerade, rich rules, and policy creation remain view-only. Existing outbound policies can have allowances edited; no outbound policy is created automatically.</p>
<?php if(is_array($preview)&&!$pending): ?><div class="notice warning"><h3>Review proposed change</h3><div class="scroll"><table><tr><th>Target</th><th>Entry</th><th>Requested state</th><th>Current live / saved</th></tr><?php foreach($preview['items'] as $item): ?><tr><td><?= h($item['scope'].' / '.$item['name']) ?></td><td><?= h($item['kind'].': '.$item['value']) ?></td><td><?= $item['desired']?'Present (allowance / forward)':'Absent' ?></td><td><?= $item['before_live']?'Present':'Absent' ?> / <?= $item['before_saved']?'Present':'Absent' ?></td></tr><?php endforeach; ?></table></div><div class="actions"><?php foreach(['apply'=>'Apply temporarily (2 minutes)','cancel-preview'=>'Cancel preview'] as $a=>$label): ?><form method="post"><input type="hidden" name="csrf" value="<?= h($csrf) ?>"><input type="hidden" name="action" value="<?= h($a) ?>"><button><?= h($label) ?></button></form><?php endforeach; ?></div></div><?php endif; ?>
<?php if(!$pending): ?><form method="post"><input type="hidden" name="csrf" value="<?= h($csrf) ?>"><input type="hidden" name="action" value="preview">
<div class="columns"><label>Target type<select name="scope"><option value="zone">Inbound zone</option><option value="policy">Existing outbound policy</option></select></label><label>Zone or policy name<input name="name" list="firewall-targets" value="allstarlink" required maxlength="80"><datalist id="firewall-targets"><option value="allstarlink"><option value="44NetConnect"><?php foreach(($policies['live']??[]) as $policy): if(direction($policy)==='Outbound'): ?><option value="<?= h($policy['name']) ?>"><?php endif; endforeach; ?></datalist></label></div>
<div class="columns"><label>Rule type<select name="kind"><option value="service">Service allowance</option><option value="port">Explicit port allowance</option><option value="forward-port">Port forwarding (IPv4)</option></select></label><label>Operation<select name="operation"><option value="add">Add</option><option value="remove">Remove</option><option value="replace">Replace existing entry</option></select></label></div>
<p class="subtle">Fill only the fields for the selected rule type. Add uses New; Remove uses Existing; Replace uses both.</p>
<?php fields_form('new','New entry — Add / Replace'); fields_form('old','Existing entry — Remove / Replace'); ?>
<button>Preview change</button></form><?php else: ?><p>Finish or undo the pending change before starting another.</p><?php endif; ?></section>
<?php if($report): ?><details><summary>Interfaces, routes and raw command details</summary><?php foreach($report['sections'] as $section): if($section['key']==='nft_json'){continue;} ?><h3><?= h($section['title']) ?> <span class="pill"><?= h($section['status']) ?></span></h3><code><?= h($section['command']) ?></code><pre><?= h($section['output']?:'No entries returned') ?></pre><?php if($section['truncated']): ?><p>Output shortened.</p><?php endif; ?><?php endforeach; ?></details><?php endif; ?>
<p class="subtle">NodeMin login required. Reports refresh manually. Confirmed firewall changes remain if this manager is uninstalled.</p>
<?php endif; ?></main></body></html>
