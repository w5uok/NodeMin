<?php
// W5UOK edit 2026-12-29: native NodeMin File Loader & Editor, administrator-only and unlocked by password.
declare(strict_types=1);define('NODEMIN',true);require __DIR__.'/app/FileEditor.php';nm_headers();$post=($_SERVER['REQUEST_METHOD']??'GET')==='POST';
try{
    if(!in_array($_SERVER['REQUEST_METHOD']??'GET',['GET','HEAD','POST'],true)){http_response_code(405);exit;}
    $settings=require __DIR__.'/app/settings.php';$auth=new NmAuth($settings['private_dir'],$settings['state_dir']);$auth->start();
    if(!$auth->valid(!$post)){if($post){http_response_code(403);nm_json(['ok'=>false,'error'=>'Sign in to NodeMin again.']);}session_write_close();header('Location: index.php',true,303);exit;}
    $config=nm_config($settings['private_dir'].'/config.json');$user=$_SESSION['user'];
    if(!in_array($user,$config['user_admin_users']??[],true)){http_response_code(403);if($post)nm_json(['ok'=>false,'error'=>'NodeMin administrator access is required.']);exit('NodeMin administrator access is required.');}
    if($post){
        if(!$auth->csrf($_SERVER['HTTP_X_NODEMIN_CSRF']??null)){http_response_code(403);nm_json(['ok'=>false,'error'=>'Request expired. Refresh the page.']);}
        $pageId=$_SERVER['HTTP_X_NODEMIN_FILE_PAGE']??'';
        try{$page=nm_file_page($_SESSION,$pageId);}catch(RuntimeException $e){http_response_code(422);nm_json(['ok'=>false,'error'=>$e->getMessage()]);}
        $raw=file_get_contents('php://input',false,null,0,2097153);if(strlen($raw)>2097152)throw new RuntimeException('Request too large.');$r=json_decode($raw,true,32,JSON_THROW_ON_ERROR);if(!is_array($r))throw new RuntimeException('Invalid file request.');
        $request=['actor'=>$user,'actor_version'=>$_SESSION['version'],'session'=>hash('sha256',$_SESSION['csrf']."\0".$pageId),'grant'=>$page['grant']??''];foreach(['operation','group','name','text','etag','password']as$key)if(array_key_exists($key,$r))$request[$key]=$r[$key];
        $result=nm_file_request($request);if(isset($result['grant'])){$_SESSION['file_editor_pages'][$pageId]['grant']=$result['grant'];unset($result['grant']);}if(($request['operation']??'')==='lock')unset($_SESSION['file_editor_pages'][$pageId]['grant']);
        if(!empty($result['ok']))$_SESSION['active']=time();
        if(empty($result['ok']))http_response_code(422);session_write_close();nm_json($result);
    }
    if(($_SERVER['REQUEST_METHOD']??'GET')==='HEAD'){session_write_close();exit;}
    $csrf=$_SESSION['csrf'];$pageId=nm_file_new_page($_SESSION);session_write_close();
}catch(Throwable $e){http_response_code(503);if($post)nm_json(['ok'=>false,'error'=>$e->getMessage()]);exit('File Loader & Editor is unavailable. Check the NodeMin installation.');}
?>
<!doctype html><html lang="en" data-theme="dark"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>NodeMin File Loader &amp; Editor</title><link rel="stylesheet" href="assets/nodemin.css?v=file-search-2"><script src="assets/nodemin.js?v=sidebar-1" defer></script><script src="assets/file-editor.js?v=page-lock-3" defer></script></head>
<body class="nm-manager nm-files"><div class="nm-manager-brand"><a href="index.php">NodeMin <span>STATION CONSOLE</span></a><strong>File Loader &amp; Editor</strong><button type="button" class="button" id="theme-toggle">Switch theme</button></div><main>
<header><h1>NodeMin File Loader &amp; Editor</h1><p>ASL3 configuration and selected website text files, with line numbers and automatic backups.</p><nav><a class="button" href="index.php?view=applications">Applications</a><a class="button" href="system-manager.php">System Manager</a><a class="button" href="index.php">Overview</a></nav></header>
<form id="file-unlock" class="file-unlock"><input id="file-csrf" type="hidden" value="<?= nm_h($csrf) ?>"><input id="file-page" type="hidden" value="<?= nm_h($pageId) ?>"><label>Your current NodeMin password<input id="file-password" type="password" autocomplete="current-password" maxlength="72" required></label><button class="button primary" type="submit">Unlock editor</button><p class="caption">Administrator unlock lasts two hours, or until this page is closed, refreshed or left. Reopening requires your password again. Passwords and file contents are never included in the audit log.</p></form>
<p id="file-message" class="notice" role="status">Unlock to browse the allowed file locations.</p>
<div class="file-workspace" id="file-workspace" hidden>
<section class="file-browser"><h2>Files</h2><label for="file-group">Location</label><select id="file-group"></select><p class="caption" id="file-directory"></p><select id="file-list" size="12" aria-label="Files in selected location"></select><div class="button-row"><button type="button" id="file-open" class="button">Open selected</button><button type="button" id="file-refresh" class="button secondary">Refresh</button></div>
<details><summary>Upload a text file</summary><label for="file-upload">Choose a UTF-8 text file</label><input id="file-upload" type="file" accept=".conf,.ini,.txt,.php,.inc,.css"><button type="button" id="file-upload-button" class="button">Upload to this location</button><p class="caption">Up to 256 KiB / 20,000 lines. Website uploads replace listed existing files only. Replacements require confirmation and create a backup.</p></details><button type="button" id="file-lock" class="button secondary">Lock editor</button></section>
<section class="file-editor-panel"><div class="section-title"><h2 id="file-name">Choose a file</h2><span class="badge" id="file-dirty">Not open</span><button type="button" id="file-expand" class="button secondary" aria-pressed="false">Expand view</button></div><p class="caption" id="file-meta"></p>
<div class="file-tools"><label>Find<input id="file-find" type="search" maxlength="256" placeholder="Word, node*29326, or port?"></label><label class="file-match-case"><input id="file-match-case" type="checkbox">Match case</label><button type="button" id="file-find-next" class="button">Find next</button><label>Go to line<input id="file-line" type="number" min="1" value="1"></label><button type="button" id="file-go" class="button">Go</button></div>
<p class="caption file-search-help">Searches the whole file. * matches any characters on the same line; ? matches one character. Use \* or \? to find a literal wildcard. Find next wraps to the beginning. Go to line is also available.</p>
<div class="numbered-editor"><pre id="file-line-numbers" aria-hidden="true">1</pre><textarea id="file-text" aria-label="File contents" maxlength="262144" wrap="off" spellcheck="false" autocapitalize="off" autocomplete="off" disabled></textarea></div>
<div class="file-status"><span id="file-cursor">Line 1, column 1</span><span id="file-size">0 bytes</span></div>
<div class="button-row"><button type="button" id="file-save" class="button primary" disabled>Save changes</button><button type="button" id="file-download" class="button" disabled>Download draft</button><button type="button" id="file-reopen" class="button secondary" disabled>Reopen server file</button></div>
<p class="caption">Ctrl+S saves. Ctrl+F searches. Tab inserts spaces. Saving does not reload or restart ASL3. Existing file ownership and permissions are preserved. Backups are stored privately on the Pi.</p><p class="caption">Editing NodeMin’s managed stylesheet may cause the normal updater to stop for customization review. NodeMin PHP, credentials, system helpers and sudo rules cannot be edited here.</p>
</section></div></main></body></html>
