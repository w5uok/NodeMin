<?php
// W5UOK edit 2026-12-30: fake firewalld only; no host firewall commands or rules are changed.
declare(strict_types=1);require dirname(__DIR__).'/services/system/runtime.php';require dirname(__DIR__).'/services/system/firewall.php';
use NodeMin\System\{Runner,FirewallReport};
class ReportRunner extends Runner {
 public array $calls=[];public bool $bus=true;public string $port='9001';
 public function find(string $name):?string{return in_array($name,['firewall-cmd','busctl'],true)?'/usr/bin/'.$name:null;}
 public function run(array $argv,string $input='',float $timeout=8,int $limit=1048576,array $allowed=[0]):array{
  $this->calls[]=$argv;$text='';if($argv[0]==='busctl'){
   if(!$this->bus)throw new RuntimeException('Older busctl');$method=$argv[7];$name=$argv[9]??'';
   if($method==='getServiceByName')$text=json_encode(['type'=>'o','data'=>['/org/fedoraproject/FirewallD1/config/service/'.($name==='parent'?1:2)]]);
   else{$saved=$method==='getSettings2';if($saved)$name=str_ends_with($argv[5],'/1')?'parent':'child';$fields=['ports'=>['type'=>'a(ss)','data'=>[[$saved?'9000':$this->port,'tcp']]],'protocols'=>['type'=>'as','data'=>['igmp']]];if($name==='parent')$fields['includes']=['type'=>'as','data'=>['child']];$text=json_encode(['type'=>'a{sv}','data'=>[$fields]]);}
  }else{foreach($argv as$a){if($a==='--state')$text='running';elseif($a==='--get-default-zone')$text='allstarlink';elseif($a==='--get-active-zones')$text="allstarlink\n  interfaces: eth0\n";elseif($a==='--list-all-zones')$text="allstarlink (active)\n  services: parent\n  interfaces: eth0\n";elseif(str_starts_with($a,'--info-service='))$text=substr($a,15)."\n  ports: 9999/tcp\n";}}
  return ['text'=>$text,'code'=>0,'message'=>'','truncated'=>false];
 }
}
function reportYes(bool $v,string $m):void{if(!$v)throw new RuntimeException($m);echo "PASS $m\n";}
$runner=new ReportRunner();$r=(new FirewallReport($runner))->build();reportYes($r['definitions']['live']['parent']['ports']==='9001/tcp'&&$r['definitions']['saved']['parent']['ports']==='9000/tcp','live and saved settings stay separate');reportYes(isset($r['definitions']['live']['child'])&&$r['definitions']['live']['parent']['includes']==='child','included services are resolved');reportYes($r['definitions']['live']['parent']['protocols']==='igmp','protocol-only allowances are retained');reportYes(count(array_filter($runner->calls,fn($a)=>str_contains(implode(' ',$a),'--info-service=')))===0,'fast path avoids per-service firewall-cmd startup');$runner->port='9100';$r=(new FirewallReport($runner))->build();reportYes($r['definitions']['live']['parent']['ports']==='9100/tcp','new reports re-read current settings without a stale cache');$runner->bus=false;$r=(new FirewallReport($runner))->build();reportYes($r['definitions']['live']['parent']['ports']==='9999/tcp','unsupported D-Bus falls back to the original CLI');reportYes(count(array_filter($runner->calls,fn($a)=>preg_match('/--(?:add|remove|reload|set)-?/',implode(' ',$a))))===0,'report uses read-only queries');
