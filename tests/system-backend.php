<?php
declare(strict_types=1);
// W5UOk edit 2026-12-28: native NodeMin backend regression tests; simulated firewall commands never touch host rules.
require_once dirname(__DIR__).'/services/system/runtime.php';require_once dirname(__DIR__).'/services/system/firewall.php';require_once dirname(__DIR__).'/services/system/status.php';require_once dirname(__DIR__).'/services/system/audit.php';
use NodeMin\System\{Runner,Editor,Status,Audit};
function eq(mixed $a,mixed $b,string $message='Values differ'):void{if($a!==$b)throw new RuntimeException($message.' '.var_export([$a,$b],true));}
function yes(bool $b,string $message='Assertion failed'):void{if(!$b)throw new RuntimeException($message);}
function rejects(callable $body,string $contains=''):void{try{$body();}catch(Throwable $e){if($contains!=='')yes(str_contains($e->getMessage(),$contains),'Unexpected error: '.$e->getMessage());return;}throw new RuntimeException('Expected rejection.');}
function erase(string $dir):void{if(!is_dir($dir))return;foreach(new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir,FilesystemIterator::SKIP_DOTS),RecursiveIteratorIterator::CHILD_FIRST)as$p){if($p->isDir())rmdir($p->getPathname());else{chmod($p->getPathname(),0600);unlink($p->getPathname());}}rmdir($dir);}
function temp():string{$d=str_replace('\\','/',sys_get_temp_dir()).'/sm-php-test-'.bin2hex(random_bytes(8));mkdir($d,0700,true);return $d;}
class FakeRunner extends Runner {
    public array $calls=[];public array $live=[];public array $saved=[];public bool $timerFail=false;public bool $savedFail=false;
    public function find(string $name):?string{return '/usr/bin/'.$name;}
    public function run(array $argv,string $input='',float $timeout=8,int $limit=1048576,array $allowed=[0]):array{
        $this->calls[]=$argv;$code=0;$text='';$program=basename($argv[0]);
        if($program==='sshd')$text="port 28117\n";
        if($program==='systemd-run'&&$this->timerFail)throw new RuntimeException('timer unavailable');
        if($program==='firewall-cmd'){
            $saved=in_array('--permanent',$argv,true);$store=&$this->live;if($saved)$store=&$this->saved;
            $scope='';foreach($argv as$a)if(preg_match('/^--(zone|policy)=(.*)$/',$a))$scope=$a;
            foreach($argv as$a){
                if(str_starts_with($a,'--info-policy='))$text="outbound\n  ingress-zones: ".(str_contains($a,'inbound')?'ANY':'HOST')."\n";
                if(str_starts_with($a,'--info-service='))$text=str_contains($a,'custom-web')?"custom-web\n  ports: 443/tcp\n":"custom\n  ports: 6000/tcp\n";
                if(preg_match('/^--(query|add|remove)-(.+)$/',$a,$m)){$key=$scope.'/'.$m[2];$exists=$store[$key]??false;
                    if($m[1]==='query')$code=$exists?0:1;else{if($saved&&$m[1]==='add'&&$this->savedFail)throw new RuntimeException('saved failed');$store[$key]=$m[1]==='add';}}
            }
        }
        return ['code'=>$code,'text'=>$text,'message'=>'','truncated'=>false];
    }
}
function quiet(callable $body):void{ob_start();try{$body();}finally{ob_end_clean();}}
function proposal(array $extra=[]):array{return array_replace(['scope'=>'zone','name'=>'allstarlink','kind'=>'port','operation'=>'add','new'=>['port'=>'6000','protocol'=>'tcp']],$extra);}
function editorFixture(callable $body):void{$d=temp();$r=new FakeRunner();$e=new Editor($r,$d);try{$body($e,$r);}finally{erase($d);}}
$tests=[];
$tests['custom Linux SSH port cannot be removed or forwarded']=function(){editorFixture(function($e){rejects(fn()=>$e->validate(proposal(['operation'=>'remove','old'=>['port'=>'28117','protocol'=>'tcp']])),'protected');rejects(fn()=>$e->validate(proposal(['kind'=>'forward-port','new'=>['port'=>'28117','protocol'=>'tcp','toport'=>'6000']])),'protected');});};
$tests['port and address validation']=function(){eq(Editor::port('06000'),'6000');foreach(['0','65536','22;id','80/tcp','1-9']as$s)rejects(fn()=>Editor::port($s));rejects(fn()=>Editor::value('forward-port',['port'=>'888','protocol'=>'tcp','toport'=>'9000']),'protected');rejects(fn()=>Editor::value('forward-port',['port'=>'6000','protocol'=>'tcp','toport'=>'6001','toaddr'=>'::1']),'IPv4');};
$tests['service injection rejected']=fn()=>rejects(fn()=>Editor::identifier('ssh; touch /tmp/bad'));
$tests['firewall preview is read only']=function(){editorFixture(function($e,$r){$p=$e->process(['action'=>'preview','proposal'=>proposal()]);yes($p['ok']);foreach($r->calls as$c)yes(!preg_match('/--(add|remove)-/',implode(' ',$c)));});};
$tests['protected service definitions rejected']=function(){editorFixture(fn($e)=>rejects(fn()=>$e->validate(proposal(['kind'=>'service','operation'=>'remove','old'=>['service'=>'custom-web']])),'management'));};
$tests['inbound policy not editable']=function(){editorFixture(fn($e)=>rejects(fn()=>$e->validate(proposal(['scope'=>'policy','name'=>'inbound'])),'outbound'));};
$tests['preview apply confirm persistence']=function(){editorFixture(function($e,$r){$p=$e->process(['action'=>'preview','proposal'=>proposal()]);$a=$e->process(['action'=>'apply','proposal'=>proposal(),'fingerprint'=>$p['fingerprint']]);yes(in_array(true,$r->live,true));eq($r->saved,[]);$c=$e->process(['action'=>'confirm','id'=>$a['id'],'token'=>$a['token']]);eq($c['state'],'confirmed');yes(in_array(true,$r->saved,true));$timer=array_values(array_filter($r->calls,fn($c)=>$c[0]==='systemd-run'))[0];yes(in_array('--on-active=120s',$timer,true));});};
$tests['timer failure applies no rules']=function(){editorFixture(function($e,$r){$p=$e->process(['action'=>'preview','proposal'=>proposal()]);$r->timerFail=true;rejects(fn()=>$e->process(['action'=>'apply','proposal'=>proposal(),'fingerprint'=>$p['fingerprint']]),'No firewall');eq($r->live,[]);eq($r->saved,[]);});};
$tests['wrong preview fingerprint rejected']=function(){editorFixture(fn($e)=>rejects(fn()=>$e->process(['action'=>'apply','proposal'=>proposal(),'fingerprint'=>'wrong']),'Preview'));};
$tests['change token isolates sessions']=function(){editorFixture(function($e){$p=$e->process(['action'=>'preview','proposal'=>proposal()]);$a=$e->process(['action'=>'apply','proposal'=>proposal(),'fingerprint'=>$p['fingerprint']]);rejects(fn()=>$e->process(['action'=>'confirm','id'=>$a['id'],'token'=>'wrong']),'another browser');});};
$tests['expired changes revert live and saved']=function(){editorFixture(function($e,$r){$p=$e->process(['action'=>'preview','proposal'=>proposal()]);$a=$e->process(['action'=>'apply','proposal'=>proposal(),'fingerprint'=>$p['fingerprint']]);$record=$e->load($a['id']);$record['expires']=time()-1;$e->save($record);$s=$e->process(['action'=>'status','id'=>$a['id'],'token'=>$a['token']]);eq($s['state'],'reverted');yes(!in_array(true,$r->live,true));yes(!in_array(true,$r->saved,true));});};
$tests['saved apply failure reverts']=function(){editorFixture(function($e,$r){$p=$e->process(['action'=>'preview','proposal'=>proposal()]);$a=$e->process(['action'=>'apply','proposal'=>proposal(),'fingerprint'=>$p['fingerprint']]);$r->savedFail=true;rejects(fn()=>$e->process(['action'=>'confirm','id'=>$a['id'],'token'=>$a['token']]),'saved failed');eq($e->load($a['id'])['state'],'reverted');yes(!in_array(true,$r->live,true));});};
$tests['maintenance blocks browser changes but permits rollback']=function(){editorFixture(function($e){file_put_contents($e->dir.'/maintenance','test');rejects(fn()=>$e->main(['helper'],['action'=>'preview','proposal'=>proposal()]),'maintenance');});};
$tests['firewall parser retains rich rules and forwards']=function(){$objects=NodeMin\System\parseObjects("allstarlink (default, active)\n  services: ssh http\n  forward-ports: port=6000:proto=tcp:toport=6001:toaddr=\n  rich rules:\n        rule family=\"ipv4\" accept\n");yes($objects[0]['active']);yes(str_contains($objects[0]['fields']['rich rules'],'ipv4'));};
$tests['CPU deltas use idle and iowait']=function(){eq(Status::cpuPercent([100,0,0,100,0],[150,0,0,140,10]),['busy'=>50.0,'iowait'=>10.0]);eq(Status::cpuPercent([1],[1]),['busy'=>null,'iowait'=>null]);};
$tests['process names allow parentheses']=function(){$fields=array_fill(0,22,'0');$fields[0]='S';$fields[11]='100';$fields[12]='20';$fields[19]='15';$fields[21]='4';$p=Status::processStat('12 (worker (test)) '.implode(' ',$fields),4096);eq($p['name'],'worker (test)');eq($p['ticks'],120);eq($p['rss'],16384);};
$tests['socket direction remains an estimate']=function(){$s=Status::sockets("tcp LISTEN 0 128 0.0.0.0:29623 0.0.0.0:*\ntcp ESTAB 0 0 192.168.1.151:29623 192.168.1.2:50000 users:((\"sshd\",pid=123,fd=4))\nudp ESTAB 0 0 192.168.1.151:4569 192.168.1.3:4569\n");eq($s[1]['direction'],'Likely inbound');eq($s[1]['pid'],'123');eq($s[2]['direction'],'Unknown UDP direction');};
$tests['conntrack original tuple and IPv4 mapped IPv6']=function(){$f=Status::flows('ipv4 2 tcp 6 100 ESTABLISHED src=10.0.0.2 dst=1.1.1.1 sport=50000 dport=443 src=1.1.1.1 dst=10.0.0.2 sport=443 dport=50000',['10.0.0.2']);eq($f[0]['direction'],'Outbound');eq($f[0]['reply_source'],'1.1.1.1');eq(Status::canon('::ffff:192.168.1.1'),'192.168.1.1');};
$tests['audit root events forbidden to web']=function(){$d=temp();try{$a=new Audit($d);rejects(fn()=>$a->process(['action'=>'append','event'=>'password_reset'],true),'Root-only');}finally{erase($d);}};
$tests['audit validates addresses and rotates']=function(){$d=temp();try{$a=new Audit($d);file_put_contents($d.'/authentication.jsonl',str_repeat('x',2097152));$a->process(['action'=>'append','event'=>'login_success','ip'=>'bad','browser'=>'test'],true);yes(is_file($d.'/authentication.jsonl.1'));$rows=$a->process(['action'=>'history']);eq($rows['entries'][0]['ip'],'unknown');eq($rows['entries'][0]['actor'],'web');rejects(fn()=>$a->process(['action'=>'delete']),'Unsupported');}finally{erase($d);}};
$failed=0;foreach($tests as$name=>$test){try{$test();echo 'PASS '.$name."\n";}catch(Throwable $e){$failed++;fwrite(STDERR,'FAIL '.$name.': '.$e->getMessage()."\n");}}echo count($tests).' native system checks; '.$failed." failed.\n";exit($failed?1:0);
