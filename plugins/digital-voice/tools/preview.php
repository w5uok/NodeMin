<?php
// W5UOK edit 2026-12-30: explicitly offline preview; no system probes, sockets or audio.
declare(strict_types=1);if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
define('NODEMIN',true);require dirname(__DIR__,3).'/web/app/core.php';require dirname(__DIR__).'/web/digital-voice/Status.php';require dirname(__DIR__).'/web/digital-voice/View.php';
$root=dirname(__DIR__).'/preview';foreach(['assets','digital-voice'] as $dir)if(!is_dir($root.'/'.$dir))mkdir($root.'/'.$dir,0755,true);
copy(dirname(__DIR__,3).'/web/assets/nodemin.css',$root.'/assets/nodemin.css');
foreach(['dashboard.css','dashboard.js'] as $f)copy(dirname(__DIR__).'/web/digital-voice/'.$f,$root.'/digital-voice/'.$f);
$status=NmDigitalVoiceStatus::example();
ob_start();nm_dv_render($status,false,true);file_put_contents($root.'/index.html',ob_get_clean());
echo "Offline preview written. No live data was read.\n";
