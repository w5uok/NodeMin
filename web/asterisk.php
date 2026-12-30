<?php
// W5UOK edit 2026-12-29: NodeMin-only authenticated bridge to the fixed native Asterisk helper.
declare(strict_types=1);define('NODEMIN',true);require __DIR__.'/app/core.php';require __DIR__.'/app/Auth.php';require __DIR__.'/app/Manager.php';nm_headers();
try{
    $method=$_SERVER['REQUEST_METHOD']??'GET';if(!in_array($method,['GET','HEAD','POST'],true)){http_response_code(405);exit;}
    $settings=require __DIR__.'/app/settings.php';$auth=new NmAuth($settings['private_dir'],$settings['state_dir']);$auth->start();
    if(!$auth->valid($method==='GET'&&($_GET['format']??'')!=='json')){if($method==='POST'||($_GET['format']??'')==='json'){http_response_code(403);nm_json(['ok'=>false,'error'=>'Sign in to NodeMin again.']);}session_write_close();header('Location: index.php',true,303);exit;}
    $config=nm_config($settings['private_dir'].'/config.json');$user=$_SESSION['user'];
    if(!in_array($user,$config['user_admin_users']??[],true)&&!in_array($user,$config['system_manager_users']??[],true)){http_response_code(403);nm_json(['ok'=>false,'error'=>'Asterisk administration access is required.']);}
    if($method==='HEAD'){session_write_close();exit;}
    if($method==='GET'&&($_GET['format']??'')!=='json'){session_write_close();header('Location: index.php?view=asterisk',true,303);exit;}
    $r=['operation'=>'status'];if($method==='POST'){
        if(!$auth->csrf($_SERVER['HTTP_X_NODEMIN_CSRF']??null)){http_response_code(403);nm_json(['ok'=>false,'error'=>'Request expired. Refresh the page.']);}
        $raw=file_get_contents('php://input',false,null,0,8193);if(strlen($raw)>8192)throw new RuntimeException('Request too large.');$input=json_decode($raw,true,16,JSON_THROW_ON_ERROR);if(!is_array($input))throw new RuntimeException('Invalid request.');
        foreach(['operation','command','action','password','confirm']as$k)if(array_key_exists($k,$input))$r[$k]=$input[$k];$_SESSION['active']=time();
    }
    $r['actor']=$user;$r['actor_version']=$_SESSION['version'];session_write_close();nm_json(NmManager::report('asterisk',$r));
}catch(Throwable $e){http_response_code(422);nm_json(['ok'=>false,'error'=>$e instanceof RuntimeException?$e->getMessage():'Asterisk request could not be completed.']);}
