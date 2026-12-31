<?php
// Copyright (C) 2026 W5UOK. SPDX-License-Identifier: GPL-3.0-or-later
declare(strict_types=1);
require dirname(__DIR__).'/lib/Installer.php';
require dirname(__DIR__).'/tools/bootstrap-node.php';
if (PHP_OS_FAMILY !== 'Windows' && posix_geteuid() !== 0) {
    fwrite(STDERR, "Run these isolated ownership fixtures with sudo php tests/bootstrap-node.php.\n");
    exit(1);
}
$count = 0;
function check(bool $ok, string $name): void {
    global $count;
    if (!$ok) throw new RuntimeException('FAIL '.$name);
    echo 'PASS ', $name, "\n";
    $count++;
}
function refuses(callable $action, string $name): void {
    $failed = false;
    try { $action(); } catch (RuntimeException) { $failed = true; }
    check($failed, $name);
}
$root = sys_get_temp_dir().'/nodemin-node-check-'.bin2hex(random_bytes(8));
mkdir($root, 0700);
try {
    check(NmBootstrapNode::running("Local nodes:\n27930\n") === ['27930'], 'running local node parsed');
    check(NmBootstrapNode::running("27930\n27930\n1900\n") === ['27930','1900'], 'multiple local nodes deduplicated');
    refuses(fn() => NmBootstrapNode::running("node27930\n27930; command\n"), 'non-node output cannot configure radio');
    refuses(fn() => NmBootstrapNode::running(str_repeat('x',131073)), 'oversized probe refused');
    check(NmBootstrapNode::select(['27930'], fn($p) => '') === '27930', 'single node requires confirmation and accepts default');
    refuses(fn() => NmBootstrapNode::select(['27930'], fn($p) => 'n'), 'declining node stops setup');
    check(NmBootstrapNode::select(['27930','1900'], fn($p) => '1900') === '1900', 'operator chooses one running node');
    refuses(fn() => NmBootstrapNode::select(['27930','1900'], fn($p) => '99999; command'), 'unknown or injected selection refused');
    refuses(fn() => NmBootstrapNode::configured(['nodes'=>[['number'=>'27930'],['number'=>'27930']]]), 'duplicate saved nodes refused');
    $configPath=$root.'/etc/nodemin/config.json';
    mkdir(dirname($configPath),0700,true);
    $config=['nodes'=>[], 'ami'=>['secret'=>'fixture-only-hidden-value'], 'station'=>['callsign'=>'TEST'], 'user_admin_users'=>['fixture']];
    $before=json_encode($config,JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR)."\n";
    file_put_contents($configPath,$before);chmod($configPath,0640);
    $installer=new \NodeMin\Installer(dirname(__DIR__),$root);
    $probe=fn() => "Local nodes:\n27930\n";
    refuses(fn() => NmBootstrapNode::configure($installer,$configPath,$probe,fn($p) => 'no'), 'declined configuration does not enable radio');
    check(file_get_contents($configPath)===$before, 'cancel leaves configuration byte-for-byte unchanged');
    $result=NmBootstrapNode::configure($installer,$configPath,$probe,fn($p) => 'y');
    $saved=json_decode(file_get_contents($configPath),true,32,JSON_THROW_ON_ERROR);
    check($result['changed'] && $saved['nodes']===[['number'=>'27930','name'=>'Node 27930']], 'fresh setup saves confirmed node before radio');
    unset($saved['nodes']);$preserved=$config;unset($preserved['nodes']);
    check($saved===$preserved, 'hidden AMI values account roles and station fields preserved');
    check(file_get_contents($result['backup'].'/config.json')===$before, 'private recovery preserves exact previous configuration');
    $savedBytes=file_get_contents($configPath);
    $unexpected=static function () { throw new RuntimeException('Existing nodes must not trigger discovery or a prompt.'); };
    $again=NmBootstrapNode::configure($installer,$configPath,$unexpected,$unexpected);
    check(!$again['changed'] && file_get_contents($configPath)===$savedBytes, 'rerun preserves configured nodes and skips discovery');
    $lock=fopen(dirname($configPath).'/accounts.lock','c');flock($lock,LOCK_EX);
    refuses(fn() => NmBootstrapNode::configure($installer,$configPath,$probe,fn($p) => 'y'), 'concurrent account change blocks setup');
    flock($lock,LOCK_UN);fclose($lock);
    echo $count, " node-setup checks passed. No live ASL3 or service commands were run.\n";
} finally {
    // Delete only the exact, newly-created temporary fixture, without following links.
    $resolved=realpath($root);$parent=realpath(sys_get_temp_dir());
    if ($resolved!==false && dirname($resolved)===$parent && str_starts_with(basename($resolved),'nodemin-node-check-')) {
        $items=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($resolved,FilesystemIterator::SKIP_DOTS),RecursiveIteratorIterator::CHILD_FIRST);
        foreach($items as$item){if($item->isDir()&&!$item->isLink())rmdir($item->getPathname());else{if(PHP_OS_FAMILY==='Windows')chmod($item->getPathname(),0600);unlink($item->getPathname());}}
        rmdir($resolved);
    }
}
