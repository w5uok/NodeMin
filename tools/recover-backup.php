<?php
// W5UOK edit 2026-12-30: root-only rollback of a journaled interrupted restore; never accepts a filesystem path.
declare(strict_types=1);if(PHP_SAPI!=='cli'||!function_exists('posix_geteuid')||posix_geteuid()!==0)exit("Run sudo php tools/recover-backup.php --rollback\n");
require dirname(__DIR__).'/web/app/Backups.php';try{if(count($argv)!==2||$argv[1]!=='--rollback')throw new RuntimeException('Use --rollback to recover the interrupted restore.');$r=(new NmBackups())->recoverInterrupted();echo $r['message'],"\n";}catch(Throwable $e){fwrite(STDERR,'Recovery stopped: '.$e->getMessage()."\n");exit(1);}
