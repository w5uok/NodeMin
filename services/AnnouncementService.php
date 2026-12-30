<?php
// W5UOK edit 2026-12-30: original NodeMin announcement storage, playback and numeric scheduler.
declare(strict_types=1);
namespace NodeMin\Voice;
final class Service {
    const DIR='/var/lib/nodemin/announcements';
    public function __construct(public string $prefix='',private mixed $runner=null){}
    private function at(string $p):string{return $this->prefix.$p;}
    private static function need(bool $ok,string $why):void{if(!$ok)throw new \RuntimeException($why);}
    public static function regular(string $p):void{for($n=$p;$n!==dirname($n);$n=dirname($n))self::need(!is_link($n),'Linked announcement paths are not supported.');}
    private function json(string $p):array{self::regular($p);self::need(is_file($p)&&filesize($p)<=262144,'Protected announcement settings unavailable.');$d=json_decode(file_get_contents($p),true,32,JSON_THROW_ON_ERROR);self::need(is_array($d),'Invalid announcement settings.');return $d;}
    private function put(string $p,array $d):void{self::regular($p);$t=tempnam(dirname($p),'.voice-');self::need($t!==false,'Cannot create announcement state.');try{$s=json_encode($d,JSON_THROW_ON_ERROR|JSON_PRETTY_PRINT)."\n";self::need(file_put_contents($t,$s)===strlen($s)&&chmod($t,0600)&&rename($t,$p),'Cannot save announcement state.');}finally{if(is_file($t))unlink($t);}}
    private function config():array{return $this->json($this->at('/etc/nodemin/config.json'));}
    private function authorize(array $r):string{
        $actor=$r['actor']??null;self::need(is_string($actor)&&preg_match('/^[A-Za-z0-9_-]{3,32}$/D',$actor)===1,'Invalid announcement account.');
        foreach(['/etc/nodemin/config.json','/etc/nodemin/users.json']as$p){$p=$this->at($p);self::regular($p);if(PHP_OS_FAMILY!=='Windows')self::need(fileowner($p)===0&&(fileperms($p)&0022)===0,'Account files must be root-owned and protected.');}
        $c=$this->config();$u=$this->json($this->at('/etc/nodemin/users.json'))['users'][$actor]??null;
        self::need(is_array($u)&&in_array($actor,$c['announcement_manager_users']??[],true)&&is_string($r['actor_version']??null)&&hash_equals($u['version']??'',$r['actor_version']),'Sign in again with an authorized NodeMin account.');return $actor;
    }
    public static function name(mixed $v):string{self::need(is_string($v)&&preg_match('/^[A-Za-z0-9_-][A-Za-z0-9_.-]{0,100}$/D',$v)===1&&!str_contains($v,'..'),'Invalid announcement name.');return $v;}
    public static function fields(array $r):array{
        $spec=[];foreach(['min'=>[0,59],'hour'=>[0,23],'dom'=>[1,31],'month'=>[1,12],'dow'=>[0,7]]as$key=>[$lo,$hi]){
            $v=$r[$key]??'*';self::need(is_string($v)&&strlen($v)<=64&&preg_match('~^(?:\*|\d{1,2}(?:-\d{1,2})?)(?:/\d{1,2})?(?:,(?:\*|\d{1,2}(?:-\d{1,2})?)(?:/\d{1,2})?)*$~D',$v)===1,'Use numeric cron fields: *, numbers, ranges, lists or steps.');
            foreach(explode(',',$v)as$item){$step=explode('/',$item);self::need(count($step)===1||((int)$step[1]>=1&&(int)$step[1]<=$hi+1),'Invalid schedule step.');if($step[0]!=='*'){$a=explode('-',$step[0]);self::need((int)$a[0]>=$lo&&(int)$a[0]<=$hi&&(count($a)===1||((int)$a[1]>=(int)$a[0]&&(int)$a[1]<=$hi)),'Schedule number is out of range.');}}
            $spec[$key]=$v;
        }
        $week=$r['week']??'';self::need(is_string($week)&&in_array($week,['','1','2','3','4','5'],true),'Choose a week from first to fifth.');$spec['week']=$week;return $spec;
    }
    private static function matches(string $field,int $value,int $hi,bool $sunday=false):bool{
        foreach(explode(',',$field)as$item){$a=explode('/',$item);$step=(int)($a[1]??1);$range=$a[0]==='*'?[($hi===31||$hi===12)?1:0,$hi]:array_map('intval',explode('-',$a[0]));$lo=$range[0];$end=$range[1]??(isset($a[1])?$hi:$lo);foreach($sunday&&$value===0?[0,7]:[$value]as$n)if($n>=$lo&&$n<=$end&&($n-$lo)%$step===0)return true;}return false;
    }
    public static function due(array $s,\DateTimeImmutable $time):bool{
        $s=self::fields($s);foreach(['min'=>['i',59],'hour'=>['G',23],'month'=>['n',12]]as$k=>[$f,$max])if(!self::matches($s[$k],(int)$time->format($f),$max))return false;
        $dom=self::matches($s['dom'],(int)$time->format('j'),31);$dow=self::matches($s['dow'],(int)$time->format('w'),7,true);
        // Standard cron: restricted day-of-month and day-of-week are alternatives.
        $day=!str_starts_with($s['dom'],'*')&&!str_starts_with($s['dow'],'*')?($dom||$dow):($dom&&$dow);
        return $day&&($s['week']===''||(int)ceil((int)$time->format('j')/7)===(int)$s['week']);
    }
    private function nodes():array{$nodes=[];foreach($this->config()['nodes']??[]as$n)if(is_array($n)&&preg_match('/^[0-9]{3,10}$/D',(string)($n['number']??'')))$nodes[]=(string)$n['number'];return $nodes;}
    private function scope(array $r):array{$node=$r['node']??'';$scope=$r['scope']??'local';self::need(is_string($node)&&in_array($node,$this->nodes(),true),'Choose a configured NodeMin node.');self::need(in_array($scope,['local','global'],true),'Choose local or global playback.');return [$node,$scope];}
    private function audio(string $name):string{$p=$this->at(self::DIR.'/audio/'.self::name($name).'.ul');self::regular($p);self::need(is_file($p)&&filesize($p)>0&&filesize($p)<=8388608,'That installed announcement is unavailable.');return $p;}
    private function snapshot(string $name):string{
        self::need(preg_match('/^\.nodemin-radio-[a-f0-9]{64}\.ul$/D',$name)===1,'Invalid prepared radio audio.');$p=$this->at('/mp3/'.$name);self::regular($p);$a=@lstat($p);self::need($a&&($a['mode']&0170000)===0100000&&$a['nlink']===1&&$a['size']>0&&$a['size']<=8388608,'Prepared audio is unavailable.');
        $h=fopen($p,'rb');self::need($h!==false,'Cannot open prepared audio.');try{$b=fstat($h);self::need($b['ino']===$a['ino']&&$b['dev']===$a['dev'],'Prepared audio changed.');$bytes=stream_get_contents($h,8388609);self::need(strlen($bytes)===$a['size'],'Prepared audio changed.');return $bytes;}finally{fclose($h);}
    }
    private function saveAudio(string $name,string $bytes):void{
        $p=$this->at(self::DIR.'/audio/'.self::name($name).'.ul');self::regular($p);self::need(!file_exists($p),'That installed announcement name exists. Choose a new source filename.');$f=fopen($p,'xb');self::need($f!==false,'Cannot install announcement.');try{self::need(fwrite($f,$bytes)===strlen($bytes)&&chmod($p,0644),'Cannot save installed audio.');}catch(\Throwable $e){unlink($p);throw $e;}finally{fclose($f);}
    }
    private function command(array $args,int $seconds=8):string{
        if($this->runner)return ($this->runner)($args);
        $p=proc_open($args,[0=>['file','/dev/null','r'],1=>['pipe','w'],2=>['redirect',1]],$pipes);self::need(is_resource($p),'Cannot start Asterisk request.');$out='';$code=-1;$done=false;stream_set_blocking($pipes[1],false);$end=microtime(true)+$seconds;
        try{while(true){$out.=(string)stream_get_contents($pipes[1],16384);self::need(strlen($out)<=32768,'Asterisk response too large.');$st=proc_get_status($p);if(!$st['running']){$code=$st['exitcode'];$done=true;break;}self::need(microtime(true)<$end,'Asterisk request timed out.');usleep(25000);}$out.=(string)stream_get_contents($pipes[1],16384);}finally{if(!$done)proc_terminate($p);fclose($pipes[1]);$closed=proc_close($p);}self::need(($code>=0?$code:$closed)===0&&!preg_match('/no such command|unable|failed|error|usage:/i',$out),'Asterisk did not accept the request.');return $out;
    }
    private function play(string $node,string $scope,string $path,bool $polite=false):void{
        self::need($this->prefix===''||$this->runner!==null,'Fixture playback is disabled.');
        if($polite){$s=$this->command(['/usr/sbin/asterisk','-rx','rpt show variables '.$node]);self::need(preg_match('/RPT_RXKEYED\s*=\s*([01])\b/',$s,$m)===1&&$m[1]==='0','Node busy or idle state unavailable; scheduled playback skipped.');if(preg_match('/RPT_TXKEYED\s*=\s*1\b/',$s))throw new \RuntimeException('Node transmitting; scheduled playback skipped.');}
        self::need(preg_match('~^/var/lib/nodemin/announcements/audio/[A-Za-z0-9_.-]+\.ul$~D',$path)===1&&!str_contains($path,'..'),'Invalid installed playback path.');
        $this->command(['/usr/sbin/asterisk','-rx','rpt '.($scope==='global'?'playback':'localplay').' '.$node.' '.substr($path,0,-3)]);
    }
    private function prunePreviews():void{$files=glob($this->at(self::DIR.'/audio/preview-*.ul'))?:[];usort($files,fn($a,$b)=>filemtime($b)<=>filemtime($a));foreach($files as$i=>$p){self::regular($p);if($i>=15||filemtime($p)<time()-86400)unlink($p);}}
    private function state():array{$p=$this->at(self::DIR.'/schedules.json');$s=is_file($p)?$this->json($p):['schema'=>1,'jobs'=>[]];self::need(($s['schema']??null)===1&&is_array($s['jobs']??null)&&count($s['jobs'])<=100,'Invalid schedule store.');return $s;}
    private function zone():string{$p=$this->at('/etc/timezone');$name=is_file($p)?trim(file_get_contents($p)):'';if($name===''&&$this->prefix===''){$real=realpath('/etc/localtime');if($real&&str_contains($real,'/zoneinfo/'))$name=explode('/zoneinfo/',$real,2)[1];}return in_array($name,\DateTimeZone::listIdentifiers(),true)?$name:'UTC';}
    private function log(string $actor,string $op,string $result):void{$p=$this->at(self::DIR.'/audit.jsonl');self::regular($p);if(is_file($p)&&filesize($p)>1048576){if(is_file($p.'.1'))unlink($p.'.1');rename($p,$p.'.1');}self::need(file_put_contents($p,json_encode(['utc'=>gmdate('c'),'actor'=>$actor,'operation'=>$op,'result'=>substr($result,0,300)],JSON_THROW_ON_ERROR)."\n",FILE_APPEND)!==false,'Announcement audit unavailable.');chmod($p,0600);}
    public function handle(array $r):array{return $this->locked(function()use($r){$actor=$this->authorize($r);$op=$r['operation']??'';self::need($op==='list'||!file_exists($this->at('/var/backups/nodemin/station/restore-pending.json')),'Station restore in progress. Retry after it completes.');$s=$this->state();
        if($op==='list'){$files=[];foreach(array_slice(glob($this->at(self::DIR.'/audio/*.ul'))?:[],0,256)as$p){self::regular($p);if(!str_starts_with(basename($p),'preview-'))$files[]=basename($p,'.ul');}$jobs=array_values($s['jobs']);foreach($jobs as&$job)unset($job['actor_version']);unset($job);return ['ok'=>true,'files'=>$files,'jobs'=>$jobs,'timezone'=>$this->zone()];}
        if($op==='install'){[$node,$scope]=$this->scope($r);$name=self::name($r['name']??null);$bytes=$this->snapshot($r['prepared']??'');self::need(!str_starts_with($name,'preview-'),'That prefix is reserved for preview audio.');$this->saveAudio($name,$bytes);$this->log($actor,'install',$name);return ['ok'=>true,'message'=>'Announcement installed. No playback started.'];}
        if($op==='play'){[$node,$scope]=$this->scope($r);$name=self::name($r['name']??null);$this->audio($name);$this->log($actor,'play-request',$scope.' '.$node.' '.$name);$this->play($node,$scope,self::DIR.'/audio/'.$name.'.ul');return ['ok'=>true,'message'=>ucfirst($scope).' playback requested on node '.$node.'.'];}
        if($op==='preview-play'){[$node,$scope]=$this->scope($r);$bytes=$this->snapshot($r['prepared']??'');$this->prunePreviews();$name='preview-'.hash('sha256',$bytes);$p=$this->at(self::DIR.'/audio/'.$name.'.ul');if(!is_file($p))$this->saveAudio($name,$bytes);else self::need(hash_file('sha256',$this->audio($name))===hash('sha256',$bytes),'Preview audio changed.');$this->log($actor,'play-request',$scope.' '.$node);$this->play($node,$scope,self::DIR.'/audio/'.$name.'.ul');return ['ok'=>true,'message'=>ucfirst($scope).' playback requested on node '.$node.'.'];}
        if($op==='delete-audio'){$name=self::name($r['name']??null);foreach($s['jobs']as$j)self::need(($j['file']??'')!==$name,'Delete its schedules first.');self::need(unlink($this->audio($name)),'Cannot remove announcement.');$this->log($actor,$op,$name);return ['ok'=>true,'message'=>'Installed announcement removed. The source library file was kept.'];}
        if($op==='save-schedule'){
            self::need(count($s['jobs'])<100||isset($s['jobs'][$r['id']??'']),'At most 100 schedules are supported.');[$node,$scope]=$this->scope($r);$name=self::name($r['file']??null);$this->audio($name);$fields=self::fields($r);$desc=$r['description']??'';self::need(is_string($desc)&&strlen($desc)<=160&&!preg_match('/[\x00-\x1f\x7f]/',$desc)&&preg_match('//u',$desc)===1,'Use a short description.');$mode=$r['mode']??'polite';self::need(in_array($mode,['polite','priority'],true),'Invalid playback mode.');$id=$r['id']??bin2hex(random_bytes(12));self::need(is_string($id)&&preg_match('/^[a-f0-9]{24}$/D',$id)===1,'Invalid schedule ID.');$s['jobs'][$id]=['id'=>$id,'file'=>$name,'node'=>$node,'scope'=>$scope,'mode'=>$mode,'description'=>$desc,'fields'=>$fields,'enabled'=>true,'actor'=>$actor,'actor_version'=>$r['actor_version'],'last'=>''];
        }elseif(in_array($op,['toggle-schedule','delete-schedule'],true)){$id=$r['id']??'';self::need(is_string($id)&&isset($s['jobs'][$id]),'Schedule is unavailable.');if($op==='delete-schedule')unset($s['jobs'][$id]);else {$s['jobs'][$id]['enabled']=!$s['jobs'][$id]['enabled'];$s['jobs'][$id]['actor']=$actor;$s['jobs'][$id]['actor_version']=$r['actor_version'];}}
        else throw new \RuntimeException('Unknown announcement operation.');
        $this->put($this->at(self::DIR.'/schedules.json'),$s);$this->log($actor,$op,$id);return ['ok'=>true,'message'=>'Schedule saved.'];
    });}
    private function locked(callable $fn):mixed{$p=$this->at(self::DIR.'/lock');self::regular($p);$f=fopen($p,'c');self::need($f!==false&&flock($f,LOCK_EX|LOCK_NB),'Another announcement operation is running. Try again shortly.');try{return $fn();}finally{flock($f,LOCK_UN);fclose($f);}}
    public function tick(?\DateTimeImmutable $now=null):array{return $this->locked(function()use($now){self::need(!file_exists($this->at('/var/backups/nodemin/station/restore-pending.json')),'Station restore in progress; playback skipped.');$time=$now??new \DateTimeImmutable('now',new \DateTimeZone($this->zone()));$minute=$time->format('Y-m-d H:i P');$s=$this->state();$results=[];
        foreach($s['jobs']as$id=>$j){if(empty($j['enabled'])||($j['last']??'')===$minute)continue;try{if(!self::due($j['fields'],$time))continue;$this->authorize(['actor'=>$j['actor'],'actor_version'=>$j['actor_version']]);[$node,$scope]=$this->scope($j);$this->audio($j['file']);$s['jobs'][$id]['last']=$minute;$this->put($this->at(self::DIR.'/schedules.json'),$s);$this->log($j['actor'],'scheduled-request',$id);$this->play($node,$scope,self::DIR.'/audio/'.$j['file'].'.ul',$j['mode']==='polite');$results[$id]='requested';}catch(\Throwable $e){$s['jobs'][$id]['last']=$minute;$this->put($this->at(self::DIR.'/schedules.json'),$s);$results[$id]=$e->getMessage();$this->log('scheduler','skipped',$id.' '.$e->getMessage());}}
        return $results;
    });}
}
