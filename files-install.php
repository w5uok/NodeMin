<?php
// W5UOK edit 2026-12-29: root-only native file editor installation and removal.
declare(strict_types=1);if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
try{require __DIR__.'/lib/Installer.php';require __DIR__.'/lib/FileInstall.php';umask(0077);$i=new NodeMin\FileInstall(__DIR__);$args=array_slice($argv,1);if($args===['--uninstall'])$i->remove();elseif($args===[]||$args===['--check'])$i->install($args===['--check']);else throw new RuntimeException('Use --check, --uninstall or no arguments.');}catch(Throwable $e){fwrite(STDERR,'Stopped: '.$e->getMessage()."\n");exit(1);}
