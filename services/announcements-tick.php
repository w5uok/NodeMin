<?php
// W5UOK edit 2026-12-30: once-per-minute scheduler; no resident process or shell job text.
declare(strict_types=1);
if(PHP_SAPI!=='cli'||posix_geteuid()!==0||count($argv)!==1)exit(1);
umask(0077);require '/usr/local/lib/nodemin/AnnouncementService.php';
try{(new NodeMin\Voice\Service())->tick();}catch(Throwable $e){fwrite(STDERR,'NodeMin announcement scheduler: '.$e->getMessage()."\n");exit(1);}
