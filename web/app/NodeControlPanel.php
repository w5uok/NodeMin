<?php
// W5UOK edit 2026-12-29: native Overview operator controls; no Supermon routes or dependencies.
if(!defined('NODEMIN')){http_response_code(404);exit;}
$operator=!$model['preview'];
?>
<section class="panel node-controls" id="node-controls" data-operator="<?= $operator?'true':'false' ?>" aria-labelledby="node-controls-title">
<div class="section-title"><div><p class="eyebrow">LOCAL AND REMOTE</p><h2 id="node-controls-title">Node controls</h2></div><span class="badge neutral">Local <?= nm_h($selected['number']??'not configured') ?></span></div>
<p class="caption">Commands apply from the selected local node. Monitor and Local Monitor use ASL3 link modes; they do not play audio in this browser.</p>
<div class="node-command-target"><label for="remote-node">Remote node / lookup<input id="remote-node" inputmode="numeric" pattern="[0-9]{3,10}" maxlength="10" placeholder="Enter node number" autocomplete="off"></label><label class="node-permanent"><input id="permanent-link" type="checkbox">Permanent</label></div>
<div class="button-row node-command-buttons"><?php foreach(['connect'=>'Connect','disconnect'=>'Disconnect','monitor'=>'Monitor','local-monitor'=>'Local Monitor','dtmf'=>'DTMF','lookup'=>'Lookup','stats'=>'Rpt Stats','bubble'=>'Bubble Chart','control'=>'Control','favorites'=>'Favorites']as$key=>$label):?><button type="button" class="button <?= $key==='connect'?'primary':'secondary' ?>" data-node-action="<?= $key ?>" <?= $preview||!$selected?'disabled':'' ?>><?= $label ?></button><?php endforeach;?></div>
<input type="hidden" id="node-control-csrf" value="<?= nm_h($model['csrf']??'') ?>">
<p id="node-command-message" class="notice" role="status" hidden></p>
<section id="node-dtmf-panel" class="node-tool-panel" hidden><h3>DTMF commands</h3><p class="caption">Runs the selected node's configured DTMF functions. These may key the radio or affect linked nodes.</p><form id="node-dtmf-form"><label>Digits<input id="node-dtmf" maxlength="64" pattern="[0-9A-Da-d*#]{1,64}" required autocomplete="off" placeholder="* followed by your command"></label><button class="button" type="submit">Send DTMF</button></form></section>
<section id="node-control-panel" class="node-tool-panel" hidden><h3>Control panel</h3><form id="node-control-form"><label>ASL3 control<select id="node-control-choice"><?php foreach(NmNodeControlService::controls()as$key=>$entry):?><option value="<?= nm_h($key) ?>"><?= nm_h($entry[0]).($entry[2]?' — radio change':' — report') ?></option><?php endforeach;?></select></label><button class="button" type="submit">Run selected control</button></form></section>
<section id="node-favorites-panel" class="node-tool-panel" hidden><h3>Favorite nodes</h3><p class="caption">Saved on this server for the selected local node. Selecting a favorite fills the remote node field; it does not connect automatically.</p><div id="node-favorites-list"></div><?php if($operator):?><form id="node-favorite-form"><label>Favorite name<input id="node-favorite-label" maxlength="100" required></label><button class="button" type="submit">Save remote node as favorite</button></form><?php endif;?></section>
<pre id="node-command-output" class="node-command-output" tabindex="0" hidden></pre>
</section>
