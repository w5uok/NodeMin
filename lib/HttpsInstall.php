<?php
// W5UOK edit 2026-12-30: one dedicated PAM service; certificate tools remain Debian packages.
declare(strict_types=1);namespace NodeMin;if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
final class HttpsInstall {
    const PAM='/etc/pam.d/nodemin-https';
    public static function configure():void{
        require_once '/var/www/html/nodemin/app/Https.php';Installer::regularPath(self::PAM);Installer::need(!is_file(self::PAM)||hash_equals(\NmHttps::PAM,Installer::read(self::PAM)),'The HTTPS PAM service was customized; review before replacing it.');Installer::put(self::PAM,\NmHttps::PAM,0644);Installer::directory('/var/lib/nodemin/https',0700);
    }
    public static function remove():void{if(is_file(self::PAM)){require_once '/var/www/html/nodemin/app/Https.php';Installer::regularPath(self::PAM);Installer::need(hash_equals(\NmHttps::PAM,Installer::read(self::PAM)),'Custom HTTPS PAM policy retained; review it using sudo.');$p=proc_open(['/usr/bin/systemctl','show','nodemin-https.service','--property=ActiveState','--value'],[0=>['file','/dev/null','r'],1=>['pipe','w'],2=>['file','/dev/null','w']],$pipes);Installer::need(is_resource($p),'Cannot check certificate job.');$active=trim(stream_get_contents($pipes[1],4096));fclose($pipes[1]);proc_close($p);Installer::need(!in_array($active,['active','activating'],true),'Wait for the certificate job to finish before removing its tools.');Installer::remove(self::PAM);}}
}
