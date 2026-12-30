<?php
// W5UOK edit 2026-12-29: native NodeMin system backend; no external dashboard dependency.
declare(strict_types=1);
namespace NodeMin\System;
// W5UOk edit 2026-12-28: PHP firewall reports and journaled, timed changes.
function parseObjects(string $text): array {
    $objects=[];$index=null;$multi=null;
    foreach(preg_split('/\r?\n/',$text)as$line){
        if($line!==''&&!ctype_space($line[0])){
            if(!preg_match('/^([A-Za-z0-9_+.\-]+)(?:\s+\((.*)\))?\s*$/',$line,$m)){$index=null;continue;}
            $objects[]=['name'=>$m[1],'active'=>str_contains($m[2]??'','active'),'fields'=>[]];$index=count($objects)-1;$multi=null;
        }elseif($index!==null){
            if(preg_match('/^  ([a-z][a-z -]*):\s*(.*)$/',$line,$m)){$objects[$index]['fields'][$m[1]]=$m[2];$multi=in_array($m[1],['rich rules','forward-ports'],true)?$m[1]:null;}
            elseif($multi!==null&&trim($line)!=='')$objects[$index]['fields'][$multi]=trim($objects[$index]['fields'][$multi]."\n".trim($line));
        }
    }return $objects;
}
class FirewallReport {
    public function __construct(public Runner $runner){}
    // W5UOK edit 2026-12-30: resolve actual live/saved definitions with the lightweight native D-Bus client.
    public static function serviceFields(string $raw):array {
        $d=json($raw);need(($d['type']??null)==='a{sv}'&&is_array($d['data'][0]??null),'Unsupported firewalld service response.');$v=$d['data'][0];$out=[];
        foreach(['ports'=>'ports','source_ports'=>'source-ports']as$key=>$label){$pairs=$v[$key]['data']??[];need(is_array($pairs)&&count($pairs)<=256,'Invalid service ports.');$items=[];foreach($pairs as$p){need(is_array($p)&&count($p)===2&&is_string($p[0])&&is_string($p[1]),'Invalid service port.');$items[]=$p[0].'/'.$p[1];}$out[$label]=implode(' ',$items);}
        foreach(['protocols','modules','includes','helpers']as$key){$items=$v[$key]['data']??[];need(is_array($items)&&count($items)<=256,'Invalid service definition.');foreach($items as$item)need(is_string($item),'Invalid service member.');$out[$key]=implode(' ',$items);}
        $dest=$v['destination']['data']??[];need(is_array($dest),'Invalid service destinations.');$items=[];foreach($dest as$family=>$address){need(is_string($family)&&is_string($address),'Invalid service destination.');$items[]=$family.':'.$address;}$out['destination']=implode(' ',$items);return $out;
    }
    private function serviceQuery(string $service,string $scope,float $deadline):array {
        if($this->runner->find('busctl')&&microtime(true)<$deadline){try{
            $call=function(string $path,string $iface,string $method,array $args=[])use($deadline):array{need(microtime(true)<$deadline,'Report time budget reached.');return $this->runner->run(['busctl','--system','--json=short','call','org.fedoraproject.FirewallD1',$path,$iface,$method,...$args],'',min(1.5,max(.05,$deadline-microtime(true))),32768);};
            $base='/org/fedoraproject/FirewallD1';$iface='org.fedoraproject.FirewallD1';
            if($scope==='saved'){$lookup=$call($base.'/config',$iface.'.config','getServiceByName',['s',$service]);$d=json($lookup['text']);$path=$d['data'][0]??null;need(($d['type']??null)==='o'&&is_string($path)&&preg_match('~^/org/fedoraproject/FirewallD1/config/service/[0-9]+$~D',$path)===1,'Invalid service object.');$r=$call($path,$iface.'.config.service','getSettings2');}
            else $r=$call($base,$iface,'getServiceSettings2',['s',$service]);
            need(!$r['truncated'],'Service definition exceeded its limit.');$fields=self::serviceFields($r['text']);$text=$service."\n";foreach($fields as$key=>$value)$text.='  '.$key.': '.$value."\n";
            return ['key'=>'service_'.$scope.'_'.$service,'title'=>$scope.' service: '.$service,'command'=>'firewalld D-Bus: '.$scope.' service '.$service,'status'=>'ok','exit_code'=>0,'output'=>$text,'truncated'=>false];
        }catch(\Throwable){/* Older firewalld/busctl versions use the existing CLI fallback. */}}
        return $this->query('service_'.$scope.'_'.$service,$scope.' service: '.$service,'firewall-cmd',[...($scope==='saved'?['--permanent']:[]),'--info-service='.$service],$deadline);
    }
    public function query(string $key,string $title,string $program,array $args,float $deadline): array {
        $row=['key'=>$key,'title'=>$title,'command'=>implode(' ',[$program,...$args]),'status'=>'unavailable','exit_code'=>null,'output'=>'','truncated'=>false];
        if(!$this->runner->find($program)){$row['output']=$program.' is not installed.';return $row;}
        if(microtime(true)>=$deadline){$row['status']='skipped';$row['output']='Report time budget reached.';return $row;}
        try{$p=$this->runner->run([$program,...$args],'',min(2.5,$deadline-microtime(true)),$key==='nft_json'?524288:32768);$row=array_replace($row,['status'=>'ok','exit_code'=>$p['code'],'output'=>$p['text'],'truncated'=>$p['truncated']]);}
        catch(\Throwable $e){$row['status']='error';$row['output']=$e->getMessage();}return $row;
    }
    public function build(): array {
        $queries=[
            ['state','Firewalld state','firewall-cmd',['--state']],['default_zone','Default firewalld zone','firewall-cmd',['--get-default-zone']],
            ['active_zones','Active zones','firewall-cmd',['--get-active-zones']],['runtime_zones','Live zones','firewall-cmd',['--list-all-zones']],
            ['permanent_zones','Saved zones','firewall-cmd',['--permanent','--list-all-zones']],['policies','Live policies','firewall-cmd',['--list-all-policies']],
            ['permanent_policies','Saved policies','firewall-cmd',['--permanent','--list-all-policies']],['interfaces','Interfaces','ip',['-brief','address','show']],
            ['routes4','IPv4 routes','ip',['-4','route','show','table','all']],['routes6','IPv6 routes','ip',['-6','route','show','table','all']],
            ['rules4','IPv4 policy routing','ip',['-4','rule','show']],['rules6','IPv6 policy routing','ip',['-6','rule','show']],
            ['listeners','Listening sockets','ss',['-lntu']],['nft','Kernel rules and NAT','nft',['--numeric','list','ruleset']],
            ['iptables4','IPv4 compatibility rules','iptables-save',[]],['iptables6','IPv6 compatibility rules','ip6tables-save',[]],
            ['ufw','UFW status','ufw',['status','verbose']],['nft_json','Kernel chain defaults','nft',['--json','--numeric','list','ruleset']]];
        $deadline=microtime(true)+18;$sections=[];$services=[];$by=[];
        foreach($queries as[$key,$title,$program,$args]){$row=$this->query($key,$title,$program,$args,$deadline);$sections[]=$row;$by[$key]=$row;}
        foreach(['runtime_zones','permanent_zones','policies','permanent_policies']as$key){
            if($by[$key]['status']!=='ok')continue;
            preg_match_all('/^\s*services:\s*([^\r\n]*)/m',$by[$key]['output'],$matches);foreach($matches[1]as$line)foreach(preg_split('/\s+/',trim($line))as$s)if(preg_match('/^[A-Za-z0-9_.+\-]{1,80}$/D',$s))$services[$s]=true;
            preg_match_all('/service name="([A-Za-z0-9_.+\-]{1,80})"/',$by[$key]['output'],$matches);foreach($matches[1]as$s)$services[$s]=true;
        }
        $queue=array_keys($services);sort($queue);$seen=[];$definitions=['live'=>[],'saved'=>[]];
        while($queue&&count($seen)<48){$service=array_shift($queue);if(isset($seen[$service]))continue;$seen[$service]=true;
            foreach(['live','saved']as$scope){$r=$this->serviceQuery($service,$scope,$deadline);$sections[]=$r;
                $parsed=$r['status']==='ok'?parseObjects($r['output']):[];
                if($parsed){$definitions[$scope][$service]=$parsed[0]['fields'];foreach(preg_split('/\s+/',trim($parsed[0]['fields']['includes']??''))as$child)if(preg_match('/^[A-Za-z0-9_.+\-]{1,80}$/D',$child)&&!isset($seen[$child]))$queue[]=$child;}
            }
        }
        $parsed=fn($key)=>$by[$key]['status']==='ok'?parseObjects($by[$key]['output']):[];$chains=[];
        if($by['nft_json']['status']==='ok'&&!$by['nft_json']['truncated']){try{foreach(json($by['nft_json']['output'])['nftables']??[]as$item){$c=$item['chain']??[];if(in_array($c['hook']??'', ['input','output','forward'],true)&&isset($c['policy']))$chains[]=array_intersect_key($c,array_flip(['family','table','name','hook','policy','prio']));}}catch(\Throwable){}}
        need($by['state']['status']==='ok'&&trim($by['state']['output'])==='running','Firewalld is not running or its report is unavailable.');
        return ['schema'=>1,'host'=>gethostname(),'sampled_utc'=>gmdate('c'),'sections'=>$sections,'service_definitions_limited'=>(bool)$queue,'zones'=>['live'=>$parsed('runtime_zones'),'saved'=>$parsed('permanent_zones')],'policies'=>['live'=>$parsed('policies'),'saved'=>$parsed('permanent_policies')],'definitions'=>$definitions,'chain_defaults'=>$chains];
    }
}
class Editor {
    const PORTS=[22,80,443,888,9090,29623];
    const SERVICES=['ssh','http','https','cockpit','Http--888-888','SSH--29623','SSH--29623-29623'];
    const SELF='/usr/local/sbin/nodemin-firewall-editor';
    public function __construct(public Runner $runner,public string $dir='/var/lib/nodemin/system/firewall'){}
    // W5UOK edit 2026-12-29: protect the actual SSH port on community installations too.
    private ?array $sshPorts=null;
    public function protectedPorts():array{
        if($this->sshPorts!==null)return $this->sshPorts;
        $text=$this->runner->run(['sshd','-T'],'',3,65536)['text'];preg_match_all('/^port ([0-9]{1,5})$/m',$text,$matches);
        need(!empty($matches[1]),'Cannot determine the local SSH ports; firewall editing is unavailable.');
        return $this->sshPorts=array_values(array_unique([...self::PORTS,...array_map('intval',$matches[1])]));
    }
    public function fw(array $args,array $allowed=[0]): array{return $this->runner->run(['firewall-cmd',...$args],'',8,16384,$allowed);}
    public static function identifier(mixed $s): string {need(is_string($s)&&preg_match('/^[A-Za-z0-9][A-Za-z0-9_.+\-]{0,79}$/D',$s)===1,'Invalid service or policy name.');return $s;}
    public static function port(mixed $s): string {need(is_string($s)&&preg_match('/^[0-9]{1,5}$/D',$s)===1&&(int)$s>=1&&(int)$s<=65535,'Enter one port from 1 to 65535.');return (string)(int)$s;}
    public static function value(mixed $kind,mixed $fields): string {
        need(is_array($fields),'Missing rule fields.');if($kind==='service')return self::identifier($fields['service']??null);
        $protocol=$fields['protocol']??null;need(in_array($protocol,['tcp','udp'],true),'Choose TCP or UDP.');$source=self::port($fields['port']??null);
        if($kind==='port')return $source.'/'.$protocol;
        need($kind==='forward-port','Unsupported rule type.');$to=self::port($fields['toport']??null);$ip=$fields['toaddr']??'';
        need(is_string($ip)&&($ip===''||filter_var($ip,FILTER_VALIDATE_IP,FILTER_FLAG_IPV4)!==false),'Use an IPv4 destination, or leave it blank.');
        need(!in_array((int)$source,self::PORTS,true),'Forwarding a protected management port is disabled.');return "port=$source:proto=$protocol:toport=$to:toaddr=$ip";
    }
    public function management(string $name,array &$seen): bool {
        if(in_array($name,self::SERVICES,true))return true;if(isset($seen[$name]))return false;need(count($seen)<24,'Cannot safely resolve this service.');$seen[$name]=true;
        $text=$this->fw(['--info-service='.$name])['text'];
        foreach(preg_split('/\r?\n/',$text)as$line){if(str_starts_with(trim($line),'ports:')){preg_match_all('/(\d+)(?:-(\d+))?\/(tcp|udp)/',$line,$matches,PREG_SET_ORDER);foreach($matches as$m)foreach($this->protectedPorts()as$p)if($p>=(int)$m[1]&&$p<=(int)($m[2]?:$m[1]))return true;}
            if(str_starts_with(trim($line),'includes:'))foreach(preg_split('/\s+/',trim(explode(':',$line,2)[1]))as$child)if($child!==''&&$this->management(self::identifier($child),$seen))return true;
        }return false;
    }
    public function validate(array $r): array {
        $scope=$r['scope']??'';$name=self::identifier($r['name']??null);need(in_array($scope,['zone','policy'],true),'Choose a zone or outbound policy.');
        $text=$this->fw(['--info-'.$scope.'='.$name])['text'];
        if($scope==='zone')need(in_array($name,['44NetConnect','allstarlink'],true),'Only the configured node zones are editable.');
        else{preg_match('/^\s*ingress-zones:\s*([^\r\n]*)/m',$text,$m);need(in_array('HOST',preg_split('/\s+/',trim($m[1]??'')),true),'Only existing outbound policies with HOST ingress are editable.');}
        $this->fw(['--permanent','--info-'.$scope.'='.$name]);$kind=$r['kind']??null;$op=$r['operation']??null;need(in_array($op,['add','remove','replace'],true),'Choose Add, Remove or Replace.');$items=[];
        foreach([['new',true],['old',false]]as[$field,$desired]){if(($desired&&$op==='remove')||(!$desired&&$op==='add'))continue;$value=self::value($kind,$r[$field]??null);
            if(!$desired&&$kind==='service'){$seen=[];need(!$this->management($value,$seen),'Removing management services is disabled.');}
            if(!$desired&&$kind==='port')need(!in_array((int)explode('/',$value)[0],$this->protectedPorts(),true),'Removing protected management ports is disabled.');
            if($kind==='forward-port')need(!in_array((int)$r[$field]['port'],$this->protectedPorts(),true),'Forwarding a protected management port is disabled.');
            $items[]=['scope'=>$scope,'name'=>$name,'kind'=>$kind,'value'=>$value,'desired'=>$desired];
        }need(count($items)<2||$items[0]['value']!==$items[1]['value'],'Old and new entries are the same.');return $items;
    }
    public function exists(array $item,bool $saved): bool {return $this->fw([...($saved?['--permanent']:[]),'--'.$item['scope'].'='.$item['name'],'--query-'.$item['kind'].'='.$item['value']],[0,1])['code']===0;}
    public function setRule(array $item,bool $saved,bool $desired): void {if($this->exists($item,$saved)!==$desired)$this->fw([...($saved?['--permanent']:[]),'--'.$item['scope'].'='.$item['name'],($desired?'--add-':'--remove-').$item['kind'].'='.$item['value']]);}
    public function inspect(array $proposal): array {$items=$this->validate($proposal);$changed=false;foreach($items as&$item){$item['before_live']=$this->exists($item,false);$item['before_saved']=$this->exists($item,true);if($item['before_live']!==$item['desired']||$item['before_saved']!==$item['desired'])$changed=true;}unset($item);need($changed,'Entry already has the requested live and saved state.');return [$items,hash('sha256',encode($items))];}
    public function path(mixed $id): string {need(is_string($id)&&preg_match('/^[a-f0-9]{32}$/D',$id)===1,'Invalid change identifier.');return $this->dir.'/'.$id.'.json';}
    public function save(array $record): void {atomic($this->path($record['id']),encode($record));}
    public function load(mixed $id): array {$path=$this->path($id);need(is_file($path),'Change record not found.');return json(readText($path));}
    public function restore(array &$record): void {$errors=[];foreach(array_reverse($record['items'])as$item)foreach([[false,'before_live'],[true,'before_saved']]as[$saved,$key])try{$this->setRule($item,$saved,$item[$key]);}catch(\Throwable $e){$errors[]=$e->getMessage();}$record['state']=$errors?'rollback_failed':'reverted';$record['errors']=$errors;$this->save($record);need(!$errors,'Rollback needs administrator attention: '.implode('; ',$errors));}
    public function pending(): ?array {foreach(glob($this->dir.'/*.json')?:[]as$p){$r=json(readText($p));if(in_array($r['state'],['pending','rollback_failed'],true)){if($r['state']==='pending'&&microtime(true)>=$r['expires'])$this->restore($r);else return $r;}}return null;}
    public function stopTimer(array $r): void {try{$this->runner->run(['systemctl','stop','nodemin-fw-rollback-'.$r['id'].'.timer']);}catch(\Throwable){}}
    public function process(array $r): array {
        $action=$r['action']??'';
        if($action==='preview'){[$items,$fingerprint]=$this->inspect($r['proposal']??[]);return ['ok'=>true,'items'=>$items,'fingerprint'=>$fingerprint];}
        if($action==='apply'){
            need($this->pending()===null,'Another change is awaiting confirmation or rollback.');[$items,$fingerprint]=$this->inspect($r['proposal']??[]);
            need(is_string($r['fingerprint']??null)&&hash_equals($fingerprint,$r['fingerprint']),'Rules changed since preview. Preview again.');
            $id=bin2hex(random_bytes(16));$record=['id'=>$id,'token'=>bin2hex(random_bytes(32)),'items'=>$items,'state'=>'pending','created'=>microtime(true),'expires'=>microtime(true)+120,'errors'=>[]];$this->save($record);
            try{$this->runner->run(['systemd-run','--unit=nodemin-fw-rollback-'.$id,'--on-active=120s','--timer-property=AccuracySec=1s',self::SELF,'--rollback',$id]);}
            catch(\Throwable){$record['state']='cancelled';$this->save($record);throw new \RuntimeException('Could not arm automatic rollback. No firewall changes applied.');}
            try{foreach($items as$item)$this->setRule($item,false,$item['desired']);}catch(\Throwable $e){$this->restore($record);throw $e;}
            return ['ok'=>true,'id'=>$id,'token'=>$record['token'],'state'=>'pending','expires'=>$record['expires']];
        }
        need(in_array($action,['confirm','revert','status'],true),'Unsupported action.');$record=$this->load($r['id']??null);
        need(is_string($r['token']??null)&&hash_equals($record['token'],$r['token']),'This change belongs to another browser session.');
        if($record['state']==='pending'&&microtime(true)>=$record['expires'])$this->restore($record);
        if($action==='confirm'){
            need($record['state']==='pending','Confirmation window ended. State: '.$record['state']);
            foreach($record['items']as$item)if($this->exists($item,false)!==$item['desired']){$this->restore($record);throw new \RuntimeException('Live rules changed outside the editor. Change reverted.');}
            try{foreach($record['items']as$item)$this->setRule($item,true,$item['desired']);}catch(\Throwable $e){$this->restore($record);throw $e;}
            $record['state']='confirmed';$this->save($record);$this->stopTimer($record);
        }elseif($action==='revert'&&in_array($record['state'],['pending','rollback_failed'],true)){$this->restore($record);$this->stopTimer($record);}
        return ['ok'=>true,'state'=>$record['state'],'expires'=>$record['expires']];
    }
    public function main(array $argv,?array $request=null): array {
        need(count($argv)===1||(count($argv)===3&&$argv[1]==='--rollback'),'Invalid arguments.');directory($this->dir);chmod($this->dir,0700);
        return withLock($this->dir.'/lock',function()use($argv,$request){if(count($argv)===3){$r=$this->load($argv[2]);if(in_array($r['state'],['pending','rollback_failed'],true))$this->restore($r);return ['ok'=>true];}
            need(!file_exists($this->dir.'/maintenance'),'Manager is in maintenance mode.');return $this->process($request??stdinJson(16384));});
    }
}
