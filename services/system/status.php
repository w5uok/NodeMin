<?php
// W5UOK edit 2026-12-29: native NodeMin system backend; no external dashboard dependency.
declare(strict_types=1);
namespace NodeMin\System;
// W5UOk edit 2026-12-28: bounded CPU, memory, process and network sampling in PHP.
class Status {
    public function __construct(public Runner $runner){}
    public function command(string $name,array $args): array {
        try{return ['ok'=>true,...$this->runner->run([$name,...$args],'',3,1048576)];}
        catch(\Throwable $e){return ['ok'=>false,'text'=>'','message'=>$e->getMessage(),'truncated'=>false];}
    }
    public static function cpus(string $text): array {$out=[];foreach(preg_split('/\r?\n/',$text)as$line){$parts=preg_split('/\s+/',trim($line));if(preg_match('/^cpu\d*$/D',$parts[0]??''))$out[$parts[0]]=array_map('intval',array_slice($parts,1,8));}return $out;}
    public static function cpuPercent(array $before,array $after): array {$total=array_sum($after)-array_sum($before);if($total<=0)return ['busy'=>null,'iowait'=>null];$idle=($after[3]??0)-($before[3]??0);$wait=($after[4]??0)-($before[4]??0);return ['busy'=>round(max(0,min(100,100*($total-$idle-$wait)/$total)),1),'iowait'=>round(max(0,min(100,100*$wait/$total)),1)];}
    public static function network(string $text): array {$out=[];foreach(preg_split('/\r?\n/',$text)as$line){if(!str_contains($line,':'))continue;[$name,$values]=explode(':',$line,2);$v=preg_split('/\s+/',trim($values));if(count($v)>=16)$out[trim($name)]=['rx'=>(int)$v[0],'tx'=>(int)$v[8],'rx_errors'=>(int)$v[2],'tx_errors'=>(int)$v[10]];}return $out;}
    public static function processStat(string $text,int $pageSize): ?array {
        $left=strpos($text,'(');$right=strrpos($text,')');if($left===false||$right===false)return null;$f=preg_split('/\s+/',trim(substr($text,$right+2)));if(count($f)<22)return null;
        return ['pid'=>(int)substr($text,0,$left),'name'=>substr($text,$left+1,$right-$left-1),'state'=>$f[0],'ticks'=>(int)$f[11]+(int)$f[12],'start'=>(int)$f[19],'rss'=>max(0,(int)$f[21])*$pageSize];
    }
    public function processes(int $pageSize): array {$rows=[];foreach(array_slice(glob('/proc/[0-9]*')?:[],0,4096)as$dir){$v=self::processStat(readText($dir.'/stat',8192),$pageSize);if(!$v)continue;$uid=@fileowner($dir);$user=$uid!==false&&function_exists('posix_getpwuid')?posix_getpwuid($uid):false;$v['user']=$user['name']??(string)$uid;$rows[$v['pid']]=$v;}return $rows;}
    public static function canon(string $host): string {$host=trim(explode('%',$host,2)[0],'[]');$packed=@inet_pton($host);if($packed===false)return $host;if(strlen($packed)===16&&substr($packed,0,12)===str_repeat("\0",10)."\xff\xff")return inet_ntop(substr($packed,12));return inet_ntop($packed);}
    public static function endpoint(string $text): array {$p=strrpos($text,':');return $p===false?[$text,'']:[self::canon(substr($text,0,$p)),substr($text,$p+1)];}
    public static function sockets(string $text): array {
        $rows=[];$listeners=[];
        foreach(preg_split('/\r?\n/',$text)as$line){$f=preg_split('/\s+/',trim($line),7);if(count($f)<6||!in_array($f[0],['tcp','udp'],true))continue;[$local,$lp]=self::endpoint($f[4]);[$peer,$pp]=self::endpoint($f[5]);preg_match('/users:\(\("([^"]+)"/',$f[6]??'',$name);preg_match('/pid=(\d+)/',$f[6]??'',$pid);
            $rows[]=['protocol'=>$f[0],'state'=>$f[1],'local'=>$local,'local_port'=>$lp,'peer'=>$peer,'peer_port'=>$pp,'process'=>$name[1]??'','pid'=>$pid[1]??''];if($f[1]==='LISTEN')$listeners[$f[0].'/'.$lp]=true;
        }
        foreach($rows as&$row){$row['direction']=$row['state']==='LISTEN'||in_array($row['peer_port'],['0','*',''],true)?'Listening / unconnected':($row['protocol']==='tcp'?(isset($listeners['tcp/'.$row['local_port']])?'Likely inbound':'Likely outbound'):'Unknown UDP direction');$row['basis']='Socket/listener inference; not a recorded original flow direction';}unset($row);return $rows;
    }
    public static function flows(string $text,array $locals): array {
        $rows=[];foreach(preg_split('/\r?\n/',$text)as$line){if(!preg_match('/(?:^|\s)(tcp|udp|icmpv6|icmp)\s/',$line,$proto))continue;preg_match_all('/\b(src|dst|sport|dport)=([^\s]+)/',$line,$pairs,PREG_SET_ORDER);$original=[];$reply=[];$second=false;
            foreach($pairs as[$unused,$key,$value]){if($key==='src'&&isset($original['src']))$second=true;if($second)$reply[$key]=$value;else$original[$key]=$value;}
            if(!isset($original['src'],$original['dst']))continue;$src=self::canon($original['src']);$dst=self::canon($original['dst']);$a=in_array($src,$locals,true);$b=in_array($dst,$locals,true);$direction=$a&&$b?'Local / loopback':($a?'Outbound':($b?'Inbound':'Forwarded / non-local'));
            preg_match('/\b(ESTABLISHED|SYN_SENT|SYN_RECV|FIN_WAIT|TIME_WAIT|CLOSE_WAIT|LAST_ACK|CLOSE|UNREPLIED)\b/',$line,$state);
            $rows[]=['protocol'=>$proto[1],'direction'=>$direction,'state'=>$state[1]??'Tracked','source'=>$src,'source_port'=>$original['sport']??'','destination'=>$dst,'destination_port'=>$original['dport']??'','reply_source'=>self::canon($reply['src']??''),'reply_source_port'=>$reply['sport']??'','basis'=>'Kernel conntrack original tuple compared with local addresses'];
        }return $rows;
    }
    public function snapshot(): array {
        $page=$this->command('getconf',['PAGESIZE']);$clock=$this->command('getconf',['CLK_TCK']);need($page['ok']&&$clock['ok']&&(int)$page['text']>0&&(int)$clock['text']>0,'Cannot determine kernel page size / clock ticks.');$page=(int)$page['text'];$hz=(int)$clock['text'];
        $first=self::cpus(readText('/proc/stat'));$net1=self::network(readText('/proc/net/dev'));$procs1=$this->processes($page);$start=hrtime(true);usleep(600000);
        $second=self::cpus(readText('/proc/stat'));$net2=self::network(readText('/proc/net/dev'));$procs2=$this->processes($page);$interval=max(.01,(hrtime(true)-$start)/1e9);need(isset($second['cpu']),'Linux CPU report unavailable.');
        $mem=[];preg_match_all('/^([A-Za-z_()]+):\s*(\d+)/m',readText('/proc/meminfo'),$matches,PREG_SET_ORDER);foreach($matches as$m)$mem[$m[1]]=(int)$m[2]*1024;$total=$mem['MemTotal']??0;$available=$mem['MemAvailable']??$mem['MemFree']??0;
        $processes=[];foreach($procs2 as$pid=>$row){$old=$procs1[$pid]??null;$row['cpu']=$old&&$old['start']===$row['start']?round(max(0,($row['ticks']-$old['ticks'])/$hz/$interval*100),1):null;$row['memory_percent']=$total?round($row['rss']/$total*100,2):null;$processes[]=$row;}usort($processes,fn($a,$b)=>[$b['cpu']??0,$b['rss']]<=>[$a['cpu']??0,$a['rss']]);
        $ip=$this->command('ip',['-json','address','show']);$locals=['127.0.0.1','::1'];$interfaces=[];
        if($ip['ok']){try{foreach(json($ip['text'])as$i){$name=$i['ifname']??'';$addresses=array_values(array_filter(array_column($i['addr_info']??[],'local'),'is_string'));foreach($addresses as$a)$locals[]=self::canon($a);$net=$net2[$name]??[];$prior=$net1[$name]??[];
            $interfaces[]=['name'=>$name,'state'=>$i['operstate']??'','addresses'=>$addresses,'rx_bytes'=>$net['rx']??0,'tx_bytes'=>$net['tx']??0,'rx_per_second'=>max(0,($net['rx']??0)-($prior['rx']??$net['rx']??0))/$interval,'tx_per_second'=>max(0,($net['tx']??0)-($prior['tx']??$net['tx']??0))/$interval,'rx_errors'=>$net['rx_errors']??0,'tx_errors'=>$net['tx_errors']??0];}}catch(\Throwable){}}
        $ss=$this->command('ss',['-H','-t','-u','-n','-a','-p']);$sockets=$ss['ok']?self::sockets($ss['text']):[];$flows=[];$notes=[];$truncated=$ss['truncated'];$source='Unavailable';if(!$ss['ok'])$notes[]=$ss['message'];
        if($this->runner->find('conntrack')){foreach(['ipv4','ipv6']as$family){$r=$this->command('conntrack',['-L','-f',$family,'-o','extended']);if($r['ok']){$flows=[...$flows,...self::flows($r['text'],$locals)];$source='Kernel conntrack';}else$notes[]=$r['message'];$truncated=$truncated||$r['truncated'];}}
        else{$raw=readText('/proc/net/nf_conntrack',1048576);if($raw!==''){$flows=self::flows($raw,$locals);$source='/proc/net/nf_conntrack';$truncated=$truncated||strlen($raw)>=1048576;}else$notes[]='Kernel flow directions unavailable. Install optional conntrack tooling to improve classification. TCP directions are inferred; UDP socket direction is unknown.';}
        if(!$interfaces){foreach($flows as&$flow)$flow['direction']='Unknown (local address report unavailable)';unset($flow);$notes[]='Local addresses unavailable.';}
        $disks=[];$devices=[];foreach(['/','/boot','/boot/firmware','/var']as$mount){$stat=@stat($mount);if(!$stat||isset($devices[$stat['dev']]))continue;$devices[$stat['dev']]=true;$size=@disk_total_space($mount);$free=@disk_free_space($mount);if($size!==false&&$free!==false)$disks[]=['mount'=>$mount,'total'=>$size,'used'=>$size-$free,'free'=>$free];}
        $temps=[];foreach(array_slice(glob('/sys/class/thermal/thermal_zone*')?:[],0,12)as$zone){$temp=trim(readText($zone.'/temp',128));if(is_numeric($temp))$temps[]=['name'=>trim(readText($zone.'/type',128))?:basename($zone),'celsius'=>(float)$temp/1000];}
        $cpu=[];foreach($second as$name=>$v)if(isset($first[$name]))$cpu[$name]=self::cpuPercent($first[$name],$v);$counts=[];foreach($flows as$f)$counts[$f['direction']]=($counts[$f['direction']]??0)+1;
        return ['schema'=>1,'sampled_utc'=>gmdate('c'),'hostname'=>gethostname(),'kernel'=>php_uname('r'),'cpu_count'=>max(1,count($cpu)-1),'sample_seconds'=>round($interval,2),'cpu'=>$cpu,'memory'=>['total'=>$total,'available'=>$available,'used'=>max(0,$total-$available),'swap_total'=>$mem['SwapTotal']??0,'swap_used'=>max(0,($mem['SwapTotal']??0)-($mem['SwapFree']??0))],'uptime_seconds'=>(float)readText('/proc/uptime',128),'load'=>sys_getloadavg()?:[],'interfaces'=>$interfaces,'disks'=>$disks,'temperatures'=>$temps,'processes'=>array_slice($processes,0,40),'process_count'=>count($procs2),'sockets'=>array_slice($sockets,0,400),'socket_count'=>count($sockets),'flows'=>array_slice($flows,0,400),'flow_count'=>count($flows),'flow_counts'=>$counts,'flow_source'=>$source,'truncated'=>$truncated||count($flows)>400||count($sockets)>400,'notes'=>$notes];
    }
}
