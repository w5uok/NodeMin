<?php
// W5UOK edit 2026-12-29: narrowly scoped root service; every web change rechecks the administrator password.
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
final class NmAccountService {
    public string $private;public string $state;
    public function __construct(public string $prefix=''){$this->private=$prefix.'/etc/nodemin';$this->state=$prefix.'/var/lib/nodemin/install';}
    private static function need(bool $ok,string $message): void{if(!$ok)throw new RuntimeException($message);}
    private static function regular(string $path): void{for($p=$path;$p!==dirname($p);$p=dirname($p))self::need(!is_link($p),'Refusing linked administration storage.');}
    private function read(string $path,int $limit=262144): string{self::regular($path);$f=fopen($path,'rb');self::need($f!==false,'Administration storage is unavailable.');try{$s=stream_get_contents($f,$limit+1);}finally{fclose($f);}self::need($s!==false&&strlen($s)<=$limit,'Administration storage is unavailable.');return $s;}
    private function write(string $path,string $bytes,int $mode=0640,?int $gid=null): void{
        self::regular($path);$temp=tempnam(dirname($path),'.nm-admin-');self::need($temp!==false,'Cannot prepare administration update.');
        try{self::need(file_put_contents($temp,$bytes)===strlen($bytes)&&chmod($temp,$mode),'Cannot save administration update.');if(PHP_OS_FAMILY!=='Windows'){self::need(chown($temp,0)&&chgrp($temp,$gid??posix_getpwnam('www-data')['gid']),'Cannot protect administration update.');}self::need(rename($temp,$path),'Cannot commit administration update.');}finally{if(is_file($temp))unlink($temp);}
    }
    private static function json(array $data): string{return json_encode($data,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR)."\n";}
    private function audit(string $actor,string $operation,string $target,string $result): void{
        $path=$this->state.'/user-administration.jsonl';self::regular($path);if(is_file($path)&&filesize($path)>1048576){self::regular($path.'.1');if(is_file($path.'.1'))unlink($path.'.1');self::need(rename($path,$path.'.1'),'Administration audit rotation failed.');}
        $line=json_encode(['utc'=>gmdate('c'),'actor'=>$actor,'operation'=>$operation,'target'=>$target,'result'=>$result],JSON_THROW_ON_ERROR)."\n";
        self::need(file_put_contents($path,$line,FILE_APPEND)===strlen($line)&&chmod($path,0600),'Administration audit unavailable.');
    }
    private function commit(array $files): void{
        $old=[];$written=[];foreach($files as$path=>$data)$old[$path]=$this->read($path);
        try{foreach($files as$path=>$data){$this->write($path,$data);$written[]=$path;}}
        catch(Throwable $e){foreach(array_reverse($written)as$path)$this->write($path,$old[$path]);throw $e;}
    }
    public static function nodes(string $text): array{
        self::need(strlen($text)<=24000,'Node list is too long.');$nodes=[];$seen=[];
        foreach(preg_split('/\r?\n/',$text)as$line){$line=trim($line);if($line==='')continue;[$number,$name]=array_pad(explode('|',$line,2),2,'');$number=trim($number);$name=trim($name);self::need(preg_match('/^[0-9]{3,10}$/D',$number)===1&&!isset($seen[$number]),'Use unique numeric node numbers, one per line.');self::need(strlen($name)<=120&&!preg_match('/[\x00-\x1f\x7f]/',$name)&&preg_match('//u',$name)===1,'A node description is invalid or too long.');$seen[$number]=true;$nodes[]=['number'=>$number,'name'=>$name!==''?$name:'Node '.$number];self::need(count($nodes)<=128,'Use at most 128 nodes.');}return $nodes;
    }
    public function handle(array $r): array{
        foreach($r as$key=>$value)self::need(is_string($key)&&is_string($value),'Invalid administration request.');
        $operation=$r['operation']??'';self::need(in_array($operation,['backup-status','backup-create','backup-import','backup-preview','backup-restore','backup-export','backup-delete','https-status','https-check','https-request','https-renew-test','skywarn-status','skywarn-install','create','reset','delete','settings','ami-create','wireguard-status','wireguard-key','wireguard-configure','wireguard-zone','wireguard-mode','wireguard-start','wireguard-confirm','wireguard-stop','wireguard-migrate','wireguard-remove','network-status','network-scan','network-save','network-connect','network-confirm','network-rollback','network-forget','network-fallback-enable','network-fallback-disable'],true),'Unknown administration operation.');
        $actor=$r['actor']??'';$target=$r['target']??'';self::need(preg_match('/^[A-Za-z0-9_-]{3,32}$/D',$actor)===1,'Invalid administrator identity.');
        self::regular($this->private.'/accounts.lock');$lock=fopen($this->private.'/accounts.lock','c');self::need($lock!==false,'Account storage unavailable.');if(!flock($lock,LOCK_EX|LOCK_NB)){fclose($lock);throw new RuntimeException('Another account update is running. Try again.');}
        try{
            $usersPath=$this->private.'/users.json';$configPath=$this->private.'/config.json';
            foreach([$usersPath,$configPath]as$path)if(PHP_OS_FAMILY!=='Windows')self::need(fileowner($path)===0,'Administration files must remain root-owned.');
            $data=json_decode($this->read($usersPath,131072),true,32,JSON_THROW_ON_ERROR);$config=json_decode($this->read($configPath),true,32,JSON_THROW_ON_ERROR);
            self::need(is_array($data['users']??null)&&is_array($config['user_admin_users']??null)&&in_array($actor,$config['user_admin_users'],true)&&isset($data['users'][$actor]),'This account is not a user administrator.');
            // W5UOK edit 2026-12-29: status is safe without secrets; all changes and each key reveal require the password below.
            if($operation==='wireguard-status'){self::need($this->prefix==='','Live WireGuard access is disabled in test fixtures.');self::need(is_string($data['users'][$actor]['version']??null)&&hash_equals($data['users'][$actor]['version'],$r['actor_version']??''),'Your session has expired.');require_once __DIR__.'/WireGuard.php';return NmWireGuard::execute($operation,[],$actor);}
            // W5UOK edit 2026-12-29: authorized network status/scans never expose saved passwords.
            if(in_array($operation,['network-status','network-scan'],true)){self::need($this->prefix==='','Live network access is disabled in test fixtures.');self::need(is_string($data['users'][$actor]['version']??null)&&hash_equals($data['users'][$actor]['version'],$r['actor_version']??''),'Your session has expired.');require_once __DIR__.'/Network.php';return (new NmNetwork())->execute($operation,$r,$actor);}
            if($operation==='skywarn-status'){self::need($this->prefix==='','Live Skywarn access is disabled in test fixtures.');self::need(is_string($data['users'][$actor]['version']??null)&&hash_equals($data['users'][$actor]['version'],$r['actor_version']??''),'Your session has expired.');require_once __DIR__.'/Skywarn.php';return (new NmSkywarn())->execute($operation);}
            // W5UOK edit 2026-12-30: archive listing is administrator-only; every archive read/write requires fresh credentials below.
            if($operation==='backup-status'){self::need(is_string($data['users'][$actor]['version']??null)&&hash_equals($data['users'][$actor]['version'],$r['actor_version']??''),'Your session has expired.');require_once __DIR__.'/Backups.php';return (new NmBackups($this->prefix))->listing();}
            // W5UOK edit 2026-12-30: certificate changes require Pi PAM authorization; status stays read-only.
            if(str_starts_with($operation,'https-')){
                self::need($this->prefix==='','Live certificate access is disabled in test fixtures.');self::need(is_string($data['users'][$actor]['version']??null)&&hash_equals($data['users'][$actor]['version'],$r['actor_version']??''),'Your session has expired.');require_once __DIR__.'/Https.php';$https=new NmHttps();
                if($operation==='https-status')return $https->status();if($operation==='https-check')return $https->check($r['https_hostname']??'');
                $this->audit($actor,$operation,NmHttps::lineage($r['https_hostname']??''),'requested');
                try{$result=$https->start($operation==='https-request'?'request':'renew-test',$r,$actor);$this->audit($actor,$operation,NmHttps::lineage($r['https_hostname']??''),'authorized-job-started');return $result;}catch(Throwable $e){$this->audit($actor,$operation,'https','rejected');throw $e;}
            }
            $ratePath=$this->state.'/admin-rate.json';self::regular($ratePath);$rates=is_file($ratePath)?json_decode($this->read($ratePath,16384),true,16,JSON_THROW_ON_ERROR):[];self::need(is_array($rates),'Administrator verification unavailable.');$now=time();foreach($rates as$name=>$rate)if($now-($rate['since']??0)>=900)unset($rates[$name]);
            self::need(($rates[$actor]['count']??0)<5,'Too many incorrect administrator passwords. Try again in 15 minutes.');
            $password=$r['current_password']??'';$entry=$data['users'][$actor];$verified=strlen($password)<=72&&is_string($entry['hash']??null)&&password_verify($password,$entry['hash'])&&is_string($entry['version']??null)&&hash_equals($entry['version'],$r['actor_version']??'');
            if(!$verified){$rates[$actor]=['since'=>$rates[$actor]['since']??$now,'count'=>($rates[$actor]['count']??0)+1];$this->write($ratePath,self::json($rates),0600,0);$this->audit($actor,$operation,'','password-rejected');throw new RuntimeException('Your current NodeMin password is incorrect or your session has expired.');}
            unset($rates[$actor]);$this->write($ratePath,self::json($rates),0600,0);unset($password,$r['current_password']);
            if(in_array($operation,['create','reset','delete'],true))self::need(preg_match('/^[A-Za-z0-9_-]{3,32}$/D',$target)===1,'Use a username of 3-32 letters, numbers, hyphens or underscores.');
            $this->audit($actor,$operation,$target,'requested');
            if(str_starts_with($operation,'wireguard-')){self::need($this->prefix==='','Live WireGuard access is disabled in test fixtures.');require_once __DIR__.'/WireGuard.php';$result=NmWireGuard::execute($operation,$r,$actor);$this->audit($actor,$operation,'44net','completed');return $result;}
            if(str_starts_with($operation,'network-')){self::need($this->prefix==='','Live network access is disabled in test fixtures.');require_once __DIR__.'/Network.php';$result=(new NmNetwork())->execute($operation,$r,$actor);$this->audit($actor,$operation,'wifi','completed');return $result;}
            if($operation==='skywarn-install'){self::need($this->prefix==='','Live Skywarn access is disabled in test fixtures.');require_once __DIR__.'/Skywarn.php';$result=(new NmSkywarn())->execute($operation);$this->audit($actor,$operation,'skywarn-ng','completed');return $result;}
            if(str_starts_with($operation,'backup-')){require_once __DIR__.'/Backups.php';$store=new NmBackups($this->prefix);$id=$r['backup_id']??'';$result=match($operation){'backup-create'=>$store->createStation(),'backup-import'=>$store->import($r['backup_transfer']??''),'backup-preview'=>$store->preview($id),'backup-export'=>$store->export($id),'backup-delete'=>$store->delete($id),'backup-restore'=>$store->restore($id,$r['backup_digest']??'',$r['backup_confirm']??''),default=>throw new RuntimeException('Unknown backup operation.')};$this->audit($actor,$operation,'station','completed');return $result;}
            if($operation==='ami-create'){$result=$this->newAmi($config);$this->audit($actor,$operation,'local-asl3','completed');return $result;}
            if($operation==='settings'){
                $station=$config['station']??[];
                foreach(['station_name'=>120,'callsign'=>32,'location'=>160]as$key=>$limit){$value=trim($r[$key]??'');self::need(strlen($value)<=$limit&&!preg_match('/[\x00-\x1f\x7f]/',$value)&&preg_match('//u',$value)===1,'A station field is too long or contains invalid characters.');if($key!=='location')self::need($value!=='','Station name and callsign are required.');$station[$key]=$value;}
                if(array_key_exists('weather_zip',$r)){$zip=trim($r['weather_zip']);$label=trim($r['weather_label']??'');self::need($zip===''||preg_match('/^[0-9]{5}$/D',$zip)===1,'Weather ZIP must be five digits or blank.');self::need(strlen($label)<=100&&!preg_match('/[\x00-\x1f\x7f]/',$label)&&preg_match('//u',$label)===1,'Weather location label is invalid.');$station['weather_zip']=$zip;$station['weather_label']=$label;}
                $config['station']=$station;$config['nodes']=self::nodes($r['nodes']??'');$this->write($configPath,self::json($config));$this->audit($actor,$operation,'station','completed');return ['ok'=>true,'message'=>'Station information and node list saved.'];
            }
            if($operation==='delete'){
                self::need($target!==$actor,'You cannot delete the account you are currently using.');self::need(isset($data['users'][$target]),'That account no longer exists.');self::need(($r['confirm_delete']??'')===$target,'Type the username exactly to confirm deletion.');
                unset($data['users'][$target]);foreach(['user_admin_users','system_manager_users','announcement_manager_users']as$key)if(isset($config[$key])){$list=$config[$key];self::need(is_array($list),'A tool access list needs administrator review.');$config[$key]=array_values(array_filter($list,fn($v)=>$v!==$target));}
                self::need(count(array_intersect($config['user_admin_users'],array_keys($data['users'])))>0,'The last administrator cannot be removed.');
                $this->commit([$configPath=>self::json($config),$usersPath=>self::json($data)]);$message='User removed. Their existing sessions are no longer valid.';
            }else{
                $new=$r['password']??'';self::need(hash_equals($new,$r['confirm_password']??''),'New passwords do not match.');self::need(strlen($new)>=12&&strlen($new)<=72&&!str_contains($new,"\0")&&preg_match('//u',$new)===1,'Use a new password of 12-72 UTF-8 bytes.');
                if($operation==='create'){self::need(!isset($data['users'][$target]),'That username already exists.');self::need(count($data['users'])<64,'The 64-user limit has been reached.');foreach(['user_admin_users','system_manager_users','announcement_manager_users']as$key)self::need(!in_array($target,$config[$key]??[],true),'That username is reserved for an existing privileged account. Use sudo to recover it.');}else self::need(isset($data['users'][$target]),'That account no longer exists.');
                $data['users'][$target]=['hash'=>password_hash($new,PASSWORD_BCRYPT),'version'=>bin2hex(random_bytes(16))];unset($new,$r['password'],$r['confirm_password']);$this->write($usersPath,self::json($data));$message=$operation==='create'?'New user created.':'Password updated. That user must sign in again.';
            }
            $this->audit($actor,$operation,$target,'completed');return ['ok'=>true,'message'=>$message,'signed_out'=>$operation==='reset'&&$target===$actor];
        }finally{flock($lock,LOCK_UN);fclose($lock);}
    }
    private static function command(array $args): string{
        $p=proc_open($args,[0=>['file','/dev/null','r'],1=>['pipe','w'],2=>['redirect',1]],$pipes);self::need(is_resource($p),'Cannot contact local ASL3.');$out='';$code=-1;$done=false;
        try{stream_set_blocking($pipes[1],false);$end=microtime(true)+8;while(true){$out.=(string)stream_get_contents($pipes[1],8192);self::need(strlen($out)<=131072,'ASL3 response exceeded its limit.');$s=proc_get_status($p);if(!$s['running']){if($s['exitcode']>=0)$code=$s['exitcode'];if(feof($pipes[1])){$done=true;break;}}self::need(microtime(true)<$end,'Local ASL3 command timed out.');usleep(20000);}}finally{if(!$done)proc_terminate($p);fclose($pipes[1]);$closed=proc_close($p);}self::need(($code>=0?$code:$closed)===0,'Local ASL3 is unavailable.');return $out;
    }
    private function newAmi(array $config): array{
        self::need($this->prefix==='','AMI creation is only available on the installed server.');
        $manager='/etc/asterisk/manager.conf';$include='/etc/asterisk/manager-nodemin.conf';$configPath=$this->private.'/config.json';$oldManager=$this->read($manager);$oldInclude=is_file($include)?$this->read($include):null;$oldConfig=$this->read($configPath);$managerStat=stat($manager);
        if($oldInclude!==null){preg_match_all('/^\s*\[([^]]+)\]/m',$oldInclude,$sections);self::need(count($sections[1])===1&&preg_match('/^nodemin-(monitor|status-[a-f0-9]{8})$/D',$sections[1][0])===1,'The dedicated NodeMin AMI file contains custom accounts. Use sudo to review it first.');}
        $general=preg_split('/^\s*\[/m',preg_split('/^\s*\[general\]\s*$/m',$oldManager,2)[1]??'',2)[0];$port=preg_match('/^\s*port\s*=\s*(\d+)/m',$general,$m)?(int)$m[1]:5038;self::need($port>0&&$port<65536,'Invalid local AMI port.');
        $local=self::command(['/usr/sbin/asterisk','-rx','rpt localnodes']);preg_match_all('/^\s*([0-9]{3,10})\s*$/m',$local,$matches);$nodes=array_values(array_unique($matches[1]));self::need(count($nodes)>0&&count($nodes)<=128,'No running local ASL3 nodes were found.');
        $user='nodemin-status-'.bin2hex(random_bytes(4));$secret=bin2hex(random_bytes(32));$asterisk=posix_getpwnam('asterisk');self::need(is_array($asterisk),'The ASL3 service account is unavailable.');
        $backup='/var/backups/nodemin/ami-web-'.gmdate('Ymd-His').'-'.bin2hex(random_bytes(4));self::need(mkdir($backup,0700),'Cannot prepare private AMI recovery copies.');$this->write($backup.'/manager.conf',$oldManager,0600,0);$this->write($backup.'/config.json',$oldConfig,0600,0);if($oldInclude!==null)$this->write($backup.'/manager-nodemin.conf',$oldInclude,0600,0);
        try{
            $text="; W5UOK edit 2026-12-29: dedicated localhost-only NodeMin status account.\n[".$user."]\nsecret = ".$secret."\ndeny = 0.0.0.0/0.0.0.0\npermit = 127.0.0.1/255.255.255.255\nread = none\nwrite = none\n";$this->write($include,$text,0640,$asterisk['gid']);
            if(!preg_match('/^\s*#(?:try)?include\s+["<]?manager-nodemin\.conf[">]?\s*$/m',$oldManager)){$this->write($manager,rtrim($oldManager)."\n\n; W5UOK edit 2026-12-29: NodeMin status only.\n#include manager-nodemin.conf\n",$managerStat['mode']&0777,$managerStat['gid']);chown($manager,$managerStat['uid']);}
            self::command(['/usr/sbin/asterisk','-rx','manager reload']);
            $config['ami']=['host'=>'127.0.0.1','port'=>$port,'username'=>$user,'secret'=>$secret];
            if(empty($config['nodes']))$config['nodes']=array_map(fn($number)=>['number'=>$number,'name'=>'Node '.$number],$nodes);
            if(!defined('NODEMIN'))define('NODEMIN',true);require_once __DIR__.'/core.php';require_once __DIR__.'/Asl.php';(new NmAsl($config))->snapshot($nodes[0]);
            $this->write($configPath,self::json($config));unset($secret,$text,$config);return ['ok'=>true,'message'=>'Created a new localhost-only ASL3 AMI connection and verified node '.$nodes[0].'. Credentials remain hidden on the server.'];
        }catch(Throwable $e){$this->write($manager,$oldManager,$managerStat['mode']&0777,$managerStat['gid']);chown($manager,$managerStat['uid']);if($oldInclude===null){if(is_file($include))unlink($include);}else $this->write($include,$oldInclude,0640,$asterisk['gid']);$this->write($configPath,$oldConfig);try{self::command(['/usr/sbin/asterisk','-rx','manager reload']);}catch(Throwable){}throw new RuntimeException('The new ASL3 connection could not be verified. Previous settings were restored.');}
    }
}
if(realpath($_SERVER['SCRIPT_FILENAME']??'')===__FILE__){
    header_remove();umask(0077);
    try{if(!function_exists('posix_geteuid')||posix_geteuid()!==0||count($argv)!==1)throw new RuntimeException('Root CLI invocation without arguments is required.');$raw=stream_get_contents(STDIN,32769);if(strlen($raw)>32768)throw new RuntimeException('Administration request is too large.');$r=json_decode($raw,true,16,JSON_THROW_ON_ERROR);if(!is_array($r))throw new RuntimeException('Invalid request.');$result=(new NmAccountService())->handle($r);echo json_encode($result,JSON_THROW_ON_ERROR)."\n";}
    catch(Throwable $e){echo json_encode(['ok'=>false,'error'=>$e instanceof RuntimeException?$e->getMessage():'Administration update failed.'],JSON_INVALID_UTF8_SUBSTITUTE)."\n";exit(1);}
}
