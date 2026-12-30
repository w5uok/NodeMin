<?php
// W5UOK edit 2026-12-30: parser and disabled-state tests; no system commands or radio calls.
declare(strict_types=1);if(PHP_SAPI!=='cli')exit(1);define('NODEMIN',true);
require dirname(__DIR__).'/web/digital-voice/Status.php';require dirname(__DIR__,3).'/web/app/core.php';require dirname(__DIR__).'/web/digital-voice/View.php';
$count=0;function check(bool $ok,string $name):void{global $count;if(!$ok)throw new RuntimeException($name);$count++;echo 'PASS '.$name."\n";}
$f=__DIR__.'/fixture-'.bin2hex(random_bytes(8));if(file_put_contents($f,'')===false)throw new RuntimeException('Cannot create isolated test fixture.');
try{
    check(!NmDigitalVoiceStatus::enabled($f),'empty activation fails closed');
    foreach(['{"schema":1,"enabled":"true"}','{"schema":2,"enabled":true}','broken','{"schema":1,"enabled":false}'] as $s){file_put_contents($f,$s);check(!NmDigitalVoiceStatus::enabled($f),'invalid or disabled state never enables');}
    file_put_contents($f,'{"schema":1,"enabled":true}');check(NmDigitalVoiceStatus::enabled($f),'explicit schema and boolean required');
    $parsed=NmDigitalVoiceStatus::parseServices("Id=analog_bridge.service\nLoadState=loaded\nActiveState=inactive\nUnitFileState=enabled\n\nId=mmdvm_bridge.service\nLoadState=not-found\nActiveState=inactive\n\nId=untrusted.service\nActiveState=active");
    check(count($parsed)===8,'only eight fixed units returned');check($parsed[0]['state']==='Stopped'&&$parsed[0]['boot']==='Enabled','stopped and boot-enabled reported separately');check($parsed[1]['state']==='Not installed','missing unit detected');check($parsed[2]['state']==='Unavailable','missing output is unknown, not stopped');
    $c=NmDigitalVoiceStatus::configuration("[General]\nCallsign=N0CALL\nId=1234567\nPassword=SECRET_CANARY\n[DMR]\nEnable=0\n[System Fusion]\nEnable=1\n[DMR Network]\nPassword=SECRET_CANARY\nAddress=PRIVATE_CANARY\n", ";rxchannel=usrp/localhost:1\n#include other.conf\n");
    check($c['identity']==='Station identity needs setup','placeholder identity detected');check($c['modes'][0]['state']==='Configured off'&&$c['modes'][1]['state']==='Configured on','mode flags whitelist');check(!str_contains(json_encode($c),'CANARY'),'credentials and raw addresses absent');check(str_contains($c['route'],'includes not inspected'),'no false route inference');
    check(str_starts_with(NmDigitalVoiceStatus::configuration(null,"rxchannel=usrp/127.0.0.1:1234\n")['route'],'USRP reference'),'USRP reference is not a verified route');
    check(NmDigitalVoiceStatus::configuration(null,null)['identity']==='Configuration not readable','unreadable config explicit');
    $s=NmDigitalVoiceStatus::blank();$s['identity']='<img src=x onerror=alert(1)>';ob_start();nm_dv_render($s,false,false);$html=ob_get_clean();
    check(str_contains($html,'&lt;img')&&!str_contains($html,'<img src=x'),'status text escaped');check(str_contains($html,'data-enabled="false"'),'disabled layout gate');
    check(!str_contains($html,'<audio')&&!str_contains($html,'<iframe'),'no embedded audio or external client');
    $js=file_get_contents(dirname(__DIR__).'/web/digital-voice/dashboard.js');check(!preg_match('/getUserMedia|WebSocket|AudioContext|setInterval|setTimeout\(poll|sendBeacon/',$js),'no audio, socket or polling APIs');
    echo "$count checks passed. No status probes or transmissions were run.\n";
}finally{unlink($f);}
