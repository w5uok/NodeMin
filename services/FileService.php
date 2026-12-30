<?php
// W5UOK edit 2026-12-29: root-side, allowlisted text file operations; no command execution or automatic reloads.
declare(strict_types=1);
namespace NodeMin\Files;
final class Service {
    const MAX=262144;
    // W5UOK edit 2026-12-29: absolute two-hour unlock; heartbeats never extend this deadline.
    const UNLOCK_SECONDS=7200;
    const GROUPS=[
        'asl-main'=>['ASL3 configuration','/etc/asterisk',null],
        'asl-rpt'=>['ASL3 rpt.d includes','/etc/asterisk/rpt.d',null],
        'asl-iax'=>['ASL3 iax.d includes','/etc/asterisk/iax.d',null],
        'asl-manager'=>['ASL3 manager.d includes','/etc/asterisk/manager.d',null],
        'asl-local'=>['ASL3 local configuration','/etc/asterisk/local',null],
        'supermon'=>['Selected Supermon website files','/var/www/html/supermon',['link.php','footer.inc','global.inc','allmon.ini','favorites.ini','controlpanel.ini','privatenodes.txt','supermon.css','style.css']],
        'nodemin-css'=>['NodeMin stylesheet','/var/www/html/nodemin/assets',['nodemin.css']],
    ];
    public function __construct(public string $prefix=''){}
    private static function need(bool $ok,string $message):void{if(!$ok)throw new \RuntimeException($message);}
    public function path(string $s):string{return $this->prefix.$s;}
    public static function regular(string $p):void{for($n=$p;$n!==dirname($n);$n=dirname($n))self::need(!is_link($n),'Linked files and directories are not supported.');}
    private function readJson(string $p):array{self::regular($p);self::need(is_file($p)&&filesize($p)<=262144,'Protected settings unavailable.');$r=json_decode(file_get_contents($p),true,32,JSON_THROW_ON_ERROR);self::need(is_array($r),'Invalid protected settings.');return $r;}
    private static function put(string $p,string $text,int $mode=0600,?array $owner=null):void{
        self::regular($p);$tmp=tempnam(dirname($p),'.nm-file-');self::need($tmp!==false,'Cannot create a temporary file.');
        try{$f=fopen($tmp,'wb');self::need($f!==false,'Cannot open a temporary file.');try{self::need(fwrite($f,$text)===strlen($text),'Incomplete file write.');fflush($f);if(function_exists('fsync'))fsync($f);}finally{fclose($f);}self::need(chmod($tmp,$mode),'Cannot protect the file.');
            if(PHP_OS_FAMILY!=='Windows')self::need(chown($tmp,$owner['uid']??0)&&chgrp($tmp,$owner['gid']??0),'Cannot preserve file ownership.');
            if(PHP_OS_FAMILY==='Windows'&&is_file($p))chmod($p,0600);self::need(rename($tmp,$p),'Cannot commit the file.');
        }finally{if(is_file($tmp))unlink($tmp);}
    }
    private function audit(string $actor,string $operation,string $file,string $result):void{
        $p=$this->path('/var/lib/nodemin/file-editor/audit.jsonl');self::regular($p);if(is_file($p)&&filesize($p)>2097152){if(is_file($p.'.1'))unlink($p.'.1');self::need(rename($p,$p.'.1'),'Audit rotation failed.');}
        self::need(file_put_contents($p,json_encode(['utc'=>gmdate('c'),'actor'=>$actor,'operation'=>$operation,'file'=>$file,'result'=>$result],JSON_THROW_ON_ERROR)."\n",FILE_APPEND)!==false,'File audit unavailable.');chmod($p,0600);
    }
    public function target(string $group,string $name):string{
        self::need(isset(self::GROUPS[$group]),'Choose a listed file location.');self::need(preg_match('/^[A-Za-z0-9_][A-Za-z0-9_.-]{0,119}$/D',$name)===1&&!str_contains($name,'..'),'Invalid filename.');
        [$label,$dir,$allowed]=self::GROUPS[$group];
        self::need($allowed===null?in_array(strtolower(pathinfo($name,PATHINFO_EXTENSION)),['conf','ini','txt'],true):in_array($name,$allowed,true),'That file is outside the editable allowlist.');
        $base=$this->path($dir);self::regular($base);self::need(is_dir($base),'That optional file location is not installed.');$p=$base.'/'.$name;self::regular($p);
        if(file_exists($p)){self::need(is_file($p),'Choose a regular text file.');$stat=stat($p);self::need(($stat['nlink']??0)===1,'Hard-linked files are not supported.');}
        return $p;
    }
    public static function text(string $text):void{self::need(strlen($text)<=self::MAX&&substr_count($text,"\n")<20000&&!preg_match('/[\x00-\x08\x0b\x0c\x0e-\x1f\x7f]/',$text)&&preg_match('//u',$text)===1,'Use a UTF-8 text file no larger than 256 KiB and 20,000 lines.');}
    public function file(string $group,string $name):array{
        $p=$this->target($group,$name);clearstatcache(true,$p);self::need(is_file($p)&&filesize($p)<=self::MAX,'This text file is missing or larger than 256 KiB.');$text=file_get_contents($p);self::need(is_string($text),'Cannot read this file.');self::text($text);
        return ['group'=>$group,'name'=>$name,'path'=>self::GROUPS[$group][1].'/'.$name,'text'=>$text,'etag'=>hash('sha256',$text),'bytes'=>strlen($text),'modified_utc'=>gmdate('c',filemtime($p))];
    }
    private function groups():array{$r=[];foreach(self::GROUPS as$id=>[$label,$dir]){$p=$this->path($dir);try{self::regular($p);$available=is_dir($p);}catch(\Throwable){$available=false;}$r[]=['id'=>$id,'label'=>$label,'path'=>$dir,'available'=>$available];}return $r;}
    private function listing(string $group):array{
        self::need(isset(self::GROUPS[$group]),'Choose a listed file location.');[, $dir,$allowed]=self::GROUPS[$group];$p=$this->path($dir);self::regular($p);self::need(is_dir($p),'That optional file location is not installed.');$files=[];$seen=0;
        foreach(new \FilesystemIterator($p,\FilesystemIterator::SKIP_DOTS)as$f){if(++$seen>4096)break;$name=$f->getFilename();try{$target=$this->target($group,$name);if(!is_file($target))continue;$files[]=['name'=>$name,'bytes'=>$f->getSize(),'editable'=>$f->getSize()<=self::MAX];}catch(\Throwable){continue;}if(count($files)>=300)break;}
        usort($files,fn($a,$b)=>strnatcasecmp($a['name'],$b['name']));return ['files'=>$files,'limited'=>$seen>4096||count($files)>=300];
    }
    private function save(array $r,string $actor):array{
        $group=$r['group']??'';$name=$r['name']??'';$text=$r['text']??null;self::need(is_string($text),'Missing text content.');self::text($text);$p=$this->target($group,$name);$exists=is_file($p);$etag=$r['etag']??null;
        $before=$exists?$this->file($group,$name):null;
        if($exists)self::need(is_string($etag)&&hash_equals($before['etag'],$etag),'File changed since you opened it. Download your draft, then reopen the server file before saving.');
        else{self::need($r['operation']==='upload'&&$etag===null,'That file no longer exists.');self::need(self::GROUPS[$group][2]===null,'Website uploads can replace only listed files that already exist.');}
        $stat=$exists?stat($p):null;$backup=null;
        if($before){
            // Preserve the original file's line endings when the browser textarea normalizes them.
            $old=$before['text'];$normalized=str_replace(["\r\n","\r"],"\n",$text);
            if(str_contains($old,"\r\n")&&!str_contains(str_replace("\r\n",'',$old),"\n"))$text=str_replace("\n","\r\n",$normalized);else $text=$normalized;
            self::text($text);
            $dir=$this->path('/var/backups/nodemin/file-editor');$backup=gmdate('Ymd-His').'-'.bin2hex(random_bytes(6));
            self::put($dir.'/'.$backup.'.before',$before['text']);self::put($dir.'/'.$backup.'.json',json_encode(['actor'=>$actor,'path'=>$before['path'],'sha256'=>$before['etag'],'mode'=>sprintf('%04o',$stat['mode']&0777),'uid'=>$stat['uid'],'gid'=>$stat['gid'],'utc'=>gmdate('c')],JSON_THROW_ON_ERROR));
        }
        $this->audit($actor,$r['operation'],$group.'/'.$name,'requested');
        // A second comparison catches an outside editor changing the file during backup creation.
        clearstatcache(true,$p);if($exists)self::need(is_file($p)&&hash_equals($before['etag'],hash_file('sha256',$p)),'File changed while preparing the save; nothing was overwritten.');else self::need(!file_exists($p),'The filename now exists; reopen it before replacing it.');
        self::put($p,$text,$stat?($stat['mode']&0777):0640,$stat?:['uid'=>0,'gid'=>filegroup(dirname($p))]);$this->audit($actor,$r['operation'],$group.'/'.$name,'saved');
        $this->pruneBackups();return ['file'=>$this->file($group,$name),'backup'=>$backup];
    }
    private function pruneBackups():void{$files=glob($this->path('/var/backups/nodemin/file-editor/*.json'))?:[];rsort($files);foreach(array_slice($files,100)as$p){self::regular($p);$data=substr($p,0,-5).'.before';if(is_file($data))unlink($data);unlink($p);}}
    public function handle(array $r):array{
        $state=$this->path('/var/lib/nodemin/file-editor');self::regular($state.'/lock');self::need(is_dir($state),'Install the File Loader & Editor backend first.');$lock=fopen($state.'/lock','c');self::need($lock!==false&&flock($lock,LOCK_EX),'File service busy.');
        try{return ['ok'=>true,...$this->dispatch($r)];}finally{flock($lock,LOCK_UN);fclose($lock);}
    }
    private function dispatch(array $r):array{
        $actor=$r['actor']??'';$session=$r['session']??'';$op=$r['operation']??'';self::need(is_string($actor)&&preg_match('/^[A-Za-z0-9_-]{3,32}$/D',$actor)===1&&is_string($session)&&preg_match('/^[a-f0-9]{64}$/D',$session)===1,'Invalid editor session.');
        $configPath=$this->path('/etc/nodemin/config.json');$usersPath=$this->path('/etc/nodemin/users.json');foreach([$configPath,$usersPath]as$p){self::regular($p);if(PHP_OS_FAMILY!=='Windows')self::need(fileowner($p)===0&&(fileperms($p)&0022)===0,'Account files must remain protected and root-owned.');}
        $config=$this->readJson($configPath);$users=$this->readJson($usersPath)['users']??[];$user=$users[$actor]??null;self::need(is_array($user)&&in_array($actor,$config['user_admin_users']??[],true),'NodeMin administrator access is required.');
        self::need(is_string($user['version']??null)&&is_string($r['actor_version']??null)&&hash_equals($user['version'],$r['actor_version']),'Your account changed. Sign in again.');
        $grantPath=$this->path('/var/lib/nodemin/file-editor/grants/').hash('sha256',$actor."\0".$session).'.json';self::regular($grantPath);
        if($op==='lock'){if(is_file($grantPath))unlink($grantPath);return [];}
        if($op==='unlock'){
            $ratePath=$this->path('/var/lib/nodemin/file-editor/rate.json');$rates=is_file($ratePath)?$this->readJson($ratePath):[];$rate=$rates[$actor]??['since'=>time(),'count'=>0];if(time()-$rate['since']>=900)$rate=['since'=>time(),'count'=>0];
            self::need($rate['count']<5,'Too many incorrect passwords. Try again in 15 minutes.');$password=$r['password']??'';
            if(!is_string($password)||strlen($password)>72||!password_verify($password,$user['hash']??'')){$rate['count']++;$rates[$actor]=$rate;self::put($ratePath,json_encode($rates,JSON_THROW_ON_ERROR));$this->audit($actor,'unlock','','password-rejected');throw new \RuntimeException('Incorrect NodeMin password.');}
            unset($rates[$actor]);self::put($ratePath,json_encode($rates,JSON_THROW_ON_ERROR));$token=bin2hex(random_bytes(32));$expires=time()+self::UNLOCK_SECONDS;
            self::put($grantPath,json_encode(['hash'=>hash('sha256',$token),'expires'=>$expires,'version'=>$user['version']],JSON_THROW_ON_ERROR));$this->audit($actor,'unlock','','accepted');
            return ['grant'=>$token,'expires'=>$expires,'remaining_seconds'=>self::UNLOCK_SECONDS,'groups'=>$this->groups()];
        }
        $g=is_file($grantPath)?$this->readJson($grantPath):[];$token=$r['grant']??'';
        self::need(is_string($token)&&strlen($token)===64&&($g['expires']??0)>time()&&hash_equals($g['hash']??'',hash('sha256',$token))&&($g['version']??null)===$user['version'],'Editor unlock expired. Unlock again to continue.');
        if($op==='heartbeat')return ['expires'=>$g['expires'],'remaining_seconds'=>max(0,$g['expires']-time())];
        foreach(['group','name']as$key)if(isset($r[$key]))self::need(is_string($r[$key]),'Invalid file selection.');
        if($op==='list')return $this->listing($r['group']??'');
        if($op==='read'){$file=$this->file($r['group']??'',$r['name']??'');$this->audit($actor,'read',$file['group'].'/'.$file['name'],'opened');return ['file'=>$file];}
        if(in_array($op,['save','upload'],true))return $this->save($r,$actor);
        throw new \RuntimeException('Unknown file operation.');
    }
}
