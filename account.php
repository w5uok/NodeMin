<?php
// W5UOK edit 2026-12-29: add a user or reset a password using sudo/root only.
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
try{if(!function_exists('posix_geteuid')||posix_geteuid()!==0)throw new RuntimeException('Run sudo php account.php');umask(0077);require __DIR__.'/lib/Installer.php';require __DIR__.'/lib/Accounts.php';require __DIR__.'/lib/AdminInstall.php';if(count($argv)===3&&$argv[1]==='--admin'){\NodeMin\AdminInstall::administrator($argv[2]);echo "NodeMin administrator authorized.\n";}elseif(count($argv)===1)(new \NodeMin\Accounts())->interactive();else throw new RuntimeException('Use account.php interactively, or account.php --admin EXISTING_USERNAME.');}catch(Throwable $e){fwrite(STDERR,'Stopped: '.$e->getMessage()."\n");exit(1);}
