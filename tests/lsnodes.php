<?php
// W5UOK edit 2026-12-29: local report fixtures only; no Asterisk, CGI or network access.
declare(strict_types=1);define('NODEMIN',true);require dirname(__DIR__).'/web/app/core.php';require dirname(__DIR__).'/web/app/LsNodes.php';require dirname(__DIR__).'/web/app/NodeControlService.php';
$count=0;function lcheck(bool $v):void{if(!$v)throw new RuntimeException('LsNodes assertion failed.');}function ltest(string $n,callable $f):void{global$count;$f();$count++;echo "PASS $n\n";}
$config=['nodes'=>[['number'=>'1999','name'=>'Fixture local']],'station'=>['callsign'=>'N0CALL']];
$source=['node'=>'1999','sampled_utc'=>'2026-12-29T23:30:00Z','reports'=>[
 'nodes'=>['ok'=>true,'output'=>"*** CONNECTED NODES ***\nT2000, R2001, C2002, TN0CALL-P\n"],
 'stats'=>['ok'=>true,'output'=>"*** NODE 1999 STATISTICS ***\nSystem.............: ENABLED\nTX time today......: 00:01:08:428\n"],
 'links'=>['ok'=>true,'output'=>"NODE PEER RECONNECTS DIRECTION CONNECT TIME CONNECT STATE\n2000 192.0.2.2 0 IN 01:52:35:224 ESTABLISHED\n2002 (none) 1 OUT 00:01:25:160 CONNECTING\nN0CALL-P 127.0.0.1 0 IN 00:00:12 ESTABLISHED\n"],
 'registrations'=>['ok'=>true,'output'=>"Host Username Perceived Refresh State\n192.0.2.1:443 1999 192.0.2.2:4569 179 Registered\n1 HTTP registration."],
 'iax_registry'=>['ok'=>true,'output'=>'0 IAX2 registrations.']]];
$directory=__DIR__.'/lsnodes-fixture-'.bin2hex(random_bytes(6)).'.txt';file_put_contents($directory,"1999|N0CALL|146.520|Fixture town\n2000|N0HUB|Hub|Fixture region\n2001|N0IND|<script>example</script>|Remote town\n");
try{
 ltest('direct and indirect membership uses exact node identifiers',function()use($source,$config,$directory){$d=NmLsNodes::normalize($source,$config,$directory);if(count($d['network'])!==4)throw new RuntimeException(json_encode($d['network']));lcheck($d['network'][0]['direct']===true&&$d['network'][1]['direct']===false&&$d['network'][2]['mode']==='Connecting');lcheck($d['direct_links'][0]['elapsed']==='01:52:35:224');});
 ltest('directory values and a local row preserve original frequency and location fields',function()use($source,$config,$directory){$d=NmLsNodes::normalize($source,$config,$directory);lcheck($d['local']['description']==='146.520'&&$d['local']['location']==='Fixture town');lcheck($d['network'][1]['description']==='<script>example</script>');});
 ltest('missing directory entries and phone clients are explicit',function()use($source,$config,$directory){$d=NmLsNodes::normalize($source,$config,$directory);lcheck($d['network'][2]['callsign']==='Unknown'&&$d['network'][3]['description']==='User / phone client');});
 ltest('statistics retain colon-delimited durations and strip dotted label padding',function()use($source,$config,$directory){$d=NmLsNodes::normalize($source,$config,$directory);lcheck($d['statistics']===[['name'=>'System','value'=>'ENABLED'],['name'=>'TX time today','value'=>'00:01:08:428']]);});
 ltest('HTTP and IAX registration reports remain separate',function()use($source,$config,$directory){$d=NmLsNodes::normalize($source,$config,$directory);lcheck(str_contains($d['reports']['registrations']['output'],'1 HTTP registration.')&&$d['reports']['iax_registry']['output']==='0 IAX2 registrations.');});
 ltest('failed direct reports do not invent indirect classifications',function()use($source,$config,$directory){$s=$source;$s['reports']['links']=['ok'=>false,'error'=>'Unavailable'];$d=NmLsNodes::normalize($s,$config,$directory);lcheck($d['network'][0]['direct']===null&&!$d['reports']['links']['ok']);});
 ltest('network and statistics outputs are bounded',function()use($source,$config,$directory){$s=$source;$s['reports']['nodes']['output']=implode(',',array_map(fn($n)=>'T'.$n,range(3000,3300)));$s['reports']['links']['output']='';$d=NmLsNodes::normalize($s,$config,$directory);lcheck(count($d['network'])===200&&$d['capped']);});
 ltest('read-only report catalog accepts configured nodes only',function()use($config){$c=NmNodeControlService::lsnodesCommands('1999',$config);lcheck(array_values($c)===['rpt nodes 1999','rpt stats 1999','rpt lstats 1999','rpt show registrations','iax2 show registry']);foreach(['2000',"1999\ncore stop now"]as$n){$rejected=false;try{NmNodeControlService::lsnodesCommands($n,$config);}catch(RuntimeException){$rejected=true;}lcheck($rejected);}});
 echo "$count LsNodes parser and command checks passed.\n";
}finally{unlink($directory);}
