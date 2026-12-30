<?php
// W5UOK edit 2026-12-30: cached read-only projection of NG's public Active Alerts status, without credentials.
declare(strict_types=1);if(PHP_SAPI!=='cli'&&!defined('NODEMIN')){http_response_code(404);exit;}
final class NmSkywarnAlerts {
    private static function text(mixed $v,int $max):string{if(!is_string($v))return '';$clean=preg_replace('/[\x00-\x1f\x7f]/u',' ',$v);if($clean===null)return '';preg_match('/^.{0,'.$max.'}/us',$clean,$m);return $m[0]??'';}
    public static function normalize(array $d,int $now):array{
        $alerts=[];foreach(array_slice(is_array($d['alerts']??null)?$d['alerts']:[],0,32)as$a){if(!is_array($a))continue;$event=self::text($a['event']??'',160);if($event==='')continue;$severity=self::text($a['severity']??'Unknown',24);if(!in_array($severity,['Extreme','Severe','Moderate','Minor','Unknown'],true))$severity='Unknown';$alerts[]=['event'=>$event,'severity'=>$severity,'headline'=>self::text($a['headline']??'',300)];}
        $poll=is_string($d['last_poll']??null)?strtotime($d['last_poll']):false;$healthy=($d['running']??false)===true&&($d['initialized']??false)===true&&($d['nws_connected']??false)===true&&$poll!==false&&$poll<=$now+60&&$now-$poll<=600;
        $missing=!empty($d['has_alerts'])&&!$alerts;$state=!$healthy?'unavailable':($alerts||$missing?'active':'clear');return ['installed'=>true,'available'=>$healthy,'state'=>$state,'alerts'=>$alerts,'details_missing'=>$missing,'count'=>count($alerts)+($missing?1:0),'last_poll'=>$poll!==false?gmdate('c',$poll):null,'checked_at'=>gmdate('c',$now)];
    }
    public static function report(string $cache,?callable $fetch=null,?bool $installed=null,?int $now=null):array{
        $now??=time();$installed??=is_file('/usr/lib/systemd/system/skywarnplus-ng.service')||is_file('/etc/systemd/system/skywarnplus-ng.service');
        if(!$installed)return ['ok'=>true,'installed'=>false,'available'=>false,'state'=>'not-installed','alerts'=>[],'count'=>0,'checked_at'=>gmdate('c',$now)];
        $path=$cache.'/skywarn-alerts.json';if(is_link($path)||is_link($cache))throw new RuntimeException('Invalid alert cache.');$old=null;if(is_file($path)&&filesize($path)<=65536){$old=json_decode(file_get_contents($path),true);if(is_array($old)&&$now-($old['saved']??0)>=0&&$now-($old['saved']??0)<30&&is_array($old['data']??null))return ['ok'=>true,...$old['data']];}
        $lock=$cache.'/skywarn-alerts.lock';if(is_link($lock))throw new RuntimeException('Invalid alert cache lock.');$f=fopen($lock,'c');if(!$f)throw new RuntimeException('Alert cache unavailable.');chmod($lock,0600);
        try{if(!flock($f,LOCK_EX|LOCK_NB))return ['ok'=>true,'installed'=>true,'available'=>false,'state'=>'unavailable','alerts'=>[],'count'=>0,'checked_at'=>gmdate('c',$now)];
            try{if($fetch){$raw=$fetch();}else{$ctx=stream_context_create(['http'=>['timeout'=>2,'follow_location'=>0,'ignore_errors'=>false,'header'=>"Accept: application/json\r\n"]]);$s=@fopen('http://127.0.0.1:8100/skywarnplus-ng/api/status','rb',false,$ctx);if(!$s)throw new RuntimeException('NG unavailable.');try{$raw=stream_get_contents($s,1048577);}finally{fclose($s);}}
                if(!is_string($raw)||strlen($raw)>1048576)throw new RuntimeException('Invalid alert status.');$d=json_decode($raw,true,32,JSON_THROW_ON_ERROR);if(!is_array($d))throw new RuntimeException('Invalid alert status.');$result=self::normalize($d,$now);
            }catch(Throwable){$result=['installed'=>true,'available'=>false,'state'=>'unavailable','alerts'=>is_array($old['data']['alerts']??null)?$old['data']['alerts']:[],'count'=>0,'last_poll'=>$old['data']['last_poll']??null,'checked_at'=>gmdate('c',$now)];}
            $tmp=tempnam($cache,'.skywarn-');try{$bytes=json_encode(['saved'=>$now,'data'=>$result],JSON_THROW_ON_ERROR|JSON_INVALID_UTF8_SUBSTITUTE);if(file_put_contents($tmp,$bytes)!==strlen($bytes)||!chmod($tmp,0600)||!rename($tmp,$path))throw new RuntimeException('Cannot save alert cache.');}finally{if(is_file($tmp))unlink($tmp);}return ['ok'=>true,...$result];
        }finally{flock($f,LOCK_UN);fclose($f);}
    }
}
