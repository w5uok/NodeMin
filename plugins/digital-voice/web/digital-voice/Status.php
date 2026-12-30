<?php
// W5UOK edit 2026-12-30: optional, bounded read-only DVSwitch detection. GPL-3.0-or-later.
declare(strict_types=1);
if (!defined('NODEMIN')) { http_response_code(404); exit; }

final class NmDigitalVoiceStatus {
    public const UNITS = [
        'analog_bridge.service'=>'Analog Bridge', 'mmdvm_bridge.service'=>'MMDVM Bridge',
        'analog_reflector.service'=>'Analog Reflector', 'md380-emu.service'=>'Software vocoder',
        'stfu.service'=>'STFU', 'ysfgateway.service'=>'YSF Gateway',
        'nxdngateway.service'=>'NXDN Gateway', 'p25gateway.service'=>'P25 Gateway',
    ];
    public static function enabled(string $file): bool {
        if (is_link($file) || !is_file($file) || filesize($file)>4096) return false;
        $data=json_decode((string)file_get_contents($file),true);
        return is_array($data)&&($data['schema']??null)===1&&($data['enabled']??null)===true;
    }
    public static function blank(): array {
        $services=[];foreach(self::UNITS as $unit=>$label)$services[]=['name'=>$label,'unit'=>$unit,'state'=>'Not checked','boot'=>'Unknown'];
        $modes=[];foreach(['DMR','System Fusion','D-Star','P25','NXDN'] as $name)$modes[]=['name'=>$name,'state'=>'Not checked'];
        return ['sampled'=>null,'services'=>$services,'modes'=>$modes,'identity'=>'Not checked','route'=>'Not checked','notice'=>'Enable this read-only dashboard to inspect the installed components.'];
    }
    public static function example():array {
        $s=self::blank();foreach($s['services'] as &$r){$r['state']='Stopped';$r['boot']='Disabled';}unset($r);
        $s['identity']='Station identity needs setup';$s['route']='No route verified';foreach($s['modes'] as &$r)$r['state']='Configured off';unset($r);
        $s['notice']='Sample configuration checks only. Network credentials are never shown.';return $s;
    }
    private static function run(array $argv): string {
        if(!is_callable('proc_open'))return '';
        $p=@proc_open($argv,[0=>['file','/dev/null','r'],1=>['pipe','w'],2=>['file','/dev/null','w']],$pipes,null,['PATH'=>'/usr/bin:/bin','LC_ALL'=>'C']);
        if(!is_resource($p))return '';
        stream_set_blocking($pipes[1],false);$out='';$end=microtime(true)+2;$failed=false;
        try{do{$out.=(string)stream_get_contents($pipes[1],8192);$s=proc_get_status($p);
            if(strlen($out)>65536||microtime(true)>$end){$failed=true;proc_terminate($p,9);break;}
            if(!$s['running']&&feof($pipes[1]))break;usleep(10000);
        }while(true);}finally{fclose($pipes[1]);proc_close($p);}return $failed?'':$out;
    }
    public static function parseServices(string $text): array {
        $map=[];foreach(preg_split('/\n\s*\n/',trim($text)) as $block){$entry=[];
            foreach(explode("\n",$block) as $line){$p=explode('=',$line,2);if(count($p)===2)$entry[$p[0]]=$p[1];}
            if(isset(self::UNITS[$entry['Id']??'']))$map[$entry['Id']]=$entry;
        }
        $rows=[];foreach(self::UNITS as $unit=>$label){$e=$map[$unit]??[];$load=$e['LoadState']??'';
            $state=$load==='not-found'?'Not installed':match($e['ActiveState']??''){'active'=>'Running','inactive'=>'Stopped','failed'=>'Failed','activating'=>'Starting','deactivating'=>'Stopping',default=>'Unavailable'};
            $boot=match($e['UnitFileState']??''){'enabled','enabled-runtime'=>'Enabled','disabled'=>'Disabled','static'=>'Static','masked','masked-runtime'=>'Masked',default=>'Unknown'};
            $rows[]=['name'=>$label,'unit'=>$unit,'state'=>$state,'boot'=>$boot];
        }return $rows;
    }
    private static function text(string $path): ?string {
        // Fixed paths only; never follow a configuration-file or ancestor symlink.
        for($p=$path;$p!=='/'&&$p!=='.';$p=dirname($p))if(is_link($p))return null;
        if(!is_file($path)||!is_readable($path)||filesize($path)>262144)return null;
        $s=@file_get_contents($path);return is_string($s)?$s:null;
    }
    public static function configuration(?string $mmdvm,?string $rpt): array {
        // Discard every setting except boolean mode flags and placeholder identity readiness.
        $ini=$mmdvm===null?false:@parse_ini_string($mmdvm,true,INI_SCANNER_RAW);$modes=[];
        foreach(['DMR','System Fusion','D-Star','P25','NXDN'] as $name){$v=is_array($ini)?($ini[$name]['Enable']??null):null;
            $modes[]=['name'=>$name,'state'=>$v==='1'?'Configured on':($v==='0'?'Configured off':'Unknown')];}
        $call=is_array($ini)?($ini['General']['Callsign']??''):'';$id=is_array($ini)?($ini['General']['Id']??''):'';
        $identity=$mmdvm===null?'Configuration not readable':(($call===''||strtoupper($call)==='N0CALL'||$id===''||$id==='1234567')?'Station identity needs setup':'Station identity present');
        $route=$rpt===null?'Configuration not readable':(preg_match('/^\s*rxchannel\s*=\s*usrp\//mi',$rpt)?'USRP reference found; route not verified':'No USRP reference in rpt.conf; includes not inspected');
        return ['modes'=>$modes,'identity'=>$identity,'route'=>$route];
    }
    public static function collect(): array {
        $out=self::blank();$out['sampled']=gmdate('c');
        $text=self::run(array_merge(['/usr/bin/systemctl','show','--no-pager','--property=Id,LoadState,ActiveState,UnitFileState'],array_keys(self::UNITS)));
        $out['services']=self::parseServices($text);
        $out=array_replace($out,self::configuration(self::text('/opt/MMDVM_Bridge/MMDVM_Bridge.ini'),self::text('/etc/asterisk/rpt.conf')));
        $out['notice']='Service state and configuration flags do not prove a network connection. No audio route is enabled by this plugin.';
        return $out;
    }
    public static function snapshot(string $cache): array {
        // One shared 30-second cache, refreshed on demand. No daemon, timer, cron or sudo.
        if(is_link($cache)||!is_dir($cache))return self::collect();
        $file=$cache.'/snapshot.json';$lock=$cache.'/snapshot.lock';
        if(is_link($file)||is_link($lock))throw new RuntimeException('Status cache unavailable.');
        $read=static function()use($file):?array{if(!is_file($file)||filesize($file)>32768)return null;$v=json_decode((string)file_get_contents($file),true);return is_array($v)&&is_string($v['sampled']??null)&&time()-(int)strtotime($v['sampled'])<30?$v:null;};
        if($v=$read())return $v;$h=@fopen($lock,'c');if(!$h)return self::blank();
        try{if(!flock($h,LOCK_EX|LOCK_NB)){ $v=self::blank();$v['notice']='A status refresh is in progress. Try again shortly.';return $v; }
            if($v=$read())return $v;$v=self::collect();$tmp=$cache.'/snapshot-'.bin2hex(random_bytes(8));
            if(file_put_contents($tmp,json_encode($v,JSON_THROW_ON_ERROR))!==false){chmod($tmp,0600);rename($tmp,$file);}return $v;
        }finally{flock($h,LOCK_UN);fclose($h);}
    }
}
