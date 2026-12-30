<?php
// W5UOK edit 2026-12-30: optional navigation reads activation state without changing it.
declare(strict_types=1);if(PHP_SAPI!=='cli')exit(1);define('NODEMIN',true);require dirname(__DIR__).'/web/app/core.php';
$root=__DIR__.'/digital-links-fixture-'.bin2hex(random_bytes(6));mkdir($root,0700);mkdir($root.'/nodemin');mkdir($root.'/private');$count=0;
function dv_link_check(bool $ok,string $name):void{global $count;if(!$ok)throw new RuntimeException($name);echo 'PASS '.$name."\n";$count++;}
try{
    dv_link_check(nm_digital_voice_link($root.'/nodemin',$root.'/private')===null,'optional shortcut absent when plugin is not installed');
    file_put_contents($root.'/nodemin/digital-voice.php','fixture');mkdir($root.'/nodemin/digital-voice');file_put_contents($root.'/nodemin/digital-voice/Status.php','fixture');
    $file=$root.'/private/digital-voice.json';file_put_contents($file,'{"schema":1,"enabled":false}');$before=file_get_contents($file);$link=nm_digital_voice_link($root.'/nodemin',$root.'/private');
    dv_link_check($link['status']==='Disabled'&&$link['available']===true,'disabled plugin stays clickable and labeled');
    dv_link_check($link['url']==='/nodemin/digital-voice.php','shortcut opens the guarded dashboard');
    dv_link_check(file_get_contents($file)===$before,'reading shortcut never changes activation');
    file_put_contents($file,'{"schema":1,"enabled":true}');dv_link_check(nm_digital_voice_link($root.'/nodemin',$root.'/private')['status']==='Read-only','explicit read-only activation labeled');
    file_put_contents($file,'{"schema":1,"enabled":"true"}');dv_link_check(nm_digital_voice_link($root.'/nodemin',$root.'/private')['status']==='Disabled','malformed activation fails closed');
    dv_link_check(count(array_filter(nm_applications($root),fn($a)=>$a['name']==='NodeMin Digital Voice'))===1,'Applications detects the installed optional plugin');
    echo "$count optional navigation checks passed. No services or audio used.\n";
}finally{unlink($root.'/nodemin/digital-voice.php');unlink($root.'/nodemin/digital-voice/Status.php');rmdir($root.'/nodemin/digital-voice');rmdir($root.'/nodemin');unlink($root.'/private/digital-voice.json');rmdir($root.'/private');rmdir($root);}
