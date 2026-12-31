<?php
// W5UOK edit 2026-12-30: full upstream Skywarn dashboard in a NodeMin-themed, authenticated workspace.
declare(strict_types=1);
define('NODEMIN',true);
require __DIR__.'/app/core.php';require __DIR__.'/app/Auth.php';
nm_headers();
header("Content-Security-Policy: default-src 'none'; script-src 'self'; style-src 'self'; connect-src 'self'; frame-src 'self'; base-uri 'none'; frame-ancestors 'self'; form-action 'self'");
header('Permissions-Policy: microphone=(), camera=()');
$check=isset($_GET['check']);$method=$_SERVER['REQUEST_METHOD']??'GET';
if(!in_array($method,['GET','HEAD'],true)){http_response_code(405);header('Allow: GET, HEAD');exit;}
try{
 $settings=require __DIR__.'/app/settings.php';$auth=new NmAuth($settings['private_dir'],$settings['state_dir']);$auth->start();
 if(!$auth->valid(!$check||($_GET['activity']??'')==='1')){session_write_close();if($check){http_response_code(401);exit;}header('Location: index.php',true,303);exit;}
 $config=nm_config($settings['private_dir'].'/config.json');
 if(!in_array($_SESSION['user'],$config['user_admin_users']??[],true)){session_write_close();http_response_code(403);exit('NodeMin administrator access required.');}
 session_write_close();if($check||$method==='HEAD')exit;
 $page=$_GET['page']??'dashboard';
 $destinations=['dashboard'=>'/skywarnplus-ng/','configuration'=>'/skywarnplus-ng/configuration'];
 if(!is_string($page)||!isset($destinations[$page])){http_response_code(400);exit('Unknown Skywarn page.');}
 $skywarnPath=$destinations[$page];
}catch(Throwable $e){http_response_code(503);exit('Skywarn workspace unavailable. Check the NodeMin installation.');}
?>
<!doctype html><html lang="en" data-theme="dark"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>SkywarnPlus-NG / NodeMin</title><link rel="stylesheet" href="assets/nodemin.css"><link rel="stylesheet" href="assets/skywarn-dashboard.css"><script src="assets/nodemin.js" defer></script><script src="assets/skywarn-dashboard.js?v=configure-1" defer></script></head>
<body class="nm-manager nm-skywarn-workspace"><div class="nm-manager-brand"><a href="index.php"><span class="brand-mark">N<span></span></span><span class="standalone-brand-text">NodeMin<small>STATION CONSOLE</small></span></a><strong>SkywarnPlus-NG</strong><button type="button" id="theme-toggle" class="button">Switch theme</button></div>
<main class="nm-skywarn-main"><nav class="button-row"><a class="button" href="index.php?view=applications">Applications</a><a class="button" href="/skywarnplus-ng/" target="sw-frame">Skywarn dashboard</a><a class="button" href="/skywarnplus-ng/configuration" target="sw-frame">Configure Skywarn</a><a class="button" href="index.php?view=settings&amp;module=skywarn">NodeMin integration settings</a><a class="button" href="/skywarnplus-ng/" target="_blank" rel="noopener noreferrer">Original Skywarn dashboard</a></nav><p class="caption" id="sw-frame-message" role="status">Sign in with your Skywarn account to configure counties, nodes, voices and announcements. Your NodeMin login does not sign you in to Skywarn.</p><iframe id="sw-frame" name="sw-frame" title="SkywarnPlus-NG dashboard with NodeMin theme" src="<?= nm_h($skywarnPath) ?>" referrerpolicy="same-origin"></iframe><p class="caption">SkywarnPlus-NG by <a href="https://github.com/hardenedpenguin/SkywarnPlus-NG" target="_blank" rel="noopener noreferrer">Jory A. Pratt / hardenedpenguin</a>, based on SkywarnPlus by Mason Nelson, N5LSN / WRKF394. Thank you to the developers. This workspace changes appearance only.</p></main></body></html>
