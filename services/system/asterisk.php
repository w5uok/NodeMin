<?php
// W5UOK edit 2026-12-29: independent Asterisk service reports and exact administrative operations.
declare(strict_types=1);
namespace NodeMin\System;
class Asterisk {
    // W5UOK edit 2026-12-30: exact read-only Help reports, including help and driver settings.
    const COMMANDS=['core show help','core show help rpt','core show help rpt fun','core show version','core show uptime','core show channels','core show channels concise','rpt localnodes','rpt show version','rpt show registrations','iax2 show registry','iax2 show channels','iax2 show netstats','susb show settings','radio show settings','module show like app_rpt.so','module show like res_rpt_http_registrations.so'];
    public function __construct(public Runner $runner,public string $prefix=''){}
    private function at(string $p):string{return $this->prefix.$p;}
    private function read(string $path,int $limit=262144,bool $protected=true):string{
        $p=$this->at($path);for($t=$p;$t!==dirname($t);$t=dirname($t))need(!is_link($t),'Linked Asterisk storage is not allowed.');
        need(is_file($p)&&filesize($p)<=$limit,'Asterisk storage is unavailable or too large.');
        if($protected&&PHP_OS_FAMILY!=='Windows')need(fileowner($p)===0&&(fileperms($p)&0022)===0,'Asterisk storage must be protected and root-owned.');
        $s=file_get_contents($p);need(is_string($s),'Cannot read Asterisk storage.');return $s;
    }
    public static function command(mixed $command,array $config):string{
        need(is_string($command)&&strlen($command)<=120&&!preg_match('/[\r\n\x00]/',$command),'Enter one listed diagnostic command.');
        $command=trim($command);if(in_array($command,self::COMMANDS,true))return $command;
        if(preg_match('/^rpt (stats|lstats|nodes|show channels|show variables) ([0-9]{3,10})$/D',$command,$m))foreach($config['nodes']??[]as$n)if((string)($n['number']??'')===$m[2])return $command;
        throw new \RuntimeException('Choose a listed diagnostic command. Use the Pi terminal for other administrative commands.');
    }
    private function cli(string $command):array{
        try{$r=$this->runner->run(['/usr/sbin/asterisk','-rx',$command],'',3,32768);if(preg_match('/^(?:No such command|Unable to connect to remote asterisk)/mi',$r['text']))return ['ok'=>false,'output'=>'Asterisk is unavailable or this command is not supported.','truncated'=>false];return ['ok'=>true,'output'=>$r['text'],'truncated'=>$r['truncated']];}
        catch(\Throwable){return ['ok'=>false,'output'=>'Asterisk is unavailable or this command is not supported.','truncated'=>false];}
    }
    public function snapshot():array{
        $properties=['Id','LoadState','ActiveState','SubState','ActiveEnterTimestamp','ExecMainStartTimestamp','MainPID','UnitFileState'];
        $s=$this->runner->run(['/usr/bin/systemctl','show','asterisk.service','--no-pager','--property='.implode(',',$properties)],'',3,8192);$service=[];
        foreach(explode("\n",$s['text'])as$line)if(str_contains($line,'=')){[$k,$v]=explode('=',$line,2);if(in_array($k,$properties,true))$service[$k]=$v;}
        $reports=[];foreach(['version'=>'core show version','uptime'=>'core show uptime','http'=>'rpt show registrations','iax'=>'iax2 show registry','nodes'=>'rpt localnodes']as$k=>$c)$reports[$k]=$this->cli($c);
        // ASL3 does not expose 'iax2 show settings'; read only the configured port, never authentication values.
        $port=$this->configuredPort();
        return ['ok'=>true,'sampled_utc'=>gmdate('c'),'service'=>$service,'reports'=>$reports,'iax_port'=>$port,'http_config_present'=>is_file($this->at('/etc/asterisk/rpt_http_registrations.conf'))];
    }
    private function configuredPort():?int{
        $root=$this->at('/etc/asterisk');$general=false;$port=4569;$seen=0;$bytes=0;$stack=[];
        $walk=function(string $path)use(&$walk,$root,&$general,&$port,&$seen,&$bytes,&$stack):void{
            need(++$seen<=32&&!isset($stack[$path]),'Too many or recursive IAX includes.');$stack[$path]=true;
            $real=realpath($path);need($real!==false&&str_starts_with(str_replace('\\','/',$real),str_replace('\\','/',(string)realpath($root)).'/'),'IAX include is outside its configuration directory.');
            $logical='/etc/asterisk/'.substr(str_replace('\\','/',$real),strlen(str_replace('\\','/',(string)realpath($root)))+1);$text=$this->read($logical,262144,false);$bytes+=strlen($text);need($bytes<=524288,'IAX configuration is too large.');
            foreach(explode("\n",$text)as$line){$line=trim(explode(';',$line,2)[0]);if($line===''||str_starts_with($line,';'))continue;
                if(preg_match('/^#(tryinclude|include)\s+["<]?([^">\s]+)[">]?\s*$/i',$line,$m)){$target=str_starts_with($m[2],'/')?$this->at($m[2]):dirname($path).'/'.$m[2];$files=glob($target)?:[];need($files!==[]||strtolower($m[1])==='tryinclude','Missing IAX include.');foreach($files as$p)$walk($p);continue;}
                need(!str_starts_with($line,'#'),'Unsupported dynamic IAX configuration.');
                if(preg_match('/^\[([^\]]+)\]/',$line,$m)){$general=strtolower($m[1])==='general';continue;}
                if($general&&preg_match('/^bindport\s*=>?\s*([0-9]{1,5})\s*$/i',$line,$m)){need((int)$m[1]>=1&&(int)$m[1]<=65535,'Invalid IAX port.');$port=(int)$m[1];}
            }unset($stack[$path]);
        };
        try{$walk($root.'/iax.conf');return $port;}catch(\Throwable){return null;}
    }
    private function audit(string $actor,string $op,string $result):void{
        $p=$this->at('/var/log/nodemin/system/asterisk.jsonl');need(!is_link($p),'Invalid audit storage.');
        clearstatcache(true,$p);if(is_file($p)&&filesize($p)>2097152){need(!is_link($p.'.1'),'Invalid audit storage.');if(is_file($p.'.1'))unlink($p.'.1');need(rename($p,$p.'.1'),'Cannot rotate audit.');}
        need(file_put_contents($p,encode(['utc'=>gmdate('c'),'actor'=>$actor,'operation'=>$op,'result'=>$result]),FILE_APPEND)!==false,'Cannot record Asterisk action.');chmod($p,0600);
    }
    private function password(array $r,array $entry,string $actor):void{
        $p=$this->at('/var/lib/nodemin/system/asterisk/rate.json');$rates=is_file($p)?json($this->read('/var/lib/nodemin/system/asterisk/rate.json')):[];$now=time();
        foreach($rates as$u=>$rate)if($now-($rate['since']??0)>=900)unset($rates[$u]);$rate=$rates[$actor]??['since'=>$now,'count'=>0];need($rate['count']<5,'Too many incorrect passwords. Try again in 15 minutes.');
        $password=$r['password']??null;if(!is_string($password)||strlen($password)>72||!password_verify($password,$entry['hash']??'')){$rate['count']++;$rates[$actor]=$rate;atomic($p,encode($rates));$this->audit($actor,'password','rejected');throw new \RuntimeException('Incorrect NodeMin password.');}
        unset($rates[$actor]);atomic($p,encode($rates));
    }
    public function handle(array $r):array{
        $dir=$this->at('/var/lib/nodemin/system/asterisk');need(is_dir($dir)&&!is_link($dir),'Install the native Asterisk helper first.');
        return withLock($dir.'/lock',function()use($r,$dir){
            $config=json($this->read('/etc/nodemin/config.json'));$users=json($this->read('/etc/nodemin/users.json'))['users']??[];$actor=$r['actor']??null;
            need(is_string($actor)&&preg_match('/^[A-Za-z0-9_-]{3,32}$/D',$actor)===1,'Invalid NodeMin account.');$entry=$users[$actor]??null;
            need(is_array($entry)&&is_string($entry['version']??null)&&is_string($r['actor_version']??null)&&hash_equals($entry['version'],$r['actor_version']),'Sign in to NodeMin again.');
            $admin=in_array($actor,$config['user_admin_users']??[],true);need($admin||in_array($actor,$config['system_manager_users']??[],true),'Asterisk administration access is required.');
            $op=$r['operation']??null;
            if($op==='status'){
                $p=$dir.'/status.json';clearstatcache(true,$p);if(is_file($p)&&time()-filemtime($p)<15)return [...json($this->read('/var/lib/nodemin/system/asterisk/status.json')), 'cached'=>true];
                $data=$this->snapshot();atomic($p,encode($data));return [...$data,'cached'=>false];
            }
            need(in_array($op,['console','service'],true),'Unknown Asterisk operation.');
            // Bound command volume and queue service requests once per thirty seconds across all viewers.
            $path=$dir.'/actions.json';$limits=is_file($path)?json($this->read('/var/lib/nodemin/system/asterisk/actions.json')):[];$now=time();$limits['commands']=array_values(array_filter($limits['commands']??[],fn($t)=>is_int($t)&&$t>$now-60));
            need(count($limits['commands'])<30,'Please wait before sending another Asterisk request.');
            if($op==='console'){$command=self::command($r['command']??null,$config);$limits['commands'][]=$now;atomic($path,encode($limits));$result=$this->cli($command);return ['ok'=>true,'report_ok'=>$result['ok'],'output'=>$result['output'],'truncated'=>$result['truncated']];}
            need($admin,'A NodeMin administrator is required to change the Asterisk service.');$action=$r['action']??null;need(in_array($action,['start','stop','restart'],true),'Select Start, Stop or Restart.');
            need(($r['confirm']??null)===strtoupper($action),'Type the selected service action to confirm.');$this->password($r,$entry,$actor);
            need($now-($limits['service']??0)>=30,'A service action was recently requested. Wait thirty seconds.');
            $this->audit($actor,$action,'requested');$limits['service']=$now;$limits['commands'][]=$now;atomic($path,encode($limits));
            try{$this->runner->run(['/usr/bin/systemctl','--no-block',$action,'asterisk.service'],'',3,4096);}catch(\Throwable){$this->audit($actor,$action,'failed');throw new \RuntimeException('Asterisk service action failed. Check the service in the Pi terminal.');}
            if(is_file($dir.'/status.json'))unlink($dir.'/status.json');$this->audit($actor,$action,'queued');return ['ok'=>true,'message'=>ucfirst($action).' requested. Check service status for the result.'];
        });
    }
}
