<?php
// W5UOK edit 2026-12-29: add a user or reset a password using sudo/root only.
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
try{if(!function_exists('posix_geteuid')||posix_geteuid()!==0)throw new RuntimeException('Run sudo php account.php');umask(0077);if(count($argv)!==1)throw new RuntimeException('No arguments accepted; enter credentials at the prompts.');require __DIR__.'/lib/Installer.php';require __DIR__.'/lib/Accounts.php';(new \NodeMin\Accounts())->interactive();}catch(Throwable $e){fwrite(STDERR,'Stopped: '.$e->getMessage()."\n");exit(1);}
