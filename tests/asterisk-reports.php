<?php
// W5UOK edit 2026-12-30: report catalog/dropdown validation; no runner or real Asterisk calls.
declare(strict_types=1);if(PHP_SAPI!=='cli')exit(1);define('NODEMIN',true);
require dirname(__DIR__).'/web/app/core.php';require dirname(__DIR__).'/web/app/HelpData.php';require dirname(__DIR__).'/services/system/runtime.php';require dirname(__DIR__).'/services/system/asterisk.php';
use NodeMin\System\Asterisk;
$nodes=[['number'=>'1999'],['number'=>'2000'],['number'=>"1\n!id"]];$choices=nm_asterisk_report_choices($nodes);$count=0;
function report_check(bool $ok,string $name):void{global $count;if(!$ok)throw new RuntimeException($name);$count++;echo 'PASS '.$name."\n";}
report_check(isset($choices['Asterisk reports'],$choices['Node 1999'],$choices['Node 2000'])&&count($choices)===3,'general and configured-node report groups');
foreach($choices as $commands)foreach($commands as $command=>$description)report_check(Asterisk::command($command,['nodes'=>$nodes])===$command,'backend permits listed report: '.$command);
$flat=implode("\n",array_merge(...array_map('array_keys',array_values($choices))));
report_check(!str_contains($flat,'REMOTE')&&!str_contains($flat,'NODE')&&!preg_match('/^rpt (?:fun|playback|localplay)\b/m',$flat),'no unresolved or radio/action commands');
foreach(['rpt stats 3000','rpt show variables 3000','rpt fun 1999 *80','rpt playback 1999 test','core stop now',"core show uptime\n!id"] as $command){$denied=false;try{Asterisk::command($command,['nodes'=>$nodes]);}catch(RuntimeException){$denied=true;}report_check($denied,'reject unlisted command: '.str_replace("\n",' ', $command));}
$preview=true;$model=['nodes'=>[['number'=>'1999']],'admin'=>false,'preview'=>true,'csrf'=>''];ob_start();require dirname(__DIR__).'/web/app/AsteriskPanel.php';$html=ob_get_clean();
report_check(str_contains($html,'<select id="asterisk-report-select"')&&str_contains($html,'<input id="asterisk-command" type="text"'),'preset dropdown and editable command line both present');
report_check(str_contains($html,'value="core show uptime" selected'),'uptime report selected initially');
report_check(str_contains($html,'value="rpt stats 1999"'),'local node resolved in dropdown');
echo "$count report/dropdown checks passed. No processes, services or radios were used.\n";
