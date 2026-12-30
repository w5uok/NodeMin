<?php
// W5UOK edit 2026-12-30: isolated voice fixtures; Asterisk is always a fake runner and never contacts a radio.
declare(strict_types=1);require dirname(__DIR__).'/services/AnnouncementService.php';
use NodeMin\Voice\Service;
$root=sys_get_temp_dir().'/nm-native-voice-'.bin2hex(random_bytes(6));$checks=0;
function yes(bool $ok,string $why):void{global $checks;if(!$ok)throw new RuntimeException($why);$checks++;echo 'PASS '.$why."\n";}
function no(callable $f,string $why):void{try{$f();}catch(Throwable){yes(true,$why);return;}throw new RuntimeException('Expected rejection: '.$why);}
foreach(['/etc/nodemin','/var/lib/nodemin/announcements/audio','/mp3']as$p)mkdir($root.$p,0755,true);
$actor=['actor'=>'tester','actor_version'=>'version-one'];$config=['nodes'=>[['number'=>'29326']],'announcement_manager_users'=>['tester']];
file_put_contents($root.'/etc/nodemin/config.json',json_encode($config));file_put_contents($root.'/etc/nodemin/users.json',json_encode(['users'=>['tester'=>['version'=>'version-one']]]));chmod($root.'/etc/nodemin/config.json',0640);chmod($root.'/etc/nodemin/users.json',0640);
$commands=[];$busy=false;$runner=function(array $args)use(&$commands,&$busy):string{$commands[]=$args;return str_contains($args[2],'show variables')?'RPT_RXKEYED='.($busy?'1':'0')."\nRPT_TXKEYED=0\n":'Accepted';};$service=new Service($root,$runner);
$request=fn(array $r)=>$service->handle([...$actor,...$r]);
try{
 no(fn()=>$service->handle(['operation'=>'list','actor'=>'tester','actor_version'=>'wrong']),'changed account version denied');
 no(fn()=>$service->handle(['operation'=>'list','actor'=>'outsider','actor_version'=>'version-one']),'unlisted account denied');
 foreach(['../bad','/etc/passwd',"a\ncmd",'a;touch']as$n)no(fn()=>Service::name($n),'unsafe announcement name rejected');
 $prepared='.nodemin-radio-'.str_repeat('a',64).'.ul';file_put_contents($root.'/mp3/'.$prepared,str_repeat("\xff",800));
 $request(['operation'=>'install','prepared'=>$prepared,'name'=>'Test_one','node'=>'29326','scope'=>'local']);yes(!$commands,'installation never plays audio');
 yes(file_get_contents($root.'/var/lib/nodemin/announcements/audio/Test_one.ul')===str_repeat("\xff",800),'installed UL snapshot is preserved');
 no(fn()=>$request(['operation'=>'install','prepared'=>$prepared,'name'=>'Test_one','node'=>'29326']),'installed source cannot be overwritten');
 no(fn()=>$request(['operation'=>'play','name'=>'Test_one','node'=>'99999']),'unconfigured playback node rejected');
 $request(['operation'=>'play','name'=>'Test_one','node'=>'29326']);yes($commands[0]===['/usr/sbin/asterisk','-rx','rpt localplay 29326 /var/lib/nodemin/announcements/audio/Test_one'],'local playback uses one fixed argv command');
 $request(['operation'=>'play','name'=>'Test_one','node'=>'29326','scope'=>'global']);yes(str_starts_with($commands[1][2],'rpt playback 29326 '),'global playback is explicitly separate');
 foreach(['1;id','$(id)','61','0/0','10-3','*/61']as$v)no(fn()=>Service::fields(['min'=>$v]),'invalid cron field rejected: '.$v);
 yes(Service::due(['min'=>'*/5','hour'=>'12','dom'=>'*','month'=>'*','dow'=>'1-5'],new DateTimeImmutable('2026-12-30 12:15:00')),'weekday step schedule matches');
 yes(!Service::due(['min'=>'*/5','hour'=>'12'],new DateTimeImmutable('2026-12-30 12:16:00')),'off-step minute does not match');
 yes(Service::due(['min'=>'0','hour'=>'9','dow'=>'7'],new DateTimeImmutable('2027-01-03 09:00:00')),'Sunday accepts cron value seven');
 yes(Service::due(['dom'=>'1','dow'=>'3'],new DateTimeImmutable('2026-12-30 12:00:00')),'restricted DOM and DOW follow cron OR semantics');
 yes(Service::due(['month'=>'*/2'],new DateTimeImmutable('2027-01-03'))&&!Service::due(['month'=>'*/2'],new DateTimeImmutable('2027-02-03')),'month steps start at one');
 yes(Service::due(['week'=>'5','dow'=>'3'],new DateTimeImmutable('2026-12-30'))&&!Service::due(['week'=>'5','dow'=>'3'],new DateTimeImmutable('2026-12-23')),'fifth weekday schedule is bounded to its week');
 $request(['operation'=>'save-schedule','file'=>'Test_one','node'=>'29326','scope'=>'local','mode'=>'polite','min'=>'0','hour'=>'12','description'=>'Test schedule']);
 $list=$request(['operation'=>'list']);$id=$list['jobs'][0]['id'];yes(count($list['jobs'])===1&&$list['jobs'][0]['enabled'],'numeric schedule saved and listed');
 no(fn()=>$request(['operation'=>'delete-audio','name'=>'Test_one']),'scheduled audio cannot be deleted');
 $commands=[];$time=new DateTimeImmutable('2026-12-30 12:00:00');$service->tick($time);yes(count($commands)===2&&str_contains($commands[1][2],'localplay'),'due polite schedule checks idle and requests local playback');
 $service->tick($time);yes(count($commands)===2,'same minute cannot play twice');
 $busy=true;$commands=[];$service->tick(new DateTimeImmutable('2026-12-31 12:00:00'));yes(count($commands)===1&&str_contains($commands[0][2],'show variables'),'busy node never receives a playback command');
 $request(['operation'=>'toggle-schedule','id'=>$id]);$commands=[];$service->tick(new DateTimeImmutable('2027-01-01 12:00:00'));yes(!$commands,'paused schedule never keys');
 $request(['operation'=>'delete-schedule','id'=>$id]);$request(['operation'=>'delete-audio','name'=>'Test_one']);yes(!$request(['operation'=>'list'])['files'],'schedule and audio deletion complete');
 echo "$checks native announcement checks passed; no real playback or live state used.\n";
}finally{$it=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root,FilesystemIterator::SKIP_DOTS),RecursiveIteratorIterator::CHILD_FIRST);foreach($it as$f){if($f->isDir()&&!$f->isLink())rmdir($f->getPathname());else unlink($f->getPathname());}rmdir($root);}
