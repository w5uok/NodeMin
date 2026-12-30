<?php
// W5UOK edit 2026-12-29: fixed administration bridge; credentials travel only through stdin.
declare(strict_types=1);
if(!defined('NODEMIN')){http_response_code(404);exit;}
function nm_admin_allowed(array $config,string $user): bool{return is_array($config['user_admin_users']??null)&&in_array($user,$config['user_admin_users'],true);}
function nm_admin_update(NmAuth $auth,array $config,array $post): array{
    $actor=$_SESSION['user']??'';
    if(!$auth->valid()||!is_string($actor)||!nm_admin_allowed($config,$actor))throw new RuntimeException('Administrator access required.');
    $request=['actor'=>$actor,'actor_version'=>$_SESSION['version']];
    foreach(['backup_id','backup_transfer','backup_digest','backup_confirm','operation','current_password','target','password','confirm_password','confirm_delete','station_name','callsign','location','nodes','wg_config','wg_private_key','wg_mode','wg_iax_port','wg_rtcm_port','wg_ami_port','wg_echolink','wg_rtcm','wg_ami','wg_http','wg_https','wg_cockpit','wg_ssh','wg_confirm','wg_delete_zone','weather_zip','weather_label','wifi_ifname','wifi_uuid','wifi_ssid','wifi_security','wifi_password','wifi_hidden','wifi_autoconnect','wifi_confirm','https_hostname','https_email','https_terms','https_reachable','pi_username','pi_password']as$key){$value=$post[$key]??'';if(!is_string($value))throw new RuntimeException('Invalid form input.');$request[$key]=$value;}
    if(!array_key_exists('weather_zip',$post))unset($request['weather_zip'],$request['weather_label']);
    $bytes=json_encode($request,JSON_THROW_ON_ERROR);if(strlen($bytes)>32768)throw new RuntimeException('Form input is too large.');
    $p=proc_open(['/usr/bin/sudo','-n','/usr/bin/php','/var/www/html/nodemin/app/AccountService.php'],[0=>['pipe','r'],1=>['pipe','w'],2=>['file','/dev/null','w']],$pipes);
    if(!is_resource($p))throw new RuntimeException('Administration service unavailable.');$done=false;$output='';
    try{if(fwrite($pipes[0],$bytes)!==strlen($bytes))throw new RuntimeException('Cannot send administration request.');fclose($pipes[0]);stream_set_blocking($pipes[1],false);$end=microtime(true)+35;$responseLimit=str_starts_with($request['operation'],'backup-')?1048576:65536;
        if(str_starts_with($request['operation'],'backup-'))$end=microtime(true)+150;
        if(str_starts_with($request['operation'],'wireguard-'))$end=microtime(true)+100;
        while(true){$output.=(string)stream_get_contents($pipes[1],8192);if(strlen($output)>$responseLimit||microtime(true)>$end)throw new RuntimeException('Administration service timed out.');$state=proc_get_status($p);if(!$state['running']&&feof($pipes[1])){$done=true;break;}usleep(20000);}
    }finally{if(!$done)proc_terminate($p);foreach($pipes as$pipe)if(is_resource($pipe))fclose($pipe);proc_close($p);}
    $result=json_decode($output,true);if(!is_array($result)||empty($result['ok']))throw new RuntimeException(is_string($result['error']??null)?$result['error']:'Administration service is not installed. Run the NodeMin installer.');return $result;
}
