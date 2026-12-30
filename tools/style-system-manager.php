<?php
// Legacy recovery utility only: retained so older external-manager theme records can be undone.
// The beta uses native NodeMin pages. This tool is not part of normal setup.
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

function nm_manager_theme(string $source, string $name): string {
    if (strlen($source) > 524288 || str_contains($source, 'NODEMIN MANAGER THEME')) throw new RuntimeException('Unsupported or already themed file: '.$name);
    if (substr_count($source, '</head>') !== 1 || substr_count($source, '<body>') !== 1) throw new RuntimeException('Unexpected page structure: '.$name);
    if ($name === 'firewall-view.php') {
        $old = "style-src 'unsafe-inline';";
        if (substr_count($source, $old) !== 1) throw new RuntimeException('Unexpected manager content policy.');
        $source = str_replace($old, "style-src 'self' 'unsafe-inline'; script-src 'self';", $source);
    }
    $head = '<!-- NODEMIN MANAGER THEME / W5UOK edit 2026-12-29 -->'."\n".
        '<link rel="stylesheet" href="/nodemin/assets/nodemin.css?v=manager-1">'."\n".
        '<script src="/nodemin/assets/nodemin.js?v=manager-1" defer></script>'."\n";
    $bar = '<div class="nm-manager-brand"><a href="/nodemin/">NodeMin <span>STATION CONSOLE</span></a><strong>System Manager</strong><button type="button" id="theme-toggle" aria-label="Switch light and dark theme">Switch theme</button></div>';
    $source = str_replace('<body>', '<body class="nm-manager">'.$bar, str_replace('</head>', $head.'</head>', $source));
    if ($name === 'firewall-view.php') {
        $denied = '<h2>Supermon login required</h2><p><a href="index.php">Log in to Supermon</a>, then reopen Firewall &amp; Routing.</p>';
        $styled = '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>System Manager / NodeMin</title>'.$head.'</head><body class="nm-manager">'.$bar.'<main class="login"><h1>System Manager</h1><p>This installed application requires its existing Supermon login and separate manager password.</p><p><a class="button" href="index.php">Log in to Supermon</a></p><p><a href="/nodemin/">Return to NodeMin</a></p></main></body></html>';
        if (substr_count($source,$denied)!==1) throw new RuntimeException('Unexpected login gate; no files changed.');
        $source = str_replace($denied,$styled,$source);
    }
    return $source;
}

// Tests may include only the transformation; normal CLI execution remains root-only.
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') !== __FILE__) return;
try {
    if (!function_exists('posix_geteuid') || posix_geteuid() !== 0) throw new RuntimeException('Use sudo php tools/style-system-manager.php');
    require dirname(__DIR__).'/lib/Installer.php';
    umask(0077);
    $option = $argv[1] ?? '';
    if (count($argv) > 2 || !in_array($option, ['', '--check', '--uninstall'], true)) throw new RuntimeException('Use no option, --check, or --uninstall.');
    $dir = '/var/www/html/supermon';
    $state = '/var/lib/nodemin/install';
    $recordPath = $state.'/manager-theme.json';
    \NodeMin\Installer::regularPath($recordPath);
    $files = ['firewall-view.php','firewall-auth.php','system-status.php','firewall-login-history.php'];
    foreach ($files as $file) \NodeMin\Installer::regularPath($dir.'/'.$file);
    if ($option === '--uninstall') {
        if (!is_file($recordPath)) { echo "No NodeMin manager theme is installed.\n"; exit; }
        $record = json_decode(\NodeMin\Installer::read($recordPath), true, 64, JSON_THROW_ON_ERROR);
        if (($record['schema'] ?? null) !== 1 || array_keys($record['files'] ?? []) !== $files) throw new RuntimeException('Unexpected theme recovery record.');
        foreach ($record['files'] as $name=>$item) {
            if (!is_file($dir.'/'.$name) || !hash_equals($item['themed'], hash_file('sha256', $dir.'/'.$name))) throw new RuntimeException('Manager file changed; review before restoring: '.$name);
            $original = base64_decode($item['original'], true);
            if ($original === false || !hash_equals($item['original_hash'], hash('sha256', $original))) throw new RuntimeException('Invalid recovery copy.');
        }
        foreach ($record['files'] as $name=>$item) {
            \NodeMin\Installer::put($dir.'/'.$name, base64_decode($item['original'], true), $item['mode'], $item['gid']);
            if (!chown($dir.'/'.$name, $item['uid'])) throw new RuntimeException('Cannot restore owner.');
        }
        \NodeMin\Installer::remove($recordPath);
        echo "Original System Manager appearance restored. Authentication and firewall rules were not changed.\n";
        exit;
    }
    if (is_file($recordPath)) throw new RuntimeException('Theme already installed. Remove it before updating System Manager or reapplying.');
    if (!is_file('/var/www/html/nodemin/assets/nodemin.css') || !is_file('/var/www/html/nodemin/assets/nodemin.js')) throw new RuntimeException('Install NodeMin first.');
    $record = ['schema'=>1,'files'=>[]]; $plan=[];
    foreach ($files as $name) {
        $path=$dir.'/'.$name;
        if (!is_file($path)) throw new RuntimeException('Install the PHP System Manager first: '.$name.' is missing.');
        $old=\NodeMin\Installer::read($path); $new=nm_manager_theme($old,$name); $stat=stat($path);
        $plan[$name]=$new;
        $record['files'][$name]=['original'=>base64_encode($old),'original_hash'=>hash('sha256',$old),'themed'=>hash('sha256',$new),'mode'=>$stat['mode']&0777,'uid'=>$stat['uid'],'gid'=>$stat['gid']];
    }
    if ($option === '--check') { echo "Four System Manager pages are compatible with the NodeMin theme. No files changed.\n"; exit; }
    \NodeMin\Installer::directory($state,0700);
    $lock=fopen($state.'/lock','c');
    if (!$lock || !flock($lock, LOCK_EX|LOCK_NB)) throw new RuntimeException('Another NodeMin operation is running.');
    try {
        if (is_file($recordPath)) throw new RuntimeException('Theme state changed; retry after review.');
        foreach ($record['files'] as $name=>$item) if (!hash_equals($item['original_hash'],hash_file('sha256',$dir.'/'.$name))) throw new RuntimeException('Manager files changed; retry after review.');
        \NodeMin\Installer::put($recordPath,\NodeMin\Installer::encode($record),0600);
        $written=[];
        try {
            foreach ($plan as $name=>$bytes) {
                $item=$record['files'][$name];
                \NodeMin\Installer::put($dir.'/'.$name,$bytes,$item['mode'],$item['gid']); $written[]=$name;
                if (!chown($dir.'/'.$name,$item['uid'])) throw new RuntimeException('Cannot preserve owner.');
            }
        } catch (Throwable $error) {
            foreach (array_reverse($written) as $name) { $item=$record['files'][$name];\NodeMin\Installer::put($dir.'/'.$name,base64_decode($item['original'],true),$item['mode'],$item['gid']);chown($dir.'/'.$name,$item['uid']); }
            \NodeMin\Installer::remove($recordPath); throw $error;
        }
    } finally { flock($lock,LOCK_UN); fclose($lock); }
    echo "NodeMin theme applied to System Manager, its password page, System Status and Login History.\nExisting Supermon and secondary manager authentication remain required.\nUndo before updating/removing either application: sudo php tools/style-system-manager.php --uninstall\n";
} catch (Throwable $error) { fwrite(STDERR,'Stopped: '.$error->getMessage()."\n"); exit(1); }
