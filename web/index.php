<?php
// W5UOK edit 2026-12-29: standalone NodeMin; no Supermon runtime dependency.
declare(strict_types=1);
define('NODEMIN',true);
require __DIR__.'/app/core.php';require __DIR__.'/app/Auth.php';require __DIR__.'/app/Asl.php';require __DIR__.'/app/Admin.php';require __DIR__.'/app/NodeControls.php';
nm_headers();$settings=require __DIR__.'/app/settings.php';$api=$_GET['api']??'';$method=$_SERVER['REQUEST_METHOD']??'GET';
try {
    $auth=new NmAuth($settings['private_dir'],$settings['state_dir']);$auth->start();
    if(!in_array($method,['GET','HEAD','POST'],true)){http_response_code(405);header('Allow: GET, HEAD, POST');exit;}
    $loginError='';
    if($method==='POST'){
        if(!$auth->csrf($_POST['csrf']??null)){http_response_code(403);exit('Request expired. Reload NodeMin and try again.');}
        // W5UOK edit 2026-12-29: every settings mutation requires current administrator credentials.
        if(in_array($_POST['action']??'',['admin','wireguard','network','skywarn','https'],true)&&$api===''){
            if(!$auth->valid()||!nm_admin_allowed(nm_config($settings['private_dir'].'/config.json'),(string)($_SESSION['user']??''))){http_response_code(403);exit('Administrator access required.');}
            try{if(($_POST['action']??'')==='https'&&(!is_string($_POST['operation']??null)||!str_starts_with($_POST['operation'],'https-')))throw new RuntimeException('Unknown HTTPS operation.');if(($_POST['action']??'')==='skywarn'&&($_POST['operation']??'')!=='skywarn-install')throw new RuntimeException('Unknown Skywarn operation.');if(($_POST['action']??'')==='network'&&(!is_string($_POST['operation']??null)||!str_starts_with($_POST['operation'],'network-')))throw new RuntimeException('Unknown network operation.');if(($_POST['action']??'')==='wireguard'&&(!is_string($_POST['operation']??null)||!str_starts_with($_POST['operation'],'wireguard-')))throw new RuntimeException('Unknown WireGuard operation.');$result=nm_admin_update($auth,nm_config($settings['private_dir'].'/config.json'),$_POST);if(in_array($_POST['action']??'',['wireguard','network','skywarn','https'],true)){session_write_close();nm_json($result);}if(!empty($result['signed_out'])){$auth->logout();header('Location: index.php',true,303);exit;}$_SESSION['admin_notice']=$result['message'];}
            catch(Throwable $e){if(in_array($_POST['action']??'',['wireguard','network','skywarn','https'],true)){session_write_close();http_response_code(503);nm_json(['error'=>$e instanceof RuntimeException?$e->getMessage():'WireGuard request failed.']);}$_SESSION['admin_notice']=$e instanceof RuntimeException?$e->getMessage():'Administration update failed.';}
            session_write_close();header('Location: index.php?view=settings',true,303);exit;
        }
        if(($_POST['action']??'')==='logout'){if(!empty($_SESSION['nm_manager_audited'])&&$auth->valid()){try{require_once __DIR__.'/app/Manager.php';NmManager::report('audit',['action'=>'append','event'=>'firewall_logout','ip'=>(string)($_SERVER['REMOTE_ADDR']??''),'browser'=>'NodeMin user '.($_SESSION['user']??'')]);}catch(Throwable){error_log('NodeMin manager logout audit unavailable.');}}$auth->logout();header('Location: index.php',true,303);exit;}
        if(($_POST['action']??'')!=='login'||$api!==''){http_response_code(405);exit;}
        if($auth->login($_POST['username']??null,$_POST['password']??null)){
            session_write_close();header('Location: index.php',true,303);exit;
        }
        $loginError='Login failed or temporarily limited. Check your credentials or try again in 15 minutes.';http_response_code(403);
    }
    if(!$auth->valid($api==='')){
        if($api!==''){http_response_code(403);nm_json(['authorized'=>false,'error'=>'NodeMin login required.']);}
        $token=$_SESSION['csrf'];session_write_close();require __DIR__.'/app/login.php';exit;
    }
    $user=$_SESSION['user'];$csrf=$_SESSION['csrf'];$adminNotice=$_SESSION['admin_notice']??'';unset($_SESSION['admin_notice']);session_write_close();
    if($method==='HEAD')exit;
    if($api==='session')nm_json(['authorized'=>true]);
    if($api==='health')nm_json(nm_health());
    if($api==='weather-alerts'){require_once __DIR__.'/app/SkywarnAlerts.php';nm_json(NmSkywarnAlerts::report($settings['state_dir'].'/cache'));}
    // W5UOK edit 2026-12-29: port helper errors do not suppress independent host readings.
    if($api==='station'){require_once __DIR__.'/app/Station.php';$ports=[];$portError=null;try{$r=NmNodeControls::backend(['operation'=>'host-info','actor'=>$user,'actor_version'=>$_SESSION['version'],'session_id'=>session_id()]);$ports=$r['ports']??[];}catch(Throwable){$portError='Service-port lookup is temporarily unavailable.';}nm_json([...NmStation::report($settings['state_dir'],$ports),'ports_error'=>$portError]);}
    $config=nm_config($settings['private_dir'].'/config.json');$nodes=nm_nodes($config);$selected=nm_select_node($nodes,$_GET['node']??null);
    foreach(['station_name','callsign','location','weather_zip','weather_label']as$key)if(is_string($config['station'][$key]??null))$settings[$key]=$config['station'][$key];
    if($api==='lsnodes'){
        if(!$selected){http_response_code(409);nm_json(['error'=>'Configure a local node first.']);}
        require_once __DIR__.'/app/LsNodes.php';$r=NmNodeControls::backend(['operation'=>'lsnodes-report','node'=>$selected['number'],'actor'=>$user,'actor_version'=>$_SESSION['version'],'session_id'=>session_id()]);nm_json(NmLsNodes::normalize($r,$config));
    }
    if($api==='weather'){require_once __DIR__.'/app/Weather.php';nm_json(NmWeather::report($config,$settings['state_dir']));}
    if($api==='https'){if(!nm_admin_allowed($config,$user)){http_response_code(403);nm_json(['error'=>'Administrator access required.']);}nm_json(nm_admin_update($auth,$config,['operation'=>'https-status']));}
    if($api==='skywarn'){if(!nm_admin_allowed($config,$user)){http_response_code(403);nm_json(['error'=>'Administrator access required.']);}nm_json(nm_admin_update($auth,$config,['operation'=>'skywarn-status']));}
    if($api==='network'){if(!nm_admin_allowed($config,$user)){http_response_code(403);nm_json(['error'=>'Administrator access required.']);}nm_json(nm_admin_update($auth,$config,['operation'=>'network-status']));}
    if($api==='wireguard'){if(!nm_admin_allowed($config,$user)){http_response_code(403);nm_json(['error'=>'Administrator access required.']);}nm_json(nm_admin_update($auth,$config,['operation'=>'wireguard-status']));}
    if($api==='node'){
        if(!$selected){http_response_code(409);nm_json(['error'=>'No ASL3 node is configured in NodeMin.']);}
        nm_json(nm_asl_snapshot($config,$selected['number'],$settings['state_dir']));
    }
    if($api!==''){http_response_code(404);nm_json(['error'=>'Unknown endpoint.']);}
    $view=$_GET['view']??'overview';if(!is_string($view)||!in_array($view,['overview','links','diagnostics','lsnodes','radio','applications','settings','terminal','asterisk','help'],true)){http_response_code(404);exit('Page not found.');}
    if($view==='asterisk'&&!in_array($user,$config['user_admin_users']??[],true)&&!in_array($user,$config['system_manager_users']??[],true)){http_response_code(403);exit('Asterisk administration access is required.');}
    $model=['settings'=>$settings,'nodes'=>$nodes,'selected'=>$selected,'health'=>nm_health(),'applications'=>nm_applications(),'preview'=>false,'user'=>$user,'csrf'=>$csrf];
    $model['admin']=nm_admin_allowed($config,$user);$model['admin_notice']=$adminNotice;if($model['admin'])$model['admin_users']=array_keys($auth->users);
    $module=$_GET['module']??'';$model['settings_module']=is_string($module)&&in_array($module,['wireguard','network','skywarn','https'],true)?$module:'';
    nm_render($model,$view);
}catch(Throwable $error){
    http_response_code(503);
    if($api!=='')nm_json(['error'=>$error instanceof RuntimeException?$error->getMessage():'Status is temporarily unavailable.']);
    echo '<!doctype html><html lang="en"><meta charset="utf-8"><title>NodeMin setup</title><link rel="stylesheet" href="assets/nodemin.css"><body><main class="login-card"><span class="brand-mark">N</span><h1>NodeMin setup</h1><p>'.nm_h($error instanceof RuntimeException?$error->getMessage():'Check the server configuration.').'</p><p>Use the setup instructions in the NodeMin package.</p></main></body></html>';
}
