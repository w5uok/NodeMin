<?php
// W5UOK edit 2026-12-30: invoke ASL3's own documented backup/upload command; NodeMin never handles its node password.
declare(strict_types=1);if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
final class NmNativeBackup {
    public function __construct(private string $prefix='',private mixed $runner=null){}
    private function at(string $p):string{return $this->prefix.$p;}
    public function status():array{
        $script=$this->at('/usr/bin/asl-backup-menu');$config=$this->at('/etc/asterisk/savenode.conf');$node=null;$enabled=false;$password=false;$supported=false;
        foreach([$script,$config]as$p)NmBackups::regular($p);
        if(is_file($script)&&filesize($script)<=262144){$s=file_get_contents($script);$supported=str_contains($s,'--no-prompt')&&str_contains($s,'backup.allstarlink.org');}
        if(is_file($config)&&filesize($config)<=65536){$s=file_get_contents($config);if(preg_match('/^\s*NODE\s*=\s*["\x27]?([0-9]{4,10})["\x27]?\s*(?:#.*)?$/m',$s,$m))$node=$m[1];$enabled=preg_match('/^\s*ENABLE\s*=\s*["\x27]?1["\x27]?\s*(?:#.*)?$/m',$s)===1;$password=preg_match('/^\s*PASSWORD\s*=\s*(?:"[A-Za-z0-9_-]{6,}"|\x27[A-Za-z0-9_-]{6,}\x27|[A-Za-z0-9_-]{6,})\s*(?:#.*)?$/m',$s)===1;unset($s);}
        $valid=$node!==null&&(int)$node>=2000&&!str_starts_with($node,'1');$match=true;$p=$this->at('/etc/nodemin/config.json');NmBackups::regular($p);if(is_file($p)&&filesize($p)<=262144){$c=json_decode(file_get_contents($p),true);$local=array_map('strval',array_column(is_array($c['nodes']??null)?$c['nodes']:[],'number'));if($local)$match=in_array($node,$local,true);}
        $ready=$supported&&$enabled&&$password&&$valid&&$match;
        return ['ready'=>$ready,'node'=>$valid?$node:null,'message'=>$ready?'ASL3 will back up and upload using its configured node '.$node.'.':(!$match?'ASL3 backup node differs from the local nodes configured in NodeMin. Review savenode.conf before uploading.':'Configure and enable ASL3 cloud backup using sudo asl-backup-menu first. A registered node number and node password are required.'),'last'=>$this->last()];
    }
    private function last():?array{$p=$this->at(NmBackups::STORE.'/native-last.json');NmBackups::regular($p);if(!is_file($p)||filesize($p)>8192)return null;$d=json_decode(file_get_contents($p),true);return is_array($d)?array_intersect_key($d,array_flip(['utc','node','local_ok','cloud_ok','archive','message','nodemin_id'])):null;}
    private function run():array{
        $args=['/usr/bin/asl-backup-menu','backup','--no-prompt'];if($this->runner)return ($this->runner)($args);
        if($this->prefix!=='')throw new RuntimeException('Live ASL3 backup disabled in test fixtures.');
        $p=proc_open($args,[0=>['file','/dev/null','r'],1=>['pipe','w'],2=>['file','/dev/null','w']],$pipes,'/',['PATH'=>'/usr/sbin:/usr/bin:/sbin:/bin','LANG'=>'C','LC_ALL'=>'C','TERM'=>'dumb']);if(!is_resource($p))throw new RuntimeException('Cannot start ASL3 backup.');$out='';$code=-1;$done=false;
        try{stream_set_blocking($pipes[1],false);$end=microtime(true)+100;while(true){$out.=(string)stream_get_contents($pipes[1],8192);if(strlen($out)>131072||microtime(true)>$end)throw new RuntimeException('ASL3 backup timed out. Its upload is not confirmed; check ASL3 backups before retrying.');$s=proc_get_status($p);if(!$s['running']){if($s['exitcode']>=0)$code=$s['exitcode'];if(feof($pipes[1])){$done=true;break;}}usleep(20000);}}
        finally{if(!$done)proc_terminate($p);fclose($pipes[1]);$closed=proc_close($p);}return ['code'=>$code>=0?$code:$closed,'output'=>$out];
    }
    public function execute(string $nodeminId):array{
        $status=$this->status();$r=['utc'=>gmdate('c'),'node'=>$status['node'],'local_ok'=>false,'cloud_ok'=>false,'archive'=>null,'nodemin_id'=>$nodeminId];
        try{if(!$status['ready'])throw new RuntimeException($status['message']);$script=$this->at('/usr/bin/asl-backup-menu');if($this->prefix===''&&(fileowner($script)!==0||(fileperms($script)&0022)!==0))throw new RuntimeException('The ASL3 backup utility must be root-owned and not writable by other users.');
            // The native utility names files to the minute. Avoid overwriting a backup created a moment ago.
            foreach(glob($this->at('/var/asl-backups/ASL_*.tgz'))?:[]as$p){NmBackups::regular($p);if(is_file($p)&&filemtime($p)>time()-65)throw new RuntimeException('A native ASL3 backup was created recently. Wait at least one minute before creating another.');}
            $result=$this->run();$out=is_string($result['output']??null)?$result['output']:'';
            if(preg_match('~Created "(/var/asl-backups/ASL_[0-9-]+_[0-9]{4}\.tgz)"~',$out,$m)){$p=$this->at($m[1]);NmBackups::regular($p);if(is_file($p)&&filesize($p)>0){$r['local_ok']=true;$r['archive']=basename($p);}}
            $r['cloud_ok']=$r['local_ok']&&($result['code']??-1)===0&&str_contains($out,'Saved "/var/asl-backups/'.$r['archive'].'" to "backup.allstarlink.org"');
            $r['message']=$r['cloud_ok']?'ASL3 reports its native backup was saved locally and uploaded to AllStarLink under node '.$r['node'].'.':($r['local_ok']?'ASL3 created a local backup, but cloud upload was not confirmed. Check the native backup configuration, node password, connection and 2 MB upload limit.':'ASL3 backup did not complete. Check sudo asl-backup-menu.');
        }catch(Throwable $e){$r['message']=$e instanceof RuntimeException?$e->getMessage():'ASL3 backup failed; cloud upload is not confirmed.';}
        $p=$this->at(NmBackups::STORE.'/native-last.json');NmBackups::regular($p);$tmp=tempnam(dirname($p),'.native-');if($tmp===false)throw new RuntimeException('Cannot record native backup result.');try{if(file_put_contents($tmp,json_encode($r,JSON_THROW_ON_ERROR))===false||!chmod($tmp,0600)||!rename($tmp,$p))throw new RuntimeException('Cannot record native backup result.');}finally{if(is_file($tmp))unlink($tmp);}return $r;
    }
}
