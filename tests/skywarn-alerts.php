<?php
// W5UOK edit 2026-12-30: isolated weather fixtures, never inject alerts or key a radio.
declare(strict_types=1);require dirname(__DIR__).'/web/app/SkywarnAlerts.php';
$n=0;function okA(bool $v,string $m):void{global$n;if(!$v)throw new RuntimeException($m);$n++;}
$now=1800000000;$base=['running'=>true,'initialized'=>true,'nws_connected'=>true,'last_poll'=>gmdate('c',$now),'has_alerts'=>false,'alerts'=>[]];
okA(NmSkywarnAlerts::normalize($base,$now)['state']==='clear','healthy clear');
$active=$base;$active['alerts']=[['event'=>'Sample warning — Test County','severity'=>'Severe','headline'=>'Sample only <not markup>']];$active['has_alerts']=true;$active['password']='secret';$r=NmSkywarnAlerts::normalize($active,$now);
okA($r['state']==='active'&&$r['alerts'][0]['event']===$active['alerts'][0]['event'],'alert name preserved');okA(!str_contains(json_encode($r),'secret'),'whitelist excludes secrets');
foreach(['running','initialized','nws_connected']as$k){$d=$base;$d[$k]=false;okA(NmSkywarnAlerts::normalize($d,$now)['state']==='unavailable','unhealthy is not clear');}
$d=$base;$d['last_poll']=gmdate('c',$now-601);okA(NmSkywarnAlerts::normalize($d,$now)['state']==='unavailable','stale is not clear');$d=$base;$d['has_alerts']=true;okA(NmSkywarnAlerts::normalize($d,$now)['state']==='active','missing details still active');
$dir=sys_get_temp_dir().'/nm-alerts-'.bin2hex(random_bytes(8));mkdir($dir,0700);$calls=0;$fetch=function()use(&$calls,$active){$calls++;return json_encode($active);};
try{okA(NmSkywarnAlerts::report($dir,$fetch,false,$now)['state']==='not-installed'&&$calls===0,'absent does not fetch');$r=NmSkywarnAlerts::report($dir,$fetch,true,$now);$r2=NmSkywarnAlerts::report($dir,$fetch,true,$now+29);okA($calls===1&&$r2['state']==='active','30 second cache');$r=NmSkywarnAlerts::report($dir,fn()=>throw new RuntimeException('down'),true,$now+31);okA($r['state']==='unavailable'&&count($r['alerts'])===1,'outage retains last reported details');}finally{foreach(glob($dir.'/*')as$f)unlink($f);rmdir($dir);}echo "$n Skywarn alert projection and cache checks passed.\n";
