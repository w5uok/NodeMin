<?php
// W5UOK edit 2026-12-29: original concise help notes; official references are linked, never scraped at runtime.
declare(strict_types=1);if(!defined('NODEMIN')){http_response_code(404);exit;}
function nm_help_commands():array{
    $tools='https://allstarlink.github.io/user-guide/asl-cmds-tools/';$new='https://allstarlink.github.io/install/whats-new/';$dtmf='https://allstarlink.github.io/basics/standardcommands/';$cli='https://docs.asterisk.org/Operation/Asterisk-Command-Line-Interface/CLI-Syntax-and-Help-Commands/';
    // Columns: where to enter it, effect, command, original explanation, usage note, reference URL.
    return [
        ['Linux terminal','Menu / changes','sudo asl-menu','Open ASL configuration menus.','Menu choices can change the node.',$tools],
        ['Linux terminal','Report','sudo asl-show-version','Collect ASL software versions.','Useful when asking for support.','https://allstarlink.github.io/mans/asl-show-version/'],
        ['Linux terminal','Report','sudo asl-check-install','Collect installation and error information.','Review output before sharing; it may contain network details.','https://allstarlink.github.io/mans/asl-check-install/'],
        ['Linux terminal','Network check','sudo asl-node-auth-check','Check registration and reachability.','Contacts AllStarLink services; not an audio test.','https://allstarlink.github.io/mans/asl-node-auth-check/'],
        ['Linux terminal','Network check','sudo asl-node-lookup REMOTE','Look up a remote node.','Replace REMOTE with its node number.','https://allstarlink.github.io/mans/asl-node-lookup/'],
        ['Linux terminal','Menu / changes','sudo asl-backup-menu','Open backup and restore menus.','Choose backup before experimenting with configuration.','https://allstarlink.github.io/mans/asl-backup-menu/'],
        ['Linux terminal','Interactive console','sudo asterisk -rvvv','Attach to the Asterisk console.','Type exit to detach; this does not stop Asterisk.',$cli],
        ['Linux terminal','Report','sudo asterisk -rx "rpt show registrations"','Read HTTP registration from the shell.','Quotes keep the whole Asterisk command together.',$new],
        ['Linux terminal','Report','man asl-tts','Read the installed speech-tool manual.','Switches vary by version; check this before using examples online.','https://allstarlink.github.io/mans/asl-tts/'],
        ['Linux terminal','Report','command -v asl-tts-voice','Check whether the optional voice tool exists.','No output means it was not found in your PATH.',$tools],
        ['Linux terminal','Menu / changes','sudo simpleusb-tune-menu','Adjust a SimpleUSB radio interface.','Requires the matching driver; tuning can key a transmitter.',$new],
        ['Linux terminal','Menu / changes','sudo radio-tune-menu','Adjust a USBRadio interface.','Requires the matching driver; tuning can key a transmitter.',$new],
        ['Linux terminal','Report','man allmon3-passwd','Read Allmon3 account-management usage.','Allmon3 accounts are separate from NodeMin.',$tools],
        ['Asterisk CLI','Report','core show help','List commands available on this installation.','Availability depends on the loaded modules.',$cli],
        ['Asterisk CLI','Report','core show help rpt','List installed app_rpt commands.','Use this for the complete local command list.',$cli],
        ['Asterisk CLI','Report','core show help rpt fun','Read the installed DTMF function syntax.','Help only; it does not send DTMF.',$cli],
        ['Asterisk CLI','Report','core show version','Show the Asterisk version.','ASL app_rpt has a separate version.',$cli],
        ['Asterisk CLI','Report','core show uptime','Show uptime and last reload.','Available in NodeMin Asterisk Console.',$cli],
        ['Asterisk CLI','Report','core show channels','List active Asterisk channels.','This is different from the linked-node list.',$cli],
        // W5UOK edit 2026-12-30: share the report list with the Asterisk Console dropdown.
        ['Asterisk CLI','Report','core show channels concise','List active channels in compact form.','Useful when reviewing a longer channel list.',$cli],
        ['Asterisk CLI','Report','module show like app_rpt.so','Check the loaded app_rpt module.','A missing module can explain unavailable rpt commands.',$cli],
        ['Asterisk CLI','Report','module show like res_rpt_http_registrations.so','Check the HTTP registration module.','This is a report; it does not load or unload modules.',$cli],
        ['Asterisk CLI','Report','rpt show version','Show the app_rpt version.','Enter in the Asterisk console.',$new],
        ['Asterisk CLI','Report','rpt show registrations','Show AllStarLink HTTP registration.','Look for Registered; no IAX registration is needed when HTTP is used.',$new],
        ['Asterisk CLI','Report','iax2 show registry','Show legacy IAX registration.','Zero entries is normal with HTTP registration.',$new],
        ['Asterisk CLI','Report','rpt localnodes','List local node numbers.','Lists nodes running on this server.',$cli],
        ['Asterisk CLI','Report','rpt stats NODE','Read local-node statistics.','Replace NODE with your local node number.',$new],
        ['Asterisk CLI','Report','rpt lstats NODE','Read direct-link statistics.','Shows direct link direction, duration and state.',$new],
        ['Asterisk CLI','Report','rpt nodes NODE','Read the node network report.','May include indirect links.',$new],
        ['Asterisk CLI','Report','rpt show channels NODE','Read node channel-driver information.','Replace NODE with your local node number.',$new],
        ['Asterisk CLI','Report','rpt show variables NODE','Inspect node variables.','Review output before sharing publicly.',$new],
        ['Asterisk CLI','Network check','rpt lookup REMOTE','Resolve a remote node inside ASL.','Uses the configured node lookup method.',$new],
        ['Asterisk CLI','Report','iax2 show channels','Inspect active IAX connections.','Includes clients as well as node links.',$cli],
        ['Asterisk CLI','Report','iax2 show netstats','Inspect IAX audio packet statistics.','Useful when investigating audio loss.',$cli],
        ['Asterisk CLI','Report','susb show settings','Read SimpleUSB settings.','Only available when the SimpleUSB module is loaded.',$new],
        ['Asterisk CLI','Report','radio show settings','Read USBRadio settings.','Only available when the USBRadio module is loaded.',$new],
        ['Asterisk CLI','Radio / changes','rpt fun NODE *3REMOTE','Request a transceive connection.','Replace both node placeholders. Uses local DTMF mappings.',$dtmf],
        ['Asterisk CLI','Radio / changes','rpt fun NODE *1REMOTE','Request a disconnection.','Uses local DTMF mappings.',$dtmf],
        ['Asterisk CLI','Radio / audio','rpt localplay NODE FILE','Play a sound locally.','FILE is the installed Asterisk sound base name, without its extension. Can key the radio.',$new],
        ['Asterisk CLI','Radio / audio','rpt playback NODE FILE','Play a sound across connected links.','Global audio: affects connected nodes and can key radios.',$new],
        ['Radio DTMF','Radio / changes','*1REMOTE','Disconnect one remote link.','These are common defaults; verify your rpt.conf functions.',$dtmf],
        ['Radio DTMF','Radio / changes','*2REMOTE','Connect in receive-only monitor mode.','Replace REMOTE with the destination node number.',$dtmf],
        ['Radio DTMF','Radio / changes','*3REMOTE','Connect in transceive mode.','Linked nodes can exchange audio.',$dtmf],
        ['Radio DTMF','Radio / audio','*70','Request local connection status.','A spoken reply can key your local radio.',$dtmf],
        ['Radio DTMF','Radio / audio','*80','Request station identification.','Optional default; verify your local functions.',$dtmf],
        ['Radio DTMF','Radio / audio','*81','Request the current time.','Optional default; verify your local functions.',$dtmf],
        ['Radio DTMF','Radio / changes','*71','Disconnect all links.','Optional macro; affects more than one connection.',$dtmf],
        ['Radio DTMF','Radio / changes','*74','Reconnect links using the configured macro.','Optional macro; behavior follows your rpt.conf.',$dtmf],
    ];
}
// W5UOK edit 2026-12-30: only Asterisk CLI reports; resolve NODE using configured local nodes.
function nm_asterisk_report_choices(array $nodes):array {
    $choices=[];
    foreach(nm_help_commands() as $row){
        if($row[0]!=='Asterisk CLI'||$row[1]!=='Report')continue;
        if(str_contains($row[2],'NODE')){
            foreach(array_slice($nodes,0,128) as $node){$number=(string)($node['number']??'');if(!preg_match('/^[0-9]{3,10}$/D',$number))continue;
                $command=str_replace('NODE',$number,$row[2]);$choices['Node '.$number][$command]=$row[3];}
        }else $choices['Asterisk reports'][$row[2]]=$row[3];
    }return $choices;
}
function nm_help_topics():array{
    return [
        ['Microphone will not enable','Web Radio needs trusted HTTPS, browser microphone permission and the correct input device. Check the microphone selection and permission indicator first.','index.php?view=radio','Open Web Radio'],
        ['PTT keys the radio but no voice is heard','Confirm the selected microphone has a level indication and the radio client is connected. Check mute and input gain. Use Record and review to check your microphone locally before another radio test.','index.php?view=radio','Open Web Radio'],
        ['Incoming audio stops when navigating','Web Radio opens in its own tab. Keep it open while using other NodeMin pages in the main dashboard tab. Phones may suspend audio when the browser is in the background or the screen locks.','index.php?view=radio','Open Web Radio'],
        ['HTTP registration versus IAX audio','ASL3 uses HTTP to register a node with AllStarLink. IAX still carries node/client audio. A Registered HTTP entry and an empty IAX registration list are compatible.','index.php?view=asterisk','Open Asterisk'],
        ['A node will not connect','Check Asterisk service status and HTTP registration, then local/remote node numbers, IAX port, firewall and router forwarding. Run asl-node-auth-check from the Pi terminal for a wider connectivity check.','index.php?view=asterisk','Check Asterisk status'],
        ['A command says No such command','Check that you are in the right console. Linux utilities do not run at the Asterisk prompt. Use core show help for installed Asterisk commands; optional radio drivers add their own commands.','index.php?view=terminal','Open Pi terminal'],
        ['Announcement generation or playback fails','Check the installed asl-tts usage before copying online switches. Verify the voice exists and the generated WAV is in the supported format. Choose Local or Global playback deliberately.','announcement-manager.php','Open Voice Announcements'],
        ['File editor is locked or changes conflict','Unlock with your current NodeMin password. The editor locks after two hours or when the page is closed, refreshed or left. On a conflict, preserve your draft and reopen the current server file before saving.','file-editor.php','Open File Loader & Editor'],
        ['Which password should I use?','NodeMin website credentials open the dashboard. Some administrative actions ask for that same current password again. The Pi terminal uses a Linux account and sudo permission. Allmon3 and external Freeloader may have their own logins.','index.php?view=settings','Open Settings'],
        ['Where are CPU, memory and network connections?','Open System Manager, then System Status. That page reports computer resources and host connections; Node Link/Controls reports radio-node links.','system-manager.php','Open System Manager'],
        ['Before asking the community or AI for help','Collect the exact error, software version, what you clicked and what you expected. Remove passwords, tokens, AMI secrets and WireGuard private keys before sharing configuration or logs. NodeMin Help sends none of these automatically.','',''],
    ];
}
