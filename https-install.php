<?php
// W5UOK edit 2026-12-30: optional certificate-manager setup/removal; never requests a certificate itself.
declare(strict_types=1);if(PHP_SAPI!=='cli'||!function_exists('posix_geteuid')||posix_geteuid()!==0)exit("Run sudo sh https-install.sh\n");
require __DIR__.'/lib/Installer.php';require __DIR__.'/lib/HttpsInstall.php';
try{$mode=$argv[1]??'';if($mode==='--uninstall'){NodeMin\HttpsInstall::remove();echo "Certificate-manager Pi authorization removed. Certificates, HTTPS and automatic renewals were preserved.\n";}elseif($mode===''){NodeMin\Installer::need(is_executable('/usr/bin/pamtester')&&is_executable('/usr/bin/certbot'),'Run sudo sh https-install.sh to install the Debian tools.');NodeMin\HttpsInstall::configure();echo "HTTPS Certificate settings are ready. Sign in as a NodeMin administrator and open Settings > HTTPS Certificate.\n";}else throw new RuntimeException('Unknown option.');}catch(Throwable $e){fwrite(STDERR,'Stopped: '.$e->getMessage()."\n");exit(1);}
