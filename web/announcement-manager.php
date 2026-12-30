<?php
// W5UOK edit 2026-12-30: native announcement endpoints; no external package execution.
declare(strict_types=1);define('NODEMIN',true);require __DIR__.'/app/Announcements.php';nm_headers();
$action=$_GET['action']??'';$method=$_SERVER['REQUEST_METHOD']??'GET';
try{
    $action=NmAnnouncements::action($action,$method);
    $settings=require __DIR__.'/app/settings.php';$auth=new NmAuth($settings['private_dir'],$settings['state_dir']);$auth->start();
    if(!$auth->valid($action===''||$action==='download_wav'||$method==='POST')){if($action!==''){http_response_code(403);nm_json(['ok'=>false,'error'=>'Sign in to NodeMin again.']);}session_write_close();header('Location: index.php',true,303);exit;}
    $config=nm_config($settings['private_dir'].'/config.json');if(!NmAnnouncements::allowed($config,$_SESSION['user'])){http_response_code(403);nm_json(['ok'=>false,'error'=>'Your NodeMin account is not authorized for Voice Announcements. Ask the administrator to grant access.']);}
    if($method==='POST'&&!$auth->csrf($_SERVER['HTTP_X_NODEMIN_CSRF']??null)){http_response_code(403);nm_json(['ok'=>false,'error'=>'Request expired. Refresh this page.']);}
    $csrf=$_SESSION['csrf'];$identity=['actor'=>$_SESSION['user'],'actor_version'=>$_SESSION['version']];session_write_close();
    if($action==='saved_wavs')nm_json(NmAnnouncements::wavLibrary());
    if($action==='download_wav'){$wav=NmAnnouncements::downloadWav($_GET['filename']??null);header('Content-Type: audio/wav');header('Content-Disposition: attachment; filename="'.$wav['name'].'"');header('Content-Length: '.$wav['size']);try{fpassthru($wav['stream']);}finally{fclose($wav['stream']);}exit;}
    if($action==='piper_generate'){$message=NmAnnouncements::generate($_POST,$settings['state_dir']);nm_json(['ok'=>true,'message'=>$message,'filename'=>trim($_POST['filename']).'.wav']);}
    if($action==='upload_mp3'){$name=NmAnnouncements::upload($_FILES['file']??[]);nm_json(['ok'=>true,'message'=>'Uploaded and converted '.$name.'. No audio was played.','filename'=>$name]);}
    if(in_array($action,['list_ul','list_cron','list_announcements'],true))nm_json(NmAnnouncements::service([...$identity,'operation'=>'list']));
    if($action==='list_mp3')nm_json(['ok'=>true,'files'=>NmAnnouncements::library()]);
    if($action==='list_nodes')nm_json(['ok'=>true,'nodes'=>nm_nodes($config)]);
    if(in_array($action,['announcement','globalplay','preview_play','run_announcement'],true)){
        $global=$action==='globalplay';$source=$action==='run_announcement'?'ul':'mp3';$request=$_POST;$request['source']=$source;
        $nodes=array_column(nm_nodes($config),'number');$r=NmAnnouncements::playbackRequest($request,$nodes,$global);
        if($source==='mp3'){$prepared=NmAnnouncements::preparePlayback($request,$settings['state_dir'],$global,$nodes);$r['prepared']=basename($prepared);$r['name']=$r['base'];}
        else $r['name']=$r['base'];
        $r['operation']=$action==='announcement'?'install':($source==='mp3'?'preview-play':'play');nm_json(NmAnnouncements::service([...$r,...$identity]));
    }
    if($action==='delete_file'){$file=$_POST['file']??null;if(!is_string($file)||!in_array($file,NmAnnouncements::library(),true))throw new InvalidArgumentException('Select a library file.');if(!unlink('/mp3/'.$file))throw new RuntimeException('Cannot remove that library file.');nm_json(['ok'=>true,'message'=>'Library file removed. Installed announcements were kept.']);}
    $operations=['delete_announcement'=>'delete-audio','toggle_cron'=>'toggle-schedule','update_announcement'=>'save-schedule','delete_cron'=>'delete-schedule'];
    if(isset($operations[$action])){$r=[];foreach(['name','file','node','scope','mode','min','hour','dom','month','dow','week','description','id']as$key)if(isset($_POST[$key]))$r[$key]=$_POST[$key];nm_json(NmAnnouncements::service([...$r,...$identity,'operation'=>$operations[$action]]));}
    if($action!=='')throw new InvalidArgumentException('Unknown announcement operation.');
}catch(InvalidArgumentException $e){http_response_code(422);nm_json(['ok'=>false,'error'=>$e->getMessage()]);}
catch(LogicException $e){http_response_code(405);nm_json(['ok'=>false,'error'=>$e->getMessage()]);}
catch(Throwable $e){http_response_code(503);nm_json(['ok'=>false,'error'=>$e->getMessage()]);}
?>
<!doctype html><html lang="en" data-theme="dark"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>NodeMin Voice Announcements</title><link rel="stylesheet" href="assets/nodemin.css?v=skywarn-header-1"><script src="assets/nodemin.js?v=sidebar-1" defer></script><script src="assets/announcements.js?v=native-1" defer></script><script src="assets/announcement-recorder.js?v=1" defer></script><script src="assets/announcement-download.js?v=native-1" defer></script><script src="assets/announcement-library.js?v=native-1" defer></script><script src="assets/recording-files.js?v=1" defer></script><script src="assets/recorder.js?v=formats-stage-1" defer></script>
<script src="assets/skywarn-alerts.js?v=1" defer></script></head><body class="nm-manager nm-announcements" data-view="voice-announcements"><div class="nm-manager-brand"><a href="index.php"><span class="brand-mark">N<span></span></span><span class="standalone-brand-text">NodeMin<small>STATION CONSOLE</small></span></a><?php require_once __DIR__.'/app/AlertDisplay.php';NmAlertDisplay::compact(); ?><!-- W5UOK edit 2026-12-29: header credit for Announcement Manager. --><strong>NodeMin Voice Announcements</strong><button type="button" id="theme-toggle" aria-label="Cycle Midnight, Dusk and Daylight themes">Switch theme</button></div><main>
<header><h1>NodeMin Voice Announcements</h1><p>Create, upload, schedule and play station announcements.</p><nav><a class="button" href="index.php?view=applications">Applications</a><a class="button" href="index.php">NodeMin overview</a></nav><p class="subtle">Playback can transmit on your selected radio node. Global playback can also reach its connected nodes. NodeMin login is required for every operation.</p></header>
<div id="announcement-session-note" class="notice error" hidden></div>
<?php require __DIR__.'/app/AnnouncementPanel.php'; ?>
<?php require __DIR__.'/app/VoiceRecorder.php'; ?>
<p class="subtle">Native NodeMin Voice Announcements by W5UOK. Archive important audio on your PC and periodically remove files you no longer need to conserve Pi storage.</p>
</main></body></html>
