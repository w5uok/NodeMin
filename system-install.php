<?php
// W5UOK edit 2026-12-29: standalone root CLI lifecycle for the bundled System Manager.
declare(strict_types=1);if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
try{
    if(!function_exists('posix_geteuid')||posix_geteuid()!==0)throw new RuntimeException('Use sudo sh system-install.sh.');
    umask(0077);require __DIR__.'/lib/Installer.php';require __DIR__.'/lib/SystemInstall.php';$i=new NodeMin\SystemInstall(__DIR__);$args=array_slice($argv,1);
    if($args===['--uninstall'])$i->remove();elseif($args===[]||$args===['--check'])$i->install($args===['--check']);else throw new RuntimeException('Use --check, --uninstall or no arguments.');
}catch(Throwable $e){fwrite(STDERR,'Stopped: '.$e->getMessage()."\n");exit(1);}
