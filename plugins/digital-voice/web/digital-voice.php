<?php
// W5UOK edit 2026-12-30: NodeMin Digital Voice, disabled by default; no radio operations.
declare(strict_types=1);
define('NODEMIN',true);
require __DIR__.'/app/core.php';require __DIR__.'/app/Auth.php';
require __DIR__.'/digital-voice/Status.php';
nm_headers();header('Permissions-Policy: microphone=(), camera=()');
$json=($_GET['format']??'')==='json';$method=$_SERVER['REQUEST_METHOD']??'GET';
if(!in_array($method,['GET','HEAD'],true)){http_response_code(405);header('Allow: GET, HEAD');exit;}
try{
    $settings=require __DIR__.'/app/settings.php';$auth=new NmAuth($settings['private_dir'],$settings['state_dir']);$auth->start();
    if(!$auth->valid(!$json)){session_write_close();if($json){http_response_code(401);nm_json(['error'=>'Sign in to NodeMin to continue.']);}header('Location: index.php',true,303);exit;}
    $config=nm_config($settings['private_dir'].'/config.json');
    if(!in_array($_SESSION['user'],$config['user_admin_users']??[],true)){session_write_close();http_response_code(403);if($json)nm_json(['error'=>'NodeMin administrator access required.']);exit('NodeMin administrator access required.');}
    session_write_close();if($method==='HEAD')exit;
    $preview=!$json&&($_GET['preview']??'')==='1';
    $enabled=!$preview&&NmDigitalVoiceStatus::enabled($settings['private_dir'].'/digital-voice.json');
    $status=$preview?NmDigitalVoiceStatus::example():($enabled?NmDigitalVoiceStatus::snapshot($settings['state_dir'].'/digital-voice'):NmDigitalVoiceStatus::blank());
    if($json)nm_json(['enabled'=>$enabled,'status'=>$status]);
    require __DIR__.'/digital-voice/View.php';nm_dv_render($status,$enabled,$preview);
}catch(Throwable $e){http_response_code(503);if($json)nm_json(['error'=>'Digital Voice status is unavailable.']);echo 'Digital Voice is unavailable. Check the plugin installation and NodeMin configuration.';}
