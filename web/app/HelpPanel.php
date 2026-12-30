<?php
// W5UOK edit 2026-12-29: searchable internal help; only explicit reference links leave NodeMin.
if(!defined('NODEMIN')){http_response_code(404);exit;}require_once __DIR__.'/HelpData.php';$commands=nm_help_commands();$topics=nm_help_topics();
?>
<div id="help-workspace">
<section class="panel help-toolbar"><p class="eyebrow">HELP / QUICK REFERENCE</p><h2>Find the command. Understand what it does.</h2><p class="muted">Search these built-in commands and notes without leaving NodeMin. Nothing runs when you search or copy a command.</p>
<form id="help-filter-form" role="search"><label for="help-query">Search this Help page</label><div class="help-search-row"><input id="help-query" type="search" maxlength="160" placeholder="Try microphone, registration, backup or rpt stats" autocomplete="off"><label for="help-context" class="sr-only">Command location</label><select id="help-context"><option value="">All command locations</option><option>Linux terminal</option><option>Asterisk CLI</option><option>Radio DTMF</option></select><button id="help-clear" type="button" class="button secondary">Clear</button></div></form>
<p id="help-results" class="caption" role="status"><?= count($commands) ?> commands and <?= count($topics) ?> troubleshooting topics.</p><p id="help-copy-message" class="caption" role="status"></p><input id="help-copy-fallback" class="help-copy-fallback" aria-label="Command to copy manually" readonly hidden>
<nav class="button-row" aria-label="Help sections"><a class="button secondary" href="#help-commands">Commands</a><a class="button secondary" href="#help-troubleshooting">Troubleshooting</a><a class="button secondary" href="#help-files">Files &amp; ports</a><a class="button secondary" href="#help-glossary">Glossary</a><a class="button secondary" href="#help-online">Manuals &amp; AI</a></nav>
<noscript><p class="notice">All help is shown below. Enable JavaScript for filtering and copy buttons; manuals remain available.</p></noscript></section>
<section class="panel" id="help-commands" data-help-section><div class="section-title"><h2>ASL3 command reference</h2><span class="badge neutral">Reference only</span></div><p class="caption">Replace NODE with your local node number, REMOTE with the destination number and FILE with a sound base name. The Where column tells you where to enter each command. Copy does not execute it.</p><p class="caption">For the full command list on your installed version, use <code>core show help rpt</code> inside Asterisk. Package and driver availability varies. NodeMin's diagnostic console supports a smaller set of read-only reports; use the Pi terminal for other commands.</p>
<div class="button-row"><a class="button" href="index.php?view=asterisk">Asterisk page</a><a class="button secondary" href="index.php?view=terminal">Pi terminal</a></div>
<div class="table-scroll"><table class="help-command-table"><thead><tr><th>Where / Effect</th><th>Command</th><th>Purpose &amp; notes</th><th>Reference</th></tr></thead><tbody>
<?php foreach($commands as$i=>[$context,$effect,$command,$description,$note,$url]): ?><tr data-help-item data-help-kind="command" data-help-context="<?= nm_h($context) ?>"><td><strong><?= nm_h($context) ?></strong><span class="help-effect"><?= nm_h($effect) ?></span></td><td><code id="help-command-<?= $i ?>"><?= nm_h($command) ?></code><button type="button" class="button secondary help-copy" data-help-copy="help-command-<?= $i ?>" aria-label="Copy <?= nm_h($command) ?>" hidden>Copy</button></td><td><?= nm_h($description) ?><small><?= nm_h($note) ?></small></td><td><a href="<?= nm_h($url) ?>" target="_blank" rel="noopener noreferrer">Manual</a></td></tr><?php endforeach; ?>
</tbody></table></div></section>
<section class="panel" id="help-troubleshooting" data-help-section><h2>Troubleshooting &amp; login help</h2><div class="help-topics"><?php foreach($topics as[$title,$answer,$url,$label]):?><details data-help-item data-help-kind="topic"><summary><?= nm_h($title) ?></summary><p><?= nm_h($answer) ?></p><?php if($url!==''):?><a class="text-link" href="<?= nm_h($url) ?>"><?= nm_h($label) ?> <?= nm_icon('arrow') ?></a><?php endif;?></details><?php endforeach;?></div></section>
<section class="panel" id="help-files" data-help-section><h2>Important files &amp; ports</h2><p class="caption">Includes may hold part of a configuration. Actual ports can be customized; these are common defaults, not a scan of this server.</p><div class="table-scroll"><table class="help-command-table"><thead><tr><th>File / default port</th><th>Used for</th></tr></thead><tbody>
<?php foreach([
['/etc/asterisk/rpt.conf','Node behavior, functions, timers and local node entries.'],
['/etc/asterisk/iax.conf','IAX clients, connection authentication and UDP bind port.'],
['/etc/asterisk/rpt_http_registrations.conf','AllStarLink HTTP registration credentials.'],
['/etc/asterisk/manager.conf','AMI accounts and interface settings.'],
['/etc/asterisk/extensions.conf','Dialplan contexts for incoming clients.'],
['/etc/asterisk/simpleusb.conf / usbradio.conf','Radio-driver configuration and tuning, as applicable.'],
['/etc/nodemin/config.json','Private NodeMin station and application connection settings.'],
['/etc/nodemin/users.json','Private NodeMin password hashes and account versions.'],
['4569 / UDP','Common IAX audio port; router and firewall must match the chosen port.'],
['5038 / TCP','Common AMI port; keep management access local or appropriately restricted.'],
['443 / TCP','HTTPS browser connection, microphone permissions and secure web access.'],
['22 / TCP','Common SSH port; use this server\'s configured port if different.'],
]as[$file,$purpose]):?><tr data-help-item data-help-kind="reference"><td><code><?= nm_h($file) ?></code></td><td><?= nm_h($purpose) ?></td></tr><?php endforeach; ?></tbody></table></div><p><a class="text-link" href="file-editor.php">Open protected File Loader &amp; Editor <?= nm_icon('arrow') ?></a></p></section>
<section class="panel" id="help-glossary" data-help-section><h2>Quick glossary</h2><dl class="help-glossary"><?php foreach([
['ASL3 / app_rpt','AllStarLink software and the Asterisk application that operates the radio nodes.'],
['Asterisk CLI','The radio server console. Enter commands such as rpt stats here, not at a Linux shell prompt.'],
['Linux terminal','The operating system shell. This is where sudo, asl-menu and other Linux programs run.'],
['AMI','Asterisk Manager Interface: a management connection used by dashboards.'],
['IAX2','The connection protocol used to carry AllStar node and compatible client audio.'],
['HTTP registration','How ASL3 announces a node address to AllStarLink; separate from the audio connection.'],
['PTT / COS','Push to talk keys transmission; carrier-operated squelch signals received activity.'],
['Local / Global playback','Local stays on the local node; global playback is sent to connected links as well.'],
['Monitor / Transceive','Monitor listens to a remote node; transceive permits audio in both directions.'],
['DTMF','Touch-tone digits interpreted through the node\'s configured function mappings.'],
['WAV / PCM','Audio container and sample encoding. Announcements must use a format supported by the playback path.'],
['WireGuard / 44Net','VPN networking and amateur-radio address space; their configuration is separate from IAX registration.'],
]as[$term,$definition]):?><div data-help-item data-help-kind="reference"><dt><?= nm_h($term) ?></dt><dd><?= nm_h($definition) ?></dd></div><?php endforeach;?></dl></section>
<section class="panel" id="help-online"><p class="eyebrow">EXTERNAL RESOURCES / NEW TAB</p><h2>Official manuals &amp; optional AI chat</h2><p>Built-in search stays on this page. These references open in another tab so you can keep NodeMin available.</p>
<div class="button-row"><a class="button" href="https://allstarlink.github.io/user-guide/asl-cmds-tools/" target="_blank" rel="noopener noreferrer">Full ASL3 tool index</a><a class="button" href="https://allstarlink.github.io/" target="_blank" rel="noopener noreferrer">ASL3 manual</a><a class="button" href="https://docs.asterisk.org/Operation/Asterisk-Command-Line-Interface/CLI-Syntax-and-Help-Commands/" target="_blank" rel="noopener noreferrer">Asterisk CLI help</a><a class="button" href="https://community.allstarlink.org/" target="_blank" rel="noopener noreferrer">AllStarLink community</a></div>
<form id="help-online-form" action="index.php" method="get"><input type="hidden" name="view" value="help"><label for="help-online-query">Search online documentation</label><div class="help-search-row"><input id="help-online-query" type="search" maxlength="160" placeholder="Enter a general ASL3 question" required autocomplete="off"><label class="sr-only" for="help-provider">Search destination</label><select id="help-provider"><option value="manual">ASL3 manual (DuckDuckGo)</option><option value="community">AllStarLink community</option></select><button type="submit" class="button">Search in new tab</button></div><p class="caption">Only the search words you enter are sent to the selected external search site. No logs, settings or credentials are attached.</p><p class="caption" id="help-online-message" role="status"></p></form>
<div class="help-ai"><h3>Optional AI assistance</h3><p>Open a separate AI chat if you want help explaining an error or command. No AI model runs on the Pi and no NodeMin information is sent automatically.</p><a class="button secondary" href="https://chatgpt.com/" target="_blank" rel="noopener noreferrer">Open ChatGPT (external)</a><p class="caption">Uses the external service's own account and terms. Share only text you choose after removing secrets. Verify suggested commands against the installed help and official manuals before running them.</p></div>
<p class="caption">Reference reviewed December 29, 2026. Descriptions are NodeMin notes, not a replacement for the complete official manuals. For release-specific syntax, prefer your installed command's help.</p></section>
</div>
