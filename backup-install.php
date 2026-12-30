<?php
// W5UOK edit 2026-12-30: optional backup support, with explicit uninstall and no radio reload.
declare(strict_types=1);if(PHP_SAPI!=='cli'||!function_exists('posix_geteuid')||posix_geteuid()!==0)exit("Use sudo sh backup-install.sh [--uninstall]\n");require __DIR__.'/lib/Installer.php';require __DIR__.'/lib/BackupInstall.php';
try{if(count($argv)>2)throw new RuntimeException('Unknown options.');if(($argv[1]??'')==='--uninstall'){NodeMin\BackupInstall::remove();echo "Backup upload configuration removed. Archives were preserved.\n";}elseif(($argv[1]??'')===''){NodeMin\BackupInstall::configure();echo "Backup & Restore is ready in NodeMin System Manager.\n";}else throw new RuntimeException('Unknown option.');}catch(Throwable $e){fwrite(STDERR,'Stopped: '.$e->getMessage()."\n");exit(1);}
