<?php
// W5UOK edit 2026-12-29: session-bound web bridge to the fixed root file helper; passwords never persist in the browser.
declare(strict_types=1);if(!defined('NODEMIN')){http_response_code(404);exit;}
require_once __DIR__.'/core.php';require_once __DIR__.'/Auth.php';
// W5UOK edit 2026-12-29: isolate unlock grants by page; a reopened page always starts locked.
function nm_file_new_page(array &$session,?int $now=null):string{
    $now??=time();$pages=is_array($session['file_editor_pages']??null)?$session['file_editor_pages']:[];
    foreach($pages as$id=>$page)if(!is_array($page)||$now-($page['opened']??0)>86400)unset($pages[$id]);
    while(count($pages)>=16)unset($pages[array_key_first($pages)]);
    $id=bin2hex(random_bytes(32));$pages[$id]=['opened'=>$now];$session['file_editor_pages']=$pages;unset($session['file_editor_grant']);return $id;
}
function nm_file_page(array $session,mixed $id):array{
    if(!is_string($id)||preg_match('/^[a-f0-9]{64}$/D',$id)!==1||!is_array($session['file_editor_pages'][$id]??null))throw new RuntimeException('This editor page is no longer active. Reload it and unlock again.');
    return $session['file_editor_pages'][$id];
}
function nm_file_request(array $request):array{
    $raw=json_encode($request,JSON_THROW_ON_ERROR);if(strlen($raw)>2097152)throw new RuntimeException('File request too large.');
    $p=proc_open(['/usr/bin/sudo','-n','/usr/local/sbin/nodemin-files'],[0=>['pipe','r'],1=>['pipe','w'],2=>['file','/dev/null','w']],$pipes);if(!is_resource($p))throw new RuntimeException('File service unavailable.');$done=false;$out='';
    try{if(fwrite($pipes[0],$raw)!==strlen($raw))throw new RuntimeException('Cannot send file request.');fclose($pipes[0]);stream_set_blocking($pipes[1],false);$deadline=microtime(true)+15;
        while(true){$out.=(string)stream_get_contents($pipes[1],65536);if(strlen($out)>2097152||microtime(true)>$deadline)throw new RuntimeException('File service response timed out or exceeded its limit.');$state=proc_get_status($p);if(!$state['running']&&feof($pipes[1])){$done=true;break;}usleep(10000);}
    }finally{if(!$done)proc_terminate($p);foreach($pipes as$f)if(is_resource($f))fclose($f);proc_close($p);}
    $r=json_decode($out,true,32);if(!is_array($r))throw new RuntimeException('Install the native file editor backend first.');return $r;
}
