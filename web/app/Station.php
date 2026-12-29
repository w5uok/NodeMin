<?php
// W5UOK edit 2026-12-29: bounded host summary; public-IP lookup cached for fifteen minutes.
declare(strict_types=1);if(PHP_SAPI!=='cli'&&!defined('NODEMIN')){http_response_code(404);exit;}
final class NmStation {
    public static function command(array $args):string{
        $p=proc_open($args,[0=>['file','/dev/null','r'],1=>['pipe','w'],2=>['file','/dev/null','w']],$pipes);if(!is_resource($p))return '';$out='';$done=false;
        try{stream_set_blocking($pipes[1],false);$end=microtime(true)+2;while(true){$out.=(string)stream_get_contents($pipes[1],8192);if(strlen($out)>65536||microtime(true)>$end)break;$s=proc_get_status($p);if(!$s['running']&&feof($pipes[1])){$done=true;break;}usleep(10000);}}finally{if(!$done)proc_terminate($p);fclose($pipes[1]);proc_close($p);}return $done?$out:'';
    }
    public static function ports(array $config):array{
        $port=static function(string $path,string $field,int $fallback):int{$s=@file_get_contents($path,false,null,0,131072);if(is_string($s)&&preg_match('/^\s*'.preg_quote($field,'/').'\s*=\s*([0-9]{1,5})\s*(?:[;#]|$)/mi',$s,$m)&&(int)$m[1]>0&&(int)$m[1]<=65535)return(int)$m[1];return $fallback;};
        $ssh=[];$text=self::command(['/usr/sbin/sshd','-T']);if(preg_match_all('/^port ([0-9]{1,5})$/m',$text,$m))$ssh=array_map('intval',$m[1]);
        return ['asterisk'=>$port('/etc/asterisk/iax.conf','bindport',4569),'manager'=>$port('/etc/asterisk/manager.conf','port',(int)($config['ami']['port']??5038)),'ssh'=>$ssh];
    }
    public static function json(string $url,int $limit=65536):array{
        $ctx=stream_context_create(['http'=>['timeout'=>4,'follow_location'=>0,'header'=>"User-Agent: NodeMin/0.1 station dashboard\r\nAccept: application/json\r\n"],'ssl'=>['verify_peer'=>true,'verify_peer_name'=>true]]);$f=@fopen($url,'rb',false,$ctx);if(!$f)throw new RuntimeException('Weather service unavailable.');try{$raw=stream_get_contents($f,$limit+1);}finally{fclose($f);}if(!is_string($raw)||strlen($raw)>$limit)throw new RuntimeException('Weather response exceeded its limit.');$data=json_decode($raw,true,32);if(!is_array($data)||isset($data['error']))throw new RuntimeException('Weather service returned an invalid response.');return$data;
    }
    public static function cache(string $path,array $data):void{$tmp=tempnam(dirname($path),'.nm-summary-');if(!$tmp)throw new RuntimeException('Summary cache unavailable.');try{chmod($tmp,0600);if(file_put_contents($tmp,json_encode($data,JSON_THROW_ON_ERROR))===false||!rename($tmp,$path))throw new RuntimeException('Cannot save summary cache.');}finally{if(is_file($tmp))unlink($tmp);}}
    public static function publicIp(string $state):?string{
        $p=$state.'/cache/public-ip.json';$old=json_decode(nm_read($p,1024),true);if(is_array($old)&&time()-($old['checked']??0)<900)return$old['address']??null;
        $lock=@fopen($p.'.lock','c');if(!$lock)return$old['address']??null;if(!flock($lock,LOCK_EX|LOCK_NB)){fclose($lock);return$old['address']??null;}
        try{$ctx=stream_context_create(['http'=>['timeout'=>3,'follow_location'=>0,'header'=>"User-Agent: NodeMin/0.1\r\n"],'ssl'=>['verify_peer'=>true,'verify_peer_name'=>true]]);$raw=@file_get_contents('https://www.allstarlink.org/myip.php',false,$ctx,0,128);$ip=is_string($raw)?trim($raw):'';$result=filter_var($ip,FILTER_VALIDATE_IP)?$ip:null;self::cache($p,['checked'=>time(),'address'=>$result]);return$result;}finally{flock($lock,LOCK_UN);fclose($lock);}
    }
    public static function report(string $state,array $ports):array{
        $interfaces=[];$data=json_decode(self::command(['/usr/bin/ip','-j','address','show']),true);foreach(is_array($data)?$data:[]as$dev){if(($dev['ifname']??'')==='lo')continue;foreach($dev['addr_info']??[]as$a)if(($a['family']??'')==='inet'&&($a['scope']??'')==='global'&&filter_var($a['local']??'',FILTER_VALIDATE_IP))$interfaces[]=['name'=>(string)$dev['ifname'],'address'=>$a['local']];}
        $who=trim(self::command(['/usr/bin/who']));$health=nm_health();$total=@disk_total_space('/');$free=@disk_free_space('/');
        $tz=trim(nm_read('/etc/timezone',128));if($tz==='')$tz=str_replace('/usr/share/zoneinfo/','',(string)@realpath('/etc/localtime'));try{$zone=new DateTimeZone($tz);}catch(Throwable){$zone=new DateTimeZone('UTC');}$date=new DateTimeImmutable('now',$zone);
        return ['hostname'=>gethostname()?:'Unknown','wan'=>self::publicIp($state),'interfaces'=>$interfaces,'ports'=>['web'=>(int)($_SERVER['SERVER_PORT']??443),...$ports],'date'=>$date->format('l, F j, Y T @ H:i:s'),'timezone'=>$zone->getName(),'server_epoch'=>time(),'sampled_utc'=>gmdate('c'),'uptime'=>nm_uptime($health['uptime_seconds']),'users'=>$who===''?0:count(explode("\n",$who)),'load'=>$health['load'],'memory_percent'=>$health['memory_percent'],'temperature_f'=>$health['temperature_f'],'disk_percent'=>$total&&$free!==false?round(100*($total-$free)/$total,1):null];
    }
    public static function terminalUrl(string $host):string{$host=trim($host,'[]');if(!filter_var($host,FILTER_VALIDATE_IP)&&preg_match('/^[A-Za-z0-9](?:[A-Za-z0-9.-]{0,251}[A-Za-z0-9])?$/D',$host)!==1)throw new RuntimeException('Invalid terminal hostname.');if(str_contains($host,':'))$host='['.$host.']';return 'https://'.$host.':9090/cockpit/@localhost/system/terminal.html';}
}
