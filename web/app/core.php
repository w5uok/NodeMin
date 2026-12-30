<?php
// W5UOK edit 2026-12-29: small PHP view-model layer; no command execution.
declare(strict_types=1);
if (!defined('NODEMIN')) { http_response_code(404); exit; }
require_once __DIR__.'/Release.php';
const NM_VERSION = NmRelease::VERSION;
function nm_h(mixed $value): string { return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function nm_headers(): void {
    header('Content-Type: text/html; charset=utf-8');
    header('Cache-Control: no-store, private, max-age=0');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: same-origin');
    // W5UOK edit 2026-12-29: speaker selection is limited to this website.
    header('Permissions-Policy: microphone=(self), speaker-selection=(self), camera=()');
    // W5UOK edit 2026-12-29: allow only this HTTPS host's secure radio socket and local audio worklet.
    $host=$_SERVER['HTTP_HOST']??'';$socket=preg_match('/^(?:[A-Za-z0-9.-]+|\[[a-fA-F0-9:]+\])(?::[0-9]{1,5})?$/D',$host)?' wss://'.$host:'';
    // W5UOK edit 2026-12-29: nonce only the terminal renderer's generated styles.
    $style="'self'";if(($_GET['view']??null)==='terminal'){if(!defined('NM_TERMINAL_STYLE_NONCE'))define('NM_TERMINAL_STYLE_NONCE',base64_encode(random_bytes(24)));$style.=" 'nonce-".NM_TERMINAL_STYLE_NONCE."'";}
    header("Content-Security-Policy: default-src 'none'; script-src 'self'; style-src $style; connect-src 'self'$socket; worker-src 'self'; media-src 'self' blob:; base-uri 'none'; frame-ancestors 'self'; form-action 'self'");
}
function nm_json(array $data): never { header('Content-Type: application/json; charset=utf-8'); echo json_encode($data, JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE); exit; }
function nm_read(string $path, int $limit = 1048576): string {
    $handle = @fopen($path, 'rb'); if (!$handle) return '';
    try { return (string)stream_get_contents($handle, $limit); } finally { fclose($handle); }
}
function nm_config(string $path): array {$raw=nm_read($path);if($raw==='')return ['nodes'=>[]];$config=json_decode($raw,true);if(!is_array($config))throw new RuntimeException('NodeMin configuration is not valid JSON.');return $config;}
function nm_nodes(array $config): array {
    $nodes=[];foreach(array_slice($config['nodes']??[],0,128)as$values){if(!is_array($values))continue;$number=(string)($values['number']??'');if(!preg_match('/^[0-9]{3,10}$/D',$number))continue;$nodes[]=['number'=>$number,'name'=>nm_limit((string)($values['name']??'Node '.$number),120)];}return $nodes;
}
function nm_limit(string $value, int $maximum): string { return substr(str_replace(["\r", "\n", "\0"], ' ', $value), 0, $maximum); }
function nm_select_node(array $nodes, mixed $requested): ?array {
    if (!$nodes) return null;
    if ($requested === null) return $nodes[0];
    if (!is_string($requested)) throw new RuntimeException('Invalid node selection.');
    foreach ($nodes as $node) if ($node['number'] === $requested) return $node;
    throw new RuntimeException('Node is not configured in NodeMin.');
}
function nm_health(): array {
    $memory = nm_read('/proc/meminfo', 32768); $total = $available = null;
    if (preg_match('/^MemTotal:\s+(\d+)/m', $memory, $m)) $total = (float)$m[1] * 1024;
    if (preg_match('/^MemAvailable:\s+(\d+)/m', $memory, $m)) $available = (float)$m[1] * 1024;
    $temperature = trim(nm_read('/sys/class/thermal/thermal_zone0/temp', 64));
    $uptime = trim(nm_read('/proc/uptime', 128));
    // W5UOK edit 2026-12-29: host metrics are unprivileged and available before the asynchronous port lookup.
    $load=function_exists('sys_getloadavg')?sys_getloadavg():false;
    if(!is_array($load)||count($load)!==3){$fields=preg_split('/\s+/',trim(nm_read('/proc/loadavg',128)));$load=count($fields)>=3&&is_numeric($fields[0])&&is_numeric($fields[1])&&is_numeric($fields[2])?array_map('floatval',array_slice($fields,0,3)):[];}
    $diskTotal=@disk_total_space('/');$diskFree=@disk_free_space('/');
    return ['sampled_utc' => gmdate('c'), 'hostname' => gethostname() ?: 'ASL3 node',
        'uptime_seconds' => $uptime !== '' && is_numeric(explode(' ', $uptime)[0]) ? (float)explode(' ', $uptime)[0] : null,
        'memory_percent' => $total && $available !== null ? round(max(0, min(100, 100 * ($total - $available) / $total)), 1) : null,
        'temperature_f' => is_numeric($temperature) ? round((float)$temperature / 1000 * 9 / 5 + 32, 1) : null,
        'disk_percent' => $diskTotal!==false&&$diskTotal>0&&$diskFree!==false?round(max(0,min(100,100*($diskTotal-$diskFree)/$diskTotal)),1):null,
        'load' => $load];
}
// W5UOK edit 2026-12-30: optional Digital Voice links inspect files only; never activate the plugin.
function nm_digital_voice_link(string $website, string $private = '/etc/nodemin'): ?array {
    if(!is_file($website.'/digital-voice.php')||!is_file($website.'/digital-voice/Status.php'))return null;
    $file=$private.'/digital-voice.json';$state=is_link($file)?null:json_decode(nm_read($file,4096),true);
    $enabled=is_array($state)&&($state['schema']??null)===1&&($state['enabled']??null)===true;
    return ['group'=>'nodemin','name'=>'NodeMin Digital Voice','category'=>'Optional plugin','detail'=>'Open the analog and digital dashboard. '.($enabled?'Read-only status is enabled.':'The plugin is disabled; opening it does not activate services.').' Connection controls remain unavailable.','url'=>'/nodemin/digital-voice.php','available'=>true,'icon'=>'nodes','status'=>$enabled?'Read-only':'Disabled'];
}
function nm_applications(string $parent = '/var/www/html'): array {
    // W5UOK edit 2026-12-30: NodeMin tools first; third-party tools below, without Supermon/Freeloader shortcuts.
    $digitalVoice=nm_digital_voice_link($parent.'/nodemin');
    return [
        ...($digitalVoice===null?[]:[$digitalVoice]),
        ['group'=>'nodemin','name'=>'NodeMin System Manager','category'=>'NodeMin tools','detail'=>'Open Firewall, System Status and Access History from a dedicated management page. Uses your NodeMin login; administrator authorization is required.','url'=>'/nodemin/system-manager.php','available'=>is_file('/usr/local/sbin/nodemin-firewall-readonly')&&is_file('/usr/local/sbin/nodemin-system-readonly')&&is_file('/usr/local/sbin/nodemin-firewall-editor')&&is_file('/usr/local/sbin/nodemin-firewall-audit'),'icon'=>'shield'],
        ['group'=>'nodemin','name'=>'NodeMin Voice Announcements','category'=>'Station audio','detail'=>'Generate, upload, schedule and play announcements. Bundled PHP tools using your authorized NodeMin login.','url'=>'/nodemin/announcement-manager.php','available'=>is_file('/usr/local/sbin/nodemin-announcements'),'icon'=>'speaker'],
        ['group'=>'nodemin','name'=>'NodeMin File Loader & Editor','category'=>'NodeMin tools','detail'=>'Upload, download and edit selected ASL3 and website text files with line numbers, search and private backups. Administrator unlock required.','url'=>'/nodemin/file-editor.php','available'=>is_file('/usr/local/sbin/nodemin-files'),'icon'=>'settings'],
        ['group'=>'nodemin','name'=>'NodeMin Asterisk Service View','category'=>'NodeMin tools','detail'=>'View service and registration status, run diagnostic reports and manage Asterisk.','url'=>'/nodemin/index.php?view=asterisk','available'=>is_file('/usr/local/sbin/nodemin-asterisk'),'icon'=>'activity'],
        ['group'=>'nodemin','name'=>'NodeMin Terminal','category'=>'Linux administration','detail'=>'Open the native NodeMin terminal using your Pi Linux account.','url'=>'/nodemin/index.php?view=terminal','available'=>is_file('/etc/nodemin/terminal.json'),'icon'=>'settings'],
        ['group'=>'nodemin','name'=>'NodeMin Help','category'=>'Help & reference','detail'=>'Search built-in ASL3 commands, troubleshooting, files and port notes. Open official manuals or optional AI chat separately.','url'=>'/nodemin/index.php?view=help','available'=>true,'icon'=>'search'],
        ['group'=>'third-party','name'=>'SkywarnPlus-NG','category'=>'Weather alerts','detail'=>'Choose the original dashboard or the complete dashboard with NodeMin themes. Skywarn keeps its own login.','url'=>'/nodemin/index.php?view=settings&module=skywarn','links'=>[['label'=>'NodeMin-themed dashboard','url'=>'/nodemin/skywarn-dashboard.php'],['label'=>'Original Skywarn dashboard','url'=>'/skywarnplus-ng/']],'available'=>true,'icon'=>'activity'],
        ['group'=>'third-party','name'=>'Allmon 3','category'=>'Other dashboards','detail'=>'Open your independently installed Allmon 3 dashboard.','url'=>'/allmon3/','available'=>is_dir($parent.'/allmon3')||is_file('/usr/share/allmon3/index.html'),'icon'=>'activity'],
        ['group'=>'third-party','name'=>'AllScan','category'=>'Node directory','detail'=>'Open your installed AllScan node browser.','url'=>'/allscan/','available'=>is_file($parent.'/allscan/index.php'),'icon'=>'search'],
    ];
}
function nm_uptime(mixed $seconds): string {
    if (!is_numeric($seconds)) return 'Unavailable';
    $seconds = (int)$seconds; return intdiv($seconds, 86400) . 'd ' . intdiv($seconds % 86400, 3600) . 'h ' . intdiv($seconds % 3600, 60) . 'm';
}
function nm_route(string $view, array $model): string {
    if ($model['preview']) return ($view === 'overview' ? 'index' : $view) . '.html';
    return 'index.php?view=' . rawurlencode($view) . ($model['selected'] ? '&node=' . rawurlencode($model['selected']['number']) : '');
}
function nm_icon(string $name): string {
    $paths = [
        'grid' => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>',
        'nodes' => '<circle cx="5" cy="6" r="2"/><circle cx="19" cy="6" r="2"/><circle cx="12" cy="18" r="2"/><path d="m7 7 4 9m6-9-4 9M7 6h10"/>',
        'mic' => '<rect x="9" y="2" width="6" height="13" rx="3"/><path d="M5 10v2a7 7 0 0 0 14 0v-2M12 19v3m-4 0h8"/>',
        'activity' => '<path d="M2 12h5l3-8 4 16 3-8h5"/>',
        'shield' => '<path d="m12 2 8 3v6c0 5-8 10-8 10S4 16 4 11V5l8-3Z"/><path d="m8 11 3 3 5-6"/>',
        'settings' => '<path d="M4 6h16M4 12h16M4 18h16"/><circle cx="8" cy="6" r="2"/><circle cx="16" cy="12" r="2"/><circle cx="10" cy="18" r="2"/>',
        'arrow' => '<path d="M5 12h14m-5-5 5 5-5 5"/>',
        'speaker' => '<path d="M4 9h4l6-5v16l-6-5H4V9Zm13-2c4 3 4 7 0 10"/>',
        'search' => '<circle cx="10" cy="10" r="6"/><path d="m15 15 6 6"/>',
    ];
    return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($paths[$name] ?? $paths['grid']) . '</svg>';
}
function nm_render(array $model, string $view): void { require __DIR__ . '/layout.php'; }
function nm_asl_snapshot(array $config,string $node,string $state): array {
    $path=$state.'/cache/node-'.$node.'.json';$lock=fopen($state.'/cache/node-'.$node.'.lock','c');
    if(!$lock||!flock($lock,LOCK_EX|LOCK_NB))throw new RuntimeException('A status refresh is already in progress. Try again shortly.');
    try{
        $cached=json_decode(nm_read($path,262144),true);$mtime=@filemtime($path);
        // W5UOK edit 2026-12-29: share two-second activity snapshots across viewers.
        if(is_array($cached)&&$mtime!==false&&time()-$mtime>=0&&time()-$mtime<2){$cached['age_seconds']=time()-$mtime;return $cached;}
        $data=(new NmAsl($config))->snapshot($node);$data['age_seconds']=0;$encoded=json_encode($data,JSON_THROW_ON_ERROR|JSON_INVALID_UTF8_SUBSTITUTE);
        $temp=tempnam($state.'/cache','.nm-');if($temp===false)throw new RuntimeException('Cannot cache node status.');
        try{chmod($temp,0600);if(file_put_contents($temp,$encoded)!==strlen($encoded)||!rename($temp,$path))throw new RuntimeException('Cannot cache node status.');}finally{if(is_file($temp))unlink($temp);}
        return $data;
    }finally{flock($lock,LOCK_UN);fclose($lock);}
}
