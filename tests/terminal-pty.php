<?php
// W5UOK edit 2026-12-29: Linux PTY sizing and input/output without any SSH credentials or radio actions.
declare(strict_types=1);require __DIR__.'/../services/TerminalProtocol.php';
if(PHP_OS_FAMILY!=='Linux'){echo "SKIP Linux PTY check on this OS.\n";exit;}
$process=proc_open(['/usr/bin/script','--quiet','--flush','--return','--echo=never','--command','read reply; stty size; printf "PTY-OK:%s\n" "$reply"','/dev/null'],[0=>['pipe','r'],1=>['pipe','w'],2=>['redirect',1]],$pipes,'/',['PATH'=>'/usr/bin:/bin','SHELL'=>'/bin/sh','TERM'=>'xterm-256color']);if(!is_resource($process))throw new RuntimeException('PTY failed to start.');
try{$pid=proc_get_status($process)['pid'];$resized=false;for($n=0;$n<30;$n++){if(NmTerminalProtocol::resize($pid,92,31)){$resized=true;break;}usleep(50000);}if(!$resized)throw new RuntimeException('Cannot resize the terminal.');fwrite($pipes[0],"fixture\n");fclose($pipes[0]);unset($pipes[0]);stream_set_timeout($pipes[1],3);$out=stream_get_contents($pipes[1]);if(!str_contains($out,'31 92')||!str_contains($out,'PTY-OK:fixture'))throw new RuntimeException('PTY dimensions or input/output failed.');echo "PASS Linux PTY resize and input/output.\n";}
finally{foreach($pipes as$p)fclose($p);proc_terminate($process);proc_close($process);}
