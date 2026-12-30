<?php
// W5UOK edit 2026-12-29: bounded ASL3 operator service; no arbitrary CLI or shell commands.
declare(strict_types=1);
if(PHP_SAPI!=='cli'&&!defined('NODEMIN')){http_response_code(404);exit;}
require_once __DIR__.'/SessionPolicy.php';
final class NmNodeControlService {
    public function __construct(public string $prefix=''){}
    private static function need(bool $ok,string $message):void{if(!$ok)throw new RuntimeException($message);}
    public static function controls():array{return [
        'stats'=>['Node statistics','rpt stats %node%',false], 'links'=>['Link statistics','rpt lstats %node%',false],
        'version'=>['Asterisk version','core show version',false], 'uptime'=>['Asterisk uptime','core show uptime',false],
        'channels'=>['IAX channels','iax2 show channels',false], 'netstats'=>['IAX network statistics','iax2 show netstats',false],
        'peers'=>['IAX peers','iax2 show peers',false], 'registry'=>['IAX registrations','iax2 show registry',false],
        'rpt-channels'=>['RPT channels','rpt show channels %node%',false],
        'say-links'=>['Announce link status','rpt cmd %node% ilink 5 xxx',true], 'say-full'=>['Announce full link status','rpt cmd %node% ilink 15 xxx',true],
        'id-local'=>['Force ID locally','rpt cmd %node% status 11 xxx',true], 'id-global'=>['Force ID globally','rpt cmd %node% status 1 xxx',true],
        'time-local'=>['Say time locally','rpt cmd %node% status 12 xxx',true], 'time-global'=>['Say time globally','rpt cmd %node% status 2 xxx',true],
        'system-enable'=>['Enable repeater','rpt cmd %node% cop 2 xxx',true], 'system-disable'=>['Disable repeater','rpt cmd %node% cop 3 xxx',true],
        'incoming-enable'=>['Allow incoming links','rpt cmd %node% cop 50 xxx',true], 'incoming-disable'=>['Disable incoming links','rpt cmd %node% cop 49 xxx',true],
        'linking-enable'=>['Enable linking','rpt cmd %node% cop 11 xxx',true], 'linking-disable'=>['Disable linking','rpt cmd %node% cop 12 xxx',true],
        'telemetry-enable'=>['Enable local telemetry','rpt cmd %node% cop 33 xxx',true], 'telemetry-disable'=>['Disable local telemetry','rpt cmd %node% cop 34 xxx',true],
        'telemetry-demand'=>['Local telemetry on demand','rpt cmd %node% cop 35 xxx',true],
        'autopatch-enable'=>['Enable autopatch','rpt cmd %node% cop 9 xxx',true], 'autopatch-disable'=>['Disable autopatch','rpt cmd %node% cop 10 xxx',true],
        'functions-enable'=>['Enable user functions','rpt cmd %node% cop 17 xxx',true], 'functions-disable'=>['Disable user functions','rpt cmd %node% cop 18 xxx',true]
    ];}
    public static function plan(array $r,array $config):array{
        $node=$r['node']??'';self::need(is_string($node)&&preg_match('/^[0-9]{3,10}$/D',$node)===1,'Select a configured local node.');
        $found=false;foreach($config['nodes']??[]as$n)if((string)($n['number']??'')===$node)$found=true;self::need($found,'Local node is not configured.');
        $action=$r['operation']??'';$target=$r['target']??'';$permanent=($r['permanent']??'')==='1';
        if(in_array($action,['connect','disconnect','monitor','local-monitor'],true)){
            self::need(is_string($target)&&preg_match('/^[0-9]{3,10}$/D',$target)===1&&$target!==$node,'Enter a remote node number different from the local node.');
            $code=['connect'=>$permanent?13:3,'disconnect'=>$permanent?11:1,'monitor'=>$permanent?12:2,'local-monitor'=>$permanent?18:8][$action];
            return ['command'=>"rpt cmd $node ilink $code $target",'mutates'=>true,'label'=>$action.($permanent?' (permanent)':'').' '.$target];
        }
        if($action==='dtmf'){$digits=$r['digits']??'';self::need(is_string($digits)&&preg_match('/^[0-9A-D*#]{1,64}$/D',$digits)===1,'DTMF accepts 1-64 digits, A-D, * and #.');return ['command'=>"rpt fun $node $digits",'mutates'=>true,'label'=>'DTMF'];}
        self::need($action==='control','Unknown node operation.');$key=$r['control']??'';$entry=is_string($key)?(self::controls()[$key]??null):null;self::need(is_array($entry),'Select a listed control.');
        return ['command'=>str_replace('%node%',$node,$entry[1]),'mutates'=>$entry[2],'label'=>$entry[0]];
    }
    private function path(string $suffix):string{return $this->prefix.$suffix;}
    private static function regular(string $path):void{for($p=$path;$p!==dirname($p);$p=dirname($p))self::need(!is_link($p),'Linked control storage is not allowed.');}
    private function read(string $path,int $limit=131072):array{self::regular($path);$f=fopen($path,'rb');self::need($f!==false,'Control storage unavailable.');try{$s=stream_get_contents($f,$limit+1);}finally{fclose($f);}self::need(is_string($s)&&strlen($s)<=$limit,'Control storage exceeded its limit.');$a=json_decode($s,true,32,JSON_THROW_ON_ERROR);self::need(is_array($a),'Invalid control storage.');return $a;}
    private function write(string $path,array $data,int $mode=0600):void{$this->writeText($path,json_encode($data,JSON_THROW_ON_ERROR|JSON_PRETTY_PRINT)."\n",$mode);}
    private function writeText(string $path,string $s,int $mode=0600):void{self::regular($path);$t=tempnam(dirname($path),'.nm-control-');self::need($t!==false,'Cannot prepare control storage.');try{self::need(strlen($s)<=262144,'Control storage exceeded its limit.');self::need(file_put_contents($t,$s)===strlen($s)&&chmod($t,$mode),'Cannot save controls.');if(PHP_OS_FAMILY!=='Windows')self::need(chown($t,0)&&chgrp($t,$mode===0640?posix_getpwnam('www-data')['gid']:0),'Cannot protect controls.');self::need(rename($t,$path),'Cannot commit controls.');}finally{if(is_file($t))unlink($t);}}
    // W5UOK edit 2026-12-29: Supermon-style favorites.ini with shared/general and local-node sections.
    public static function favoriteRow(string $number,string $label,string $mode='connect',bool $permanent=false):array{
        $label=trim($label);self::need(preg_match('/^[0-9]{3,10}$/D',$number)===1,'Enter a numeric favorite node.');
        self::need(strlen($label)>=1&&strlen($label)<=100&&preg_match('//u',$label)===1&&!preg_match('/[\x00-\x1f\x7f]/',$label),'Use a favorite name of 1-100 UTF-8 bytes.');
        self::need(in_array($mode,['connect','monitor','local-monitor'],true),'Select a listed favorite connection mode.');
        return ['number'=>$number,'label'=>$label,'mode'=>$mode,'permanent'=>$permanent];
    }
    public static function parseFavorites(string $raw):array{
        self::need(strlen($raw)<=262144,'Favorites storage exceeded its limit.');$ini=@parse_ini_string($raw,true,INI_SCANNER_RAW);self::need(is_array($ini)&&count($ini)<=129,'Invalid favorites INI.');$out=[];
        $modes=[2=>['monitor',false],3=>['connect',false],8=>['local-monitor',false],12=>['monitor',true],13=>['connect',true],18=>['local-monitor',true]];
        foreach($ini as$scope=>$section){$scope=(string)$scope;self::need(($scope==='general'||preg_match('/^[0-9]{3,10}$/D',$scope)===1)&&is_array($section),'Invalid favorites section.');
            $labels=$section['label']??[];$commands=$section['cmd']??[];self::need(is_array($labels)&&is_array($commands)&&count($labels)===count($commands)&&count($labels)<=65,'Invalid favorites list.');$out[$scope]=[];
            foreach($labels as$i=>$label){$cmd=$commands[$i]??null;self::need(is_string($label)&&is_string($cmd),'Invalid favorite entry.');if(trim($cmd)==='')continue;
                self::need(preg_match('/^rpt cmd %node% ilink (2|3|8|12|13|18) ([0-9]{3,10})$/D',trim($cmd),$match)===1,'Favorites accept only Connect, Monitor or Local Monitor link commands.');
                $label=preg_replace_callback('/\\\\(["\\\\])/',static fn($m)=>$m[1],$label);[$mode,$permanent]=$modes[(int)$match[1]];$row=self::favoriteRow($match[2],$label,$mode,$permanent);self::need(!isset($out[$scope][$row['number']]),'Duplicate favorite node in the same section.');$out[$scope][$row['number']]=$row;
            }self::need(count($out[$scope])<=64,'Use at most 64 favorites per section.');
        }return$out;
    }
    public static function favoriteData(string $directory):array{
        $path=$directory.'/favorites.ini';self::regular($path);
        if(is_file($path)){$raw=file_get_contents($path,false,null,0,262145);self::need(is_string($raw),'Cannot read favorites.');return self::parseFavorites($raw);}
        // Preserve earlier NodeMin JSON favorites; the first save migrates them and retains the original file.
        $legacy=$directory.'/node-favorites.json';self::regular($legacy);if(!is_file($legacy))return [];$raw=file_get_contents($legacy,false,null,0,262145);self::need(is_string($raw)&&strlen($raw)<=262144,'Favorites storage exceeded its limit.');$old=json_decode($raw,true,16,JSON_THROW_ON_ERROR);self::need(is_array($old)&&count($old)<=128,'Invalid favorites storage.');$out=[];
        foreach($old as$scope=>$list){self::need(preg_match('/^[0-9]{3,10}$/D',(string)$scope)===1&&is_array($list)&&count($list)<=64,'Invalid legacy favorites.');$out[$scope]=[];foreach($list as$number=>$label){self::need(is_string($label),'Invalid favorite name.');$out[$scope][$number]=self::favoriteRow((string)$number,$label);}}return$out;
    }
    public static function favoritesIni(array $data):string{
        self::need(count($data)<=129,'Too many favorite sections.');$out="; W5UOK edit 2026-12-29: NodeMin favorites. Shared entries use [general].\n; %node% is replaced with the selected local node. Save through NodeMin > Favorites.\n";
        $data=['general'=>$data['general']??[]]+$data;foreach($data as$scope=>$rows){self::need(($scope==='general'||preg_match('/^[0-9]{3,10}$/D',(string)$scope)===1)&&is_array($rows)&&count($rows)<=64,'Invalid favorites section.');$out.="\n[$scope]\n";
            foreach($rows as$r){$r=self::favoriteRow($r['number'],$r['label'],$r['mode'],$r['permanent']);$label=str_replace(['\\','"'],['\\\\','\\"'],$r['label']);$code=['connect'=>$r['permanent']?13:3,'monitor'=>$r['permanent']?12:2,'local-monitor'=>$r['permanent']?18:8][$r['mode']];$out.='label[] = "'.$label."\"\n".'cmd[] = "rpt cmd %node% ilink '.$code.' '.$r['number']."\"\n";}
        }self::need(strlen($out)<=262144,'Favorites storage exceeded its limit.');return$out;
    }
    private function audit(string $actor,string $node,string $operation,string $result):void{$p=$this->path('/var/lib/nodemin/install/node-commands.jsonl');self::regular($p);if(is_file($p)&&filesize($p)>1048576){self::regular($p.'.1');if(is_file($p.'.1'))unlink($p.'.1');self::need(rename($p,$p.'.1'),'Cannot rotate command audit.');}$s=json_encode(['utc'=>gmdate('c'),'actor'=>$actor,'node'=>$node,'operation'=>$operation,'result'=>$result],JSON_THROW_ON_ERROR)."\n";self::need(file_put_contents($p,$s,FILE_APPEND)===strlen($s)&&chmod($p,0600),'Command audit unavailable.');}
    // W5UOK edit 2026-12-29: parse scalar PHP session records without unserializing objects or executing session contents.
    // W5UOK edit 2026-12-29: bounded primitive/array parser accepts editor page metadata without deserializing objects.
    public static function sessionValues(string $raw):array{
        self::need(strlen($raw)<=16384,'NodeMin session exceeded its limit.');$out=[];$pos=0;$end=strlen($raw);$budget=1024;
        $value=function(int $depth=0)use(&$value,&$pos,$raw,&$budget):mixed{
            self::need($depth<=8&&--$budget>=0,'NodeMin session exceeded its nesting or value limit.');
            if(preg_match('/\\Gs:([0-9]{1,5}):"/',$raw,$m,0,$pos)===1){$pos+=strlen($m[0]);$length=(int)$m[1];self::need($length<=16384&&substr($raw,$pos+$length,2)==='";','Invalid NodeMin session string.');$result=substr($raw,$pos,$length);$pos+=$length+2;return $result;}
            if(preg_match('/\\Gi:(-?[0-9]{1,12});/',$raw,$m,0,$pos)===1){$pos+=strlen($m[0]);return(int)$m[1];}
            if(preg_match('/\\Gb:([01]);/',$raw,$m,0,$pos)===1){$pos+=strlen($m[0]);return$m[1]==='1';}
            if(substr($raw,$pos,2)==='N;'){$pos+=2;return null;}
            if(preg_match('/\\Ga:([0-9]{1,3}):\\{/',$raw,$m,0,$pos)===1){$count=(int)$m[1];self::need($count<=256,'NodeMin session array exceeded its limit.');$pos+=strlen($m[0]);$result=[];for($i=0;$i<$count;$i++){$key=$value($depth+1);self::need(is_int($key)||is_string($key),'Invalid NodeMin session array key.');self::need(!array_key_exists($key,$result),'Duplicate NodeMin session array key.');$result[$key]=$value($depth+1);}self::need(substr($raw,$pos,1)==='}','Invalid NodeMin session array.');$pos++;return$result;}
            throw new RuntimeException('Unsupported NodeMin session value. Sign in again.');
        };
        while($pos<$end){self::need(preg_match('/\\G([A-Za-z_][A-Za-z0-9_]{0,63})\\|/',$raw,$m,0,$pos)===1,'Invalid NodeMin session format.');$name=$m[1];self::need(!array_key_exists($name,$out),'Duplicate NodeMin session field.');$pos+=strlen($m[0]);$out[$name]=$value();}return$out;
    }
    private function loginSession(string $id):array{
        self::need(preg_match('/^[A-Za-z0-9,-]{16,128}$/D',$id)===1,'Sign in to NodeMin again.');$path=$this->path('/var/lib/nodemin/web/sessions/sess_'.$id);self::regular($path);
        self::need(is_file($path),'Sign in to NodeMin again.');if($this->prefix===''&&PHP_OS_FAMILY!=='Windows')self::need(fileowner($path)===(posix_getpwnam('www-data')['uid']??-1),'Invalid NodeMin session ownership.');
        $f=@fopen($path,'rb');self::need($f!==false,'Sign in to NodeMin again.');try{self::need(flock($f,LOCK_SH|LOCK_NB),'NodeMin session is busy. Try again.');$raw=stream_get_contents($f,16385);flock($f,LOCK_UN);}finally{fclose($f);}self::need(is_string($raw),'Cannot read NodeMin session.');return self::sessionValues($raw);
    }
    // W5UOK edit 2026-12-29: fixed read-only LsNodes reports, shared across viewers for fifteen seconds.
    public static function lsnodesCommands(string $node,array $config):array{
        self::plan(['node'=>$node,'operation'=>'control','control'=>'stats'],$config);
        return ['nodes'=>'rpt nodes '.$node,'stats'=>'rpt stats '.$node,'links'=>'rpt lstats '.$node,'registrations'=>'rpt show registrations','iax_registry'=>'iax2 show registry'];
    }
    private function lsnodesReport(string $node,array $config):array{
        $commands=self::lsnodesCommands($node,$config);$path=$this->path('/var/lib/nodemin/install/lsnodes-'.$node.'.json');self::regular($path);$mtime=@filemtime($path);
        if($mtime!==false&&time()-$mtime>=0&&time()-$mtime<15){$cached=$this->read($path,131072);if(($cached['node']??'')===$node&&is_array($cached['reports']??null))return [...$cached,'cached'=>true];}
        $reports=[];$deadline=microtime(true)+7;
        foreach($commands as$key=>$command){try{$left=$deadline-microtime(true);self::need($left>.1,'LsNodes refresh time limit reached.');$reports[$key]=['ok'=>true,'output'=>$this->run($command,min(1.3,$left),8192)];}catch(RuntimeException $e){$reports[$key]=['ok'=>false,'error'=>$e->getMessage()];}}
        $result=['ok'=>true,'node'=>$node,'sampled_utc'=>gmdate('c'),'reports'=>$reports,'cached'=>false];$this->write($path,$result);return$result;
    }
    public function handle(array $r):array{
        foreach($r as$k=>$v)self::need(is_string($k)&&is_string($v),'Invalid control request.');$actor=$r['actor']??'';self::need(preg_match('/^[A-Za-z0-9_-]{3,32}$/D',$actor)===1,'Invalid operator.');
        $state=$this->path('/var/lib/nodemin/install');$lockPath=$state.'/radio.lock';self::regular($lockPath);$lock=fopen($lockPath,'c');self::need($lock!==false,'Control storage unavailable.');if(!flock($lock,LOCK_EX|LOCK_NB)){fclose($lock);throw new RuntimeException('Another node request is running. Try again.');}
        try{
            $configPath=$this->path('/etc/nodemin/config.json');$usersPath=$this->path('/etc/nodemin/users.json');foreach([$configPath,$usersPath]as$p)if(PHP_OS_FAMILY!=='Windows')self::need(fileowner($p)===0,'Operator configuration must be root-owned.');
            $config=$this->read($configPath,262144);$users=$this->read($usersPath)['users']??[];$entry=$users[$actor]??null;
            self::need(is_array($entry)&&is_string($entry['version']??null),'NodeMin account no longer exists.');
            $session=$this->loginSession($r['session_id']??'');$now=time();
            self::need(($session['user']??null)===$actor&&is_string($session['version']??null)&&hash_equals($entry['version'],$session['version'])&&hash_equals($entry['version'],$r['actor_version']??'')&&is_int($session['active']??null)&&$session['active']<=$now+60&&$now-$session['active']<NmSessionPolicy::IDLE_SECONDS,'Sign in to NodeMin again.');
            if(($r['operation']??'')==='host-info'){self::need($this->prefix==='','Live host information is disabled in test fixtures.');require_once __DIR__.'/Station.php';return ['ok'=>true,'ports'=>NmStation::ports($config)];}
            if(($r['operation']??'')==='lsnodes-report')return $this->lsnodesReport($r['node']??'',$config);
            $tokenPath=$state.'/radio-sessions.json';$tokens=is_file($tokenPath)?$this->read($tokenPath,262144):[];foreach($tokens as$key=>$record)if(($record['expires']??0)<=$now)unset($tokens[$key]);
            $key=hash('sha256',$r['session_id']);self::need(isset($tokens[$key])||count($tokens)<64,'Too many active node sessions. Try again later.');
            $t=$tokens[$key]??['ids'=>[],'times'=>[]];$t['expires']=$session['active']+NmSessionPolicy::IDLE_SECONDS;$tokens[$key]=$t;
            $node=$r['node']??'';$operation=$r['operation']??'';
            if(in_array($operation,['favorite-save','favorite-delete'],true)){
                self::plan(['operation'=>'connect','node'=>$node,'target'=>$r['target']??''],$config);$p=$this->path('/etc/nodemin/favorites.ini');$f=self::favoriteData($this->path('/etc/nodemin'));$scope=$r['scope']??'local';self::need(in_array($scope,['general','local'],true),'Select All local nodes or This local node.');$scope=$scope==='general'?'general':$node;$list=$f[$scope]??[];$target=$r['target'];
                if($operation==='favorite-save'){self::need(isset($list[$target])||count($list)<64,'Use at most 64 favorites per section.');$list[$target]=self::favoriteRow($target,$r['label']??'',$r['favorite_mode']??'connect',($r['permanent']??'')==='1');}else unset($list[$target]);
                $times=array_values(array_filter($t['times'],fn($v)=>$now-$v<60));self::need(count($times)<20,'Node request limit reached. Wait one minute.');$times[]=$now;$tokens[$key]['times']=$times;$this->write($tokenPath,$tokens);
                $f[$scope]=$list;$this->audit($actor,$node,$operation,'requested');$this->writeText($p,self::favoritesIni($f),0640);return ['ok'=>true,'message'=>'Favorites saved to this server.'];
            }
            $plan=self::plan($r,$config);
            $id=$r['request_id']??'';self::need(preg_match('/^[a-f0-9]{32}$/D',$id)===1,'Invalid command request identifier.');
            if(in_array($id,$t['ids'],true))return ['ok'=>true,'message'=>'This request was already submitted. Refresh status to verify the result.'];
            $times=array_values(array_filter($t['times'],fn($v)=>$now-$v<60));self::need(count($times)<20,'Node request limit reached. Wait one minute.');$times[]=$now;$tokens[$key]['times']=$times;$tokens[$key]['ids']=array_slice([...$t['ids'],$id],-32);$this->write($tokenPath,$tokens);
            $this->audit($actor,$node,$plan['label'],'requested');
            try{$output=$this->run($plan['command']);$this->audit($actor,$node,$plan['label'],'cli-completed');return ['ok'=>true,'message'=>$plan['mutates']?'Command submitted to ASL3. Refresh node status to verify the result.':'ASL3 report received.','output'=>$output];}
            catch(Throwable $e){$this->audit($actor,$node,$plan['label'],'failed-or-unconfirmed');throw $e;}
        }finally{flock($lock,LOCK_UN);fclose($lock);}
    }
    private function run(string $command,float $seconds=6,int $maximumBytes=49152):string{
        self::need($this->prefix==='','Live commands are disabled in test fixtures.');
        $p=proc_open(['/usr/sbin/asterisk','-rx',$command],[0=>['file','/dev/null','r'],1=>['pipe','w'],2=>['redirect',1]],$pipes);self::need(is_resource($p),'ASL3 command service unavailable.');$out='';$code=-1;$done=false;
        try{stream_set_blocking($pipes[1],false);$end=microtime(true)+$seconds;while(true){$out.=(string)stream_get_contents($pipes[1],8192);self::need(strlen($out)<=$maximumBytes,'ASL3 report exceeded its limit.');$s=proc_get_status($p);if(!$s['running']){if($s['exitcode']>=0)$code=$s['exitcode'];if(feof($pipes[1])){$done=true;break;}}self::need(microtime(true)<$end,'ASL3 did not confirm completion. Check node status before trying again.');usleep(10000);}}
        finally{if(!$done)proc_terminate($p);fclose($pipes[1]);$closed=proc_close($p);}
        self::need(($code>=0?$code:$closed)===0&&!preg_match('/No such command|Unable to connect|Usage:|No such node|not found|does not exist/i',$out),'ASL3 rejected the command or is unavailable.');
        // Never return an AMI secret accidentally printed by a local configuration variable.
        $out=preg_replace('/^.*(?:secret|password|passwd|token|authkey)\s*[:=].*$/mi','[private setting redacted]',$out);return trim($out);
    }
}
if(realpath($_SERVER['SCRIPT_FILENAME']??'')===__FILE__){umask(0077);try{if(!function_exists('posix_geteuid')||posix_geteuid()!==0||count($argv)!==1)throw new RuntimeException('Root CLI invocation without arguments is required.');$raw=stream_get_contents(STDIN,8193);if(strlen($raw)>8192)throw new RuntimeException('Request too large.');$r=json_decode($raw,true,16,JSON_THROW_ON_ERROR);if(!is_array($r))throw new RuntimeException('Invalid request.');echo json_encode((new NmNodeControlService())->handle($r),JSON_THROW_ON_ERROR)."\n";}catch(Throwable $e){echo json_encode(['ok'=>false,'error'=>$e instanceof RuntimeException?$e->getMessage():'Node operation failed.'],JSON_INVALID_UTF8_SUBSTITUTE)."\n";exit(1);}}
