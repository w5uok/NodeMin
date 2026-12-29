<?php
// W5UOK edit 2026-12-29: use the installed, independently authenticated Cockpit browser terminal.
if(!defined('NODEMIN')){http_response_code(404);exit;}
require_once __DIR__.'/Station.php';$available=is_file('/usr/share/cockpit/systemd/terminal.html')||is_file('/usr/share/cockpit/system/terminal.html');$terminal=$preview?'#':NmStation::terminalUrl((string)($_SERVER['SERVER_NAME']??'localhost'));
?>
<section class="panel"><p class="eyebrow">LINUX / SSH TERMINAL</p><h2>Browser terminal</h2><p>Open a terminal on this Pi through Cockpit. Sign in with your Linux username and password. Linux permissions and sudo apply to the commands you run.</p>
<?php if($available&&!$preview):?><a class="button primary" href="<?= nm_h($terminal) ?>" target="_blank" rel="noopener noreferrer">Open SSH Terminal</a><p class="caption">Opens the installed Cockpit terminal in its own browser page on HTTPS port 9090.</p><?php else:?><p class="notice">Cockpit Terminal is not detected on this installation.</p><?php endif;?>
<p class="caption">Node controls continue to use only your NodeMin website login. The Linux terminal uses the Linux account's own login.</p></section>
