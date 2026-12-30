<?php
// W5UOK edit 2026-12-30: standalone native announcement backend lifecycle.
declare(strict_types=1);if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
try{require __DIR__.'/lib/Installer.php';require __DIR__.'/lib/AnnouncementInstall.php';umask(0077);$i=new NodeMin\AnnouncementInstall(__DIR__);$args=array_slice($argv,1);if($args===['--uninstall'])$i->remove();elseif($args===[]||$args===['--check']){$i->install($args===['--check']);if($args===[])$i->initialAccess();}else throw new RuntimeException('Use --check, --uninstall or no arguments.');}catch(Throwable $e){fwrite(STDERR,'Stopped: '.$e->getMessage()."\n");exit(1);}
