<?php
// W5UOK edit 2026-12-29: compact NodeMin Voice Announcements workspace; installed backend and playback unchanged.
declare(strict_types=1);
define('NODEMIN',true);
require __DIR__.'/app/Announcements.php';
nm_headers();
$requested=$_GET['action']??'';$method=$_SERVER['REQUEST_METHOD']??'GET';
try{$action=NmAnnouncements::action($requested,$method);}
catch(InvalidArgumentException){http_response_code(404);exit('Unknown announcement operation.');}
catch(LogicException $e){http_response_code(405);header('Allow: '.(is_string($requested)&&in_array($requested,NmAnnouncements::WRITERS,true)?'POST':'GET'));exit(nm_h($e->getMessage()));}
try{
    $settings=require __DIR__.'/app/settings.php';$auth=new NmAuth($settings['private_dir'],$settings['state_dir']);$auth->start();
    if(!$auth->valid($action===''||$action==='download_wav'||$method==='POST')){
        if($action!==''){http_response_code(403);nm_json(['error'=>'Sign in to NodeMin again.']);}
        session_write_close();header('Location: index.php',true,303);exit;
    }
    $config=nm_config($settings['private_dir'].'/config.json');
    if(!NmAnnouncements::allowed($config,$_SESSION['user'])){http_response_code(403);exit('Your NodeMin account is not authorized for Announcement Manager. Ask the administrator to update announcement_manager_users in /etc/nodemin/config.json.');}
    if($method==='POST'&&!$auth->csrf($_SERVER['HTTP_X_NODEMIN_CSRF']??null)){http_response_code(403);exit('Request expired. Refresh Announcement Manager and try again.');}
    $csrf=$_SESSION['csrf'];session_write_close();
    if($action==='saved_wavs'){nm_json(NmAnnouncements::wavLibrary());}
    // W5UOK edit 2026-12-30: direct WAV download keeps the same NodeMin login and announcement role checks.
    if($action==='download_wav'){
        try{$wav=NmAnnouncements::downloadWav($_GET['filename']??null);}catch(InvalidArgumentException $e){http_response_code(404);header('Content-Type: text/plain; charset=utf-8');exit($e->getMessage());}
        header('Content-Type: audio/wav');header('Content-Disposition: attachment; filename="'.$wav['name'].'"');header('Content-Length: '.$wav['size']);header('Cache-Control: private, no-store');
        try{fpassthru($wav['stream']);}finally{fclose($wav['stream']);}exit;
    }
    // W5UOK edit 2026-12-29: generate a WAV with installed Piper, not obsolete asl-tts -F flags.
    if($action==='piper_generate'){
        header('Content-Type: text/plain; charset=utf-8');
        try{echo NmAnnouncements::generate($_POST,$settings['state_dir']);}
        catch(InvalidArgumentException $e){http_response_code(422);echo $e->getMessage();}
        catch(RuntimeException $e){http_response_code(503);echo $e->getMessage();}
        exit;
    }
    if($action==='jquery'){$path=NmAnnouncements::jquery();if(!$path)throw new RuntimeException('Install Debian libjs-jquery first.');header('Content-Type: application/javascript; charset=utf-8');readfile($path);exit;}
    // W5UOK edit 2026-12-29: send only a validated, compatible audio basename to the existing playback helper.
    if(in_array($action,['run_announcement','globalplay'],true)){
        header('Content-Type: text/plain; charset=utf-8');
        try{echo NmAnnouncements::requestPlayback($_POST,$settings['state_dir'],$action==='globalplay');}
        catch(InvalidArgumentException $e){http_response_code(422);header('Content-Type: text/plain; charset=utf-8');exit($e->getMessage());}
        catch(RuntimeException $e){http_response_code(503);header('Content-Type: text/plain; charset=utf-8');exit($e->getMessage());}
        exit;
    }
    if($action!==''){
        $path=NmAnnouncements::DIRECTORY.'/'.$action.'.php';
        if(!is_file($path))throw new RuntimeException('This announcement operation is not installed.');
        // This constant is set only after the real NodeMin session, role and CSRF checks above.
        // Existing direct backend URLs keep their original Supermon/Allmon3 authentication.
        define('ANNOUNCEMENT_MGR_AUTH_CHECKED',true);
        unset($config,$auth,$csrf);
        require $path;exit;
    }
    if(!NmAnnouncements::jquery())throw new RuntimeException('Install Debian libjs-jquery first.');
    $nonce=bin2hex(random_bytes(16));$panel=NmAnnouncements::panel($nonce);
    header("Content-Security-Policy: default-src 'none'; script-src 'self' 'nonce-".$nonce."'; style-src 'self' 'unsafe-inline'; connect-src 'self'; worker-src 'self'; media-src 'self' blob:; base-uri 'none'; frame-ancestors 'self'; form-action 'self'");
}catch(Throwable $e){http_response_code(503);exit('Announcement Manager is unavailable. Check its installation and the NodeMin configuration.');}
?>
<!doctype html><html lang="en" data-theme="dark"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>NodeMin Voice Announcements</title><link rel="stylesheet" href="assets/nodemin.css?v=skywarn-header-1"><script src="assets/nodemin.js?v=sidebar-1" defer></script><script src="announcement-manager.php?action=jquery"></script><script src="assets/announcement-recorder.js?v=1" defer></script><script src="assets/announcement-download.js?v=4" defer></script><script src="assets/announcement-library.js?v=2" defer></script><script src="assets/recording-files.js?v=1" defer></script><script src="assets/recorder.js?v=formats-stage-1" defer></script>
<script nonce="<?= nm_h($nonce) ?>">
'use strict';
jQuery.ajaxSetup({beforeSend:function(xhr,settings){const target=new URL(settings.url,location.href);if(target.origin===location.origin&&target.pathname==='/nodemin/announcement-manager.php'){xhr.setRequestHeader('X-NodeMin-CSRF',<?= json_encode($csrf,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?>);if(target.searchParams.get('action')==='piper_generate')document.getElementById('generate_tts').disabled=true;}}});
jQuery(document).ajaxComplete(function(event,xhr,settings){if(new URL(settings.url,location.href).searchParams.get('action')==='piper_generate')document.getElementById('generate_tts').disabled=false;});
jQuery(document).ajaxError(function(event,xhr,settings){const action=new URL(settings.url,location.href).searchParams.get('action');const note=document.getElementById('announcement-session-note');if(xhr.status===403){note.hidden=false;note.textContent='Your NodeMin session expired or access changed. Sign in to NodeMin, then refresh this page before trying again.';}if(action==='piper_generate'){const status=document.getElementById('tts_status');status.textContent=xhr.responseText||'Speech generation failed. Try again.';status.style.color='var(--danger)';}else if(['run_announcement','globalplay'].includes(action)&&xhr.status!==403){note.hidden=false;note.textContent=xhr.responseText||'Playback could not be started. Check the selected file and node.';}});
</script><script src="assets/skywarn-alerts.js?v=1" defer></script></head><body class="nm-manager nm-announcements" data-view="voice-announcements"><div class="nm-manager-brand"><a href="index.php"><span class="brand-mark">N<span></span></span><span class="standalone-brand-text">NodeMin<small>STATION CONSOLE</small></span></a><?php require_once __DIR__.'/app/AlertDisplay.php';NmAlertDisplay::compact(); ?><!-- W5UOK edit 2026-12-29: header credit for Announcement Manager. --><strong>NodeMin Voice Announcements</strong><button type="button" id="theme-toggle" aria-label="Cycle Midnight, Dusk and Daylight themes">Switch theme</button></div><main>
<header><h1>NodeMin Voice Announcements</h1><p>Create, upload, schedule and play station announcements.</p><nav><a class="button" href="index.php?view=applications">Applications</a><a class="button" href="index.php">NodeMin overview</a></nav><p class="subtle">Playback can transmit on your selected radio node. Global playback can also reach its connected nodes. NodeMin login is required for every operation.</p></header>
<div id="announcement-session-note" class="notice error" hidden></div>
<?= $panel ?>
<?php require __DIR__.'/app/VoiceRecorder.php'; ?>
<p class="subtle">Announcement backend and original interface by N5AD. NodeMin layout and integration by W5UOK.</p>
</main></body></html>
