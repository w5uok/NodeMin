<?php
// W5UOK edit 2026-12-29: authenticated node operations; GET never changes a radio or favorites.
declare(strict_types=1);
define('NODEMIN',true);require __DIR__.'/app/core.php';require __DIR__.'/app/Auth.php';require __DIR__.'/app/NodeControls.php';nm_headers();
try{
    $settings=require __DIR__.'/app/settings.php';$auth=new NmAuth($settings['private_dir'],$settings['state_dir']);$auth->start();
    if(!$auth->valid(true)){http_response_code(403);nm_json(['error'=>'Sign in to NodeMin again.']);}
    $method=$_SERVER['REQUEST_METHOD']??'GET';if(!in_array($method,['GET','POST'],true)){http_response_code(405);header('Allow: GET, POST');nm_json(['error'=>'Use GET or POST.']);}
    $config=nm_config($settings['private_dir'].'/config.json');
    if($method==='GET'){
        session_write_close();$node=nm_select_node(nm_nodes($config),$_GET['node']??null);if(!$node)throw new RuntimeException('Configure a local node first.');$action=$_GET['action']??'';
        if($action==='lookup'){if(!is_string($_GET['target']??null))throw new InvalidArgumentException('Enter a remote node number.');nm_json(['ok'=>true,'entry'=>NmNodeControls::lookup($_GET['target'])]);}
        if($action==='favorites')nm_json(['ok'=>true,'favorites'=>NmNodeControls::favorites($node['number'],$settings['private_dir'])]);
        http_response_code(405);nm_json(['error'=>'Commands require POST.']);
    }
    if(!$auth->csrf($_POST['csrf']??null)){http_response_code(403);nm_json(['error'=>'Request expired. Refresh the page.']);}
    if(!NmNodeControlService::allowed($config,$_SESSION['user'])){http_response_code(403);nm_json(['error'=>'Your NodeMin account is not authorized for node controls.']);}
    if(($_POST['operation']??'')==='authorize'){
        $password=$_POST['current_password']??null;if(!is_string($password)||strlen($password)>72)throw new InvalidArgumentException('Enter your current NodeMin password.');NmNodeControls::authorize($password);unset($password);session_write_close();nm_json(['ok'=>true,'message'=>'Node controls enabled for up to 30 minutes.']);
    }
    $request=['actor'=>$_SESSION['user'],'actor_version'=>$_SESSION['version'],'token'=>$_SESSION['nm_control_token']??''];
    foreach(['operation','node','target','permanent','digits','control','request_id','label']as$key){$v=$_POST[$key]??'';if(!is_string($v))throw new InvalidArgumentException('Invalid form input.');$request[$key]=$v;}
    session_write_close();$r=NmNodeControls::backend($request);unset($r['token']);nm_json($r);
}catch(InvalidArgumentException $e){http_response_code(400);nm_json(['error'=>$e->getMessage()]);}
catch(Throwable $e){http_response_code(503);nm_json(['error'=>$e instanceof RuntimeException?$e->getMessage():'Node operation is temporarily unavailable.']);}
