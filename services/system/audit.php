<?php
// W5UOK edit 2026-12-29: native NodeMin system backend; no external dashboard dependency.
declare(strict_types=1);
namespace NodeMin\System;
// W5UOk edit 2026-12-28: PHP audit backend with root-only lifecycle events.
class Audit {
    const EVENTS=['login_success','login_failure','login_blocked','login_csrf_rejected','firewall_logout','session_expired','password_reset','password_configured','authentication_unavailable','audit_enabled','addon_removed'];
    public function __construct(public string $dir='/var/log/nodemin/system') {}
    public function process(array $r,?bool $web=null): array {
        $web??=getenv('SUDO_USER')==='www-data';$log=$this->dir.'/authentication.jsonl';
        if(($r['action']??'')==='append'){
            $event=$r['event']??null;need(in_array($event,self::EVENTS,true),'Invalid event.');
            need(!$web||!in_array($event,['password_reset','password_configured','audit_enabled','addon_removed'],true),'Root-only audit event.');
            $ip=substr((string)($r['ip']??''),0,128);if($ip!==''&&!filter_var($ip,FILTER_VALIDATE_IP))$ip='unknown';
            $row=['utc'=>gmdate('c'),'event'=>$event,'ip'=>$ip,'actor'=>$web?'web':substr((string)($r['actor']??'root'),0,80),'browser'=>substr((string)($r['browser']??''),0,200)];
            if(is_file($log)&&filesize($log)>=2097152){removeFile($log.'.5');for($i=4;$i>=1;$i--)if(is_file($log.'.'.$i))need(rename($log.'.'.$i,$log.'.'.($i+1)),'Audit rotation failed.');need(rename($log,$log.'.1'),'Audit rotation failed.');}
            need(!is_link($log),'Audit log is a symlink.');$f=fopen($log,'ab');need($f!==false,'Audit log unavailable.');
            try{$line=encode($row);need(fwrite($f,$line)===strlen($line),'Audit write failed.');fflush($f);if(function_exists('fsync'))fsync($f);}finally{fclose($f);}chmod($log,0600);return ['ok'=>true];
        }
        need(($r['action']??'')==='history','Unsupported audit operation.');$rows=[];
        foreach(array_merge(array_map(fn($i)=>$log.'.'.$i,range(5,1)),[$log])as$path){if(!is_file($path))continue;$f=fopen($path,'rb');try{while(($line=fgets($f,8193))!==false){try{$rows[]=json($line);if(count($rows)>500)array_shift($rows);}catch(\Throwable){}}}finally{fclose($f);}}
        return ['ok'=>true,'entries'=>array_reverse($rows),'retention'=>'Up to six 2 MiB files; most recent 500 events shown.'];
    }
    public function main(array $r): array {directory($this->dir);chmod($this->dir,0700);return withLock($this->dir.'/lock',fn()=>$this->process($r));}
}
