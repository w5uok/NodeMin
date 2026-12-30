<?php
// W5UOK edit 2026-12-30: ownership-checked installation with private backup and file rollback.
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
final class NmDvLifecycle {
    public const FILES=['digital-voice.php','digital-voice/Status.php','digital-voice/View.php','digital-voice/dashboard.css','digital-voice/dashboard.js'];
    private string $web='/var/www/html/nodemin';
    private string $config='/etc/nodemin/digital-voice.json';
    private string $record='/var/lib/nodemin/digital-voice-install.json';
    public function __construct(private string $source,private string $prefix='') {
        if($prefix!==''&&(!str_starts_with($prefix,'/tmp/nodemin-dv-test-')||str_contains($prefix,'..')))throw new RuntimeException('Invalid test prefix.');
    }
    private function p(string $path):string{return $this->prefix.$path;}
    private function safe(string $path):void{for($p=$this->p($path);$p!=='/'&&$p!=='.';$p=dirname($p))if(is_link($p))throw new RuntimeException('Linked installation path refused.');}
    private function dir(string $path,int $mode=0755):void{$this->safe($path);$p=$this->p($path);if(!is_dir($p)&&!mkdir($p,$mode,true))throw new RuntimeException('Cannot create plugin directory.');}
    private function write(string $path,string $bytes,int $mode=0644,int $group=0):void{
        $this->safe($path);$this->dir(dirname($path));$temp=$this->p($path).'.new-'.bin2hex(random_bytes(8));
        try{if(file_put_contents($temp,$bytes,LOCK_EX)!==strlen($bytes)||!chmod($temp,$mode)||!chown($temp,0)||!chgrp($temp,$group)||!rename($temp,$this->p($path)))throw new RuntimeException('Cannot save plugin file.');}finally{if(is_file($temp))unlink($temp);}
    }
    private function targets():array{$out=[];foreach(self::FILES as $name)$out[]=$this->web.'/'.$name;$out[]=$this->config;sort($out);return $out;}
    private function owned():?array{
        $this->safe($this->record);if(!is_file($this->p($this->record)))return null;
        $s=stat($this->p($this->record));if($s['uid']!==0||($s['mode']&0022)!==0||$s['size']>8192)throw new RuntimeException('Unsafe plugin ownership record.');
        $r=json_decode((string)file_get_contents($this->p($this->record)),true);$keys=is_array($r)?array_keys($r['files']??[]):[];sort($keys);
        if(($r['schema']??null)!==1||$keys!==$this->targets())throw new RuntimeException('Invalid plugin ownership record.');
        foreach($r['files'] as $path=>$hash){$this->safe($path);if(!is_string($hash)||!preg_match('/^[a-f0-9]{64}$/D',$hash)||!is_file($this->p($path))||!hash_equals($hash,hash_file('sha256',$this->p($path))))throw new RuntimeException('Plugin file changed or missing; preserve your edits before updating/removing: '.$path);}
        return $r;
    }
    public function apply(string $action):void{
        if(!in_array($action,['install','uninstall','enable','disable'],true))throw new RuntimeException('Unknown lifecycle action.');
        $this->dir('/var/lib/nodemin',0755);$this->safe('/var/lib/nodemin/digital-voice-install.lock');$lock=fopen($this->p('/var/lib/nodemin/digital-voice-install.lock'),'c');
        if(!$lock||!flock($lock,LOCK_EX|LOCK_NB))throw new RuntimeException('Plugin installation is busy.');
        try{$this->transaction($action);}finally{flock($lock,LOCK_UN);fclose($lock);}
    }
    private function transaction(string $action):void{
        $owned=$this->owned();if($action!=='install'&&$owned===null)throw new RuntimeException('This plugin is not installed.');
        $changes=[];
        if($action==='install'){
            foreach(['app/core.php','app/Auth.php','app/settings.php','assets/nodemin.css'] as $required){$this->safe($this->web.'/'.$required);if(!is_file($this->p($this->web.'/'.$required)))throw new RuntimeException('Install NodeMin before this optional plugin.');}
            foreach(self::FILES as $name){$src=$this->source.'/web/'.$name;if(is_link($src)||!is_file($src)||filesize($src)>262144)throw new RuntimeException('Plugin source missing or unsafe.');$changes[$this->web.'/'.$name]=(string)file_get_contents($src);}
            $changes[$this->config]=$owned?(string)file_get_contents($this->p($this->config)):"{\"schema\":1,\"enabled\":false}\n";
            if(!$owned)foreach($changes as $path=>$bytes){$this->safe($path);if(file_exists($this->p($path)))throw new RuntimeException('Unmanaged destination exists: '.$path);}
        }elseif($action==='uninstall'){foreach($this->targets() as $path)$changes[$path]=null;}
        else{$changes[$this->config]=json_encode(['schema'=>1,'enabled'=>$action==='enable'],JSON_THROW_ON_ERROR)."\n";}
        $backup='/var/backups/nodemin/digital-voice-'.gmdate('Ymd-His').'-'.bin2hex(random_bytes(5));$this->dir($backup,0700);chmod($this->p($backup),0700);
        $before=[];foreach(array_merge(array_keys($changes),[$this->record]) as $path){$this->safe($path);$p=$this->p($path);$before[$path]=is_file($p)?['bytes'=>(string)file_get_contents($p),'mode'=>fileperms($p)&0777,'group'=>filegroup($p)]:null;}
        $this->write($backup.'/restore.json',json_encode($before,JSON_THROW_ON_ERROR),0600);
        try{
            foreach($changes as $path=>$bytes){if($bytes===null){if(!unlink($this->p($path)))throw new RuntimeException('Cannot remove plugin file.');}else $this->write($path,$bytes,$path===$this->config?0640:0644,$path===$this->config?33:0);}
            if($action==='uninstall'){if(!unlink($this->p($this->record)))throw new RuntimeException('Cannot remove ownership record.');@rmdir($this->p($this->web.'/digital-voice'));}
            else{
                $hashes=[];foreach($this->targets() as $path)$hashes[$path]=hash_file('sha256',$this->p($path));
                $this->write($this->record,json_encode(['schema'=>1,'version'=>'0.1.0-preview.1','files'=>$hashes],JSON_THROW_ON_ERROR)."\n",0600);
                $this->dir('/var/lib/nodemin/web/digital-voice',0700);chown($this->p('/var/lib/nodemin/web/digital-voice'),33);chgrp($this->p('/var/lib/nodemin/web/digital-voice'),33);chmod($this->p('/var/lib/nodemin/web/digital-voice'),0700);
            }
        }catch(Throwable $e){foreach($before as $path=>$item){if($item===null){if(is_file($this->p($path)))unlink($this->p($path));}else $this->write($path,$item['bytes'],$item['mode'],$item['group']);}throw $e;}
        echo 'Private recovery copy: '.$backup."/restore.json\n";
    }
}
