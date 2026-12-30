<?php
// W5UOK edit 2026-12-29: native NodeMin terminal with Linux SSH password authentication.
if(!defined('NODEMIN')){http_response_code(404);exit;}
$available=is_file('/etc/nodemin/terminal.json');$linux='';
if($available){$options=json_decode(nm_read('/etc/nodemin/terminal.json',4096),true);$linux=$options['default_username']??'';}
if(!is_string($linux)||!preg_match('/^[a-z_][a-z0-9_-]{0,31}$/D',$linux))$linux='';
?>
<section class="panel terminal-panel"><p class="eyebrow">LINUX / SSH</p><h2>Pi terminal</h2>
<p>Connect to this Pi using your Linux username. Enter your Pi password at the SSH prompt below. This is normally the same account password you use for sudo.</p>
<form id="terminal-connect-form" class="terminal-connect-form"><input type="hidden" id="terminal-csrf" value="<?= nm_h($model['csrf']??'') ?>"><label for="terminal-username">Pi Linux username<input id="terminal-username" name="username" autocomplete="username" maxlength="32" pattern="[a-z_][a-z0-9_-]{0,31}" value="<?= nm_h($linux) ?>" required></label><div class="button-row"><button id="terminal-connect" class="button primary" type="submit" <?= !$available||$preview?'disabled':'' ?>>Connect terminal</button><button id="terminal-disconnect" class="button secondary" type="button" disabled>Disconnect</button></div></form>
<p id="terminal-status" class="notice" role="status"><?= $preview?'Offline layout preview.':($available?'Ready. Connect to open the Pi SSH login.':'Terminal backend is not installed. Run sudo sh terminal-install.sh from the complete NodeMin package.') ?></p>
<div id="terminal-screen" aria-label="Interactive Pi SSH terminal"></div>
<p class="caption">Linux permissions apply. Use sudo inside the terminal when needed. Passwords and terminal contents are not saved by NodeMin. One terminal can be open at a time; leaving this page disconnects it. A terminal connection lasts up to one hour while your NodeMin login remains valid.</p></section>
