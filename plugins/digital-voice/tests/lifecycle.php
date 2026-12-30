<?php
// W5UOK edit 2026-12-30: isolated root installer fixtures; only /tmp files are changed.
declare(strict_types=1);if(PHP_SAPI!=='cli'||!function_exists('posix_geteuid')||posix_geteuid()!==0)exit("Run fixture tests with sudo.\n");
require dirname(__DIR__).'/lib/Lifecycle.php';
$root='/tmp/nodemin-dv-test-'.bin2hex(random_bytes(8));mkdir($root,0700);$count=0;
function check(bool $ok,string $name):void{global $count;if(!$ok)throw new RuntimeException($name);$count++;echo 'PASS '.$name."\n";}
function refused(callable $f):bool{try{$f();return false;}catch(RuntimeException $e){return true;}}
function removeFixture(string $path):void{if(is_link($path)||is_file($path)){unlink($path);return;}foreach(new FilesystemIterator($path) as $f)removeFixture($f->getPathname());rmdir($path);}
try{
    $web=$root.'/var/www/html/nodemin';foreach(['app','assets'] as $d)mkdir($web.'/'.$d,0755,true);
    foreach(['app/core.php','app/Auth.php','app/settings.php','assets/nodemin.css'] as $f)file_put_contents($web.'/'.$f,'core fixture');
    $third=$root.'/opt/Analog_Bridge';mkdir($third,0755,true);file_put_contents($third.'/Analog_Bridge.ini','existing SECRET_CANARY');$hash=hash_file('sha256',$third.'/Analog_Bridge.ini');
    $life=new NmDvLifecycle(dirname(__DIR__),$root);$life->apply('install');$cfg=$root.'/etc/nodemin/digital-voice.json';
    check(json_decode(file_get_contents($cfg),true)['enabled']===false,'noninteractive installation defaults disabled');check((fileperms($cfg)&0777)===0640&&fileowner($cfg)===0,'activation is root-controlled');
    $life->apply('enable');check(json_decode(file_get_contents($cfg),true)['enabled']===true,'explicit enable affects dashboard config');
    $life->apply('install');check(json_decode(file_get_contents($cfg),true)['enabled']===true,'upgrade preserves explicit UI activation');
    $life->apply('disable');check(json_decode(file_get_contents($cfg),true)['enabled']===false,'disable stops status collection gate');
    $entry=$web.'/digital-voice.php';$original=file_get_contents($entry);file_put_contents($entry,$original."\n// custom\n");check(refused(fn()=>$life->apply('uninstall')),'customized plugin removal refused');file_put_contents($entry,$original);
    $life->apply('uninstall');check(!file_exists($entry)&&!file_exists($cfg),'owned plugin files removed');check(hash_file('sha256',$third.'/Analog_Bridge.ini')===$hash,'existing DVSwitch config preserved');check(file_get_contents($web.'/app/core.php')==='core fixture','core NodeMin files preserved');
    file_put_contents($entry,'unmanaged');check(refused(fn()=>$life->apply('install')),'unmanaged destination refused');unlink($entry);
    symlink($third,$web.'/digital-voice');check(refused(fn()=>$life->apply('install')),'linked destination refused');unlink($web.'/digital-voice');
    check(count(glob($root.'/var/backups/nodemin/digital-voice-*/restore.json'))>=4,'private recovery records created');
    echo "$count lifecycle checks passed. No service or radio commands exist in this fixture.\n";
}finally{removeFixture($root);}
