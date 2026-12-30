<?php
// W5UOK edit 2026-12-29: render the Help page without external requests or privileged services.
declare(strict_types=1);define('NODEMIN',true);require dirname(__DIR__).'/web/app/core.php';require dirname(__DIR__).'/web/app/HelpData.php';
function yes(bool $v,string $message):void{if(!$v)throw new RuntimeException($message);}
$commands=nm_help_commands();yes(count($commands)===45,'Expected 45 curated commands.');$contexts=[];
foreach($commands as$row){yes(count($row)===6,'Command schema changed.');[$where,$effect,$command,$description,$note,$source]=$row;$contexts[$where]=true;yes(!str_contains($command,"\n")&&!str_contains($command,"\r"),'Commands must be single-line.');yes(in_array(parse_url($source,PHP_URL_HOST),['allstarlink.github.io','docs.asterisk.org'],true)&&str_starts_with($source,'https://'),'Official references only.');yes($description!==''&&$note!==''&&$effect!=='','Each command needs context.');}
yes(count($contexts)===3,'Linux, Asterisk and DTMF contexts must stay separate.');
$model=['settings'=>['station_name'=>'<unsafe>','callsign'=>'N0CALL','location'=>'Example'],'nodes'=>[],'selected'=>null,'health'=>[],'applications'=>nm_applications('/nonexistent'),'preview'=>false,'user'=>'reader','csrf'=>'fixture','admin'=>false];
ob_start();nm_render($model,'help');$html=ob_get_clean();
yes(str_contains($html,'&lt;unsafe&gt;')&&!str_contains($html,'<unsafe>'),'Station text must be escaped.');
yes(substr_count($html,'data-help-kind="command"')===45&&substr_count($html,'data-help-kind="topic"')===11,'All commands and topics must render.');
yes(str_contains($html,'https://chatgpt.com/" target="_blank" rel="noopener noreferrer"'),'Optional AI opens without a prompt and without opener access.');
foreach(['chatgpt','gemini','claude','sonar']as$key)yes(str_contains($html,'value="'.$key.'"'),'AI provider option missing.');
yes(strpos($html,'value="chatgpt"')<strpos($html,'value="gemini"')&&strpos($html,'value="gemini"')<strpos($html,'value="claude"')&&strpos($html,'value="claude"')<strpos($html,'value="sonar"'),'Provider order changed.');
yes(!preg_match('/<iframe|<script[^>]+src="https:|on(?:click|load)=/i',$html),'No external iframe, script or inline event handler.');
yes(str_contains($html,'rpt_http_registrations.conf')&&str_contains($html,'Files &amp; ports')&&str_contains($html,'Quick glossary'),'Core reference sections missing.');
yes(count(array_filter(nm_applications('/nonexistent'),fn($a)=>$a['name']==='NodeMin Help'&&$a['available']))===1,'Help requires no optional backend.');
echo "PASS 45 curated commands, contexts and official source links\nPASS complete Help render, escaping, existing login integration and optional external AI link\nPASS static reference, no external scripts, iframes or privileged dependency\n";
