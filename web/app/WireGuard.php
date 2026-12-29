<?php
// W5UOK edit 2026-12-29: PHP bridge to installed ASL3 44Net safeguards; private keys require fresh reauthentication.
declare(strict_types=1);
if(PHP_SAPI!=='cli'&&!defined('NODEMIN')){http_response_code(404);exit;}
final class NmWireGuard {
    public static function plan(string $operation,array $r):array{
        $args=[];$op=substr($operation,10);if(!in_array($op,['status','configure','zone','mode','start','confirm','stop','migrate','remove'],true))throw new RuntimeException('Unknown WireGuard operation.');
        if(in_array($op,['configure','mode'],true)){if(!in_array($r['wg_mode']??'', ['split','full'],true))throw new RuntimeException('Choose split or full routing.');$args['mode']=$r['wg_mode'];}
        if($op==='configure'){$s=$r['wg_config']??'';if(!is_string($s)||strlen($s)<20||strlen($s)>16384||str_contains($s,"\0"))throw new RuntimeException('Paste a WireGuard configuration of up to 16 KiB.');$args['config']=$s;$key=trim($r['wg_private_key']??'');if($key!==''){if(strlen($key)!==44||strlen(base64_decode($key,true)?:'')!==32)throw new RuntimeException('Invalid WireGuard private key.');$args['private_key']=$key;}}
        if($op==='zone'){
            foreach(['iax_port'=>4569,'rtcm_port'=>1667,'ami_port'=>5038]as$key=>$default){$v=$r['wg_'.$key]??(string)$default;if(!ctype_digit($v)||(int)$v<1||(int)$v>65535)throw new RuntimeException('Use port numbers from 1 to 65535.');$args[$key]=(int)$v;}
            $args['echolink']=($r['wg_echolink']??'')==='1';if(($r['wg_rtcm']??'')!=='1')$args['rtcm_port']=null;if(($r['wg_ami']??'')!=='1')$args['ami_port']=null;
            $args['management']=[];foreach(['http','https','cockpit','ssh']as$key)if(($r['wg_'.$key]??'')==='1')$args['management'][]=$key;
        }
        if($op==='start')$args['rollback']=120;
        if($op==='remove'){if(($r['wg_confirm']??'')!=='REMOVE')throw new RuntimeException('Type REMOVE to remove the tunnel.');$args['delete_zone']=($r['wg_delete_zone']??'')==='1';}
        return ['op'=>'net44.'.$op,'args'=>$args];
    }
    public static function publicStatus(array $r):array{
        $out=[];foreach(['available','reason','message','zone_name','interface']as$key)if(isset($r[$key])&&is_scalar($r[$key]))$out[$key]=$r[$key];
        foreach(['connection'=>['id','interface','zone','autoconnect','address','mtu','endpoint','peer_public_key','keepalive','public_key','mode','routes','ipv6','state','active_zone'], 'zone'=>['services','ports','interfaces'], 'legacy'=>['active','unit','path'], 'checkpoint'=>['seconds_left']]as$section=>$keys){$v=$r[$section]??null;if(!is_array($v)){$out[$section]=null;continue;}$out[$section]=[];foreach($keys as$key)if(array_key_exists($key,$v))$out[$section][$key]=$v[$key];}
        if(is_array($r['connection']['tunnel']??null))foreach(['latest_handshake','rx_bytes','tx_bytes','endpoint','now']as$key)if(array_key_exists($key,$r['connection']['tunnel']))$out['connection']['tunnel'][$key]=$r['connection']['tunnel'][$key];
        $out['issues']=array_slice(array_filter($r['issues']??[],is_string(...)),0,16);return $out;
    }
    public static function privateKey(string $prefix=''):string{
        if($prefix===''&&(!function_exists('posix_geteuid')||posix_geteuid()!==0))throw new RuntimeException('Root key access required.');
        foreach(['/etc/NetworkManager/system-connections/44net-connect.nmconnection','/etc/wireguard/wg44net.conf']as$file){$p=$prefix.$file;for($q=$p;$q!==dirname($q);$q=dirname($q))if(is_link($q))throw new RuntimeException('Linked key storage is not allowed.');if(!is_file($p))continue;if(PHP_OS_FAMILY!=='Windows'&&fileowner($p)!==0)throw new RuntimeException('Key storage must be root-owned.');$f=fopen($p,'rb');try{$s=stream_get_contents($f,32769);}finally{fclose($f);}if(strlen($s)>32768)throw new RuntimeException('Key storage exceeds its limit.');$ini=@parse_ini_string($s,true,INI_SCANNER_RAW);$key=$ini['wireguard']['private-key']??$ini['Interface']['PrivateKey']??'';unset($s,$ini);if(is_string($key)&&strlen($key)===44&&strlen(base64_decode($key,true)?:'')===32)return $key;}
        throw new RuntimeException('No saved 44Net private key was found.');
    }
    public static function execute(string $operation,array $r,string $actor):array{
        if(!function_exists('posix_geteuid')||posix_geteuid()!==0)throw new RuntimeException('Root 44Net service required.');
        if($operation==='wireguard-key')return ['ok'=>true,'private_key'=>self::privateKey(),'expires_in'=>60];
        $p=self::plan($operation,$r);$s=@stream_socket_client('unix:///run/asl-web-ui-priv/priv.sock',$errno,$error,2);if(!$s)throw new RuntimeException('Install or enable the ASL3 Web UI 44Net backend first.');
        try{stream_set_timeout($s,90);$bytes=json_encode(['op'=>$p['op'],'args'=>$p['args']?:new stdClass(),'user'=>$actor],JSON_THROW_ON_ERROR)."\n";if(fwrite($s,$bytes)!==strlen($bytes))throw new RuntimeException('Incomplete 44Net request.');$line=fgets($s,262145);if(!is_string($line)||strlen($line)>262144)throw new RuntimeException('44Net response was not confirmed. Check status before retrying.');$data=json_decode($line,true);if(($data['op']??'')!=='result'||empty($data['ok']))throw new RuntimeException('ASL3 44Net rejected the request ('.preg_replace('/[^a-z_-]/','',(string)($data['code']??'unavailable')).'). Check the tunnel state and configuration.');$result=$data['data']??[];if(!is_array($result))throw new RuntimeException('Invalid 44Net response.');
            return ['ok'=>true,'message'=>$operation==='wireguard-status'?'44Net status refreshed.':'44Net operation completed. Refresh status to verify.','status'=>self::publicStatus(is_array($result['status']??null)?$result['status']:$result)];
        }finally{fclose($s);}
    }
}
