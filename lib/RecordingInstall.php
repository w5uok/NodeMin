<?php
// W5UOK edit 2026-12-30: private staging and a daily one-shot expiry task, without a resident recording daemon.
declare(strict_types=1);namespace NodeMin;if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
final class RecordingInstall {
    const SERVICE="[Unit]\nDescription=Remove expired NodeMin temporary recordings\n[Service]\nType=oneshot\nUser=www-data\nGroup=www-data\nExecStart=/usr/bin/php /var/www/html/nodemin/app/RecordingsCleanup.php\nNoNewPrivileges=true\nPrivateTmp=true\nProtectSystem=strict\nProtectHome=true\nReadWritePaths=/var/lib/nodemin/web/recordings\n";
    const TIMER="[Unit]\nDescription=Daily NodeMin temporary recording cleanup\n[Timer]\nOnCalendar=daily\nRandomizedDelaySec=15m\nPersistent=true\n[Install]\nWantedBy=timers.target\n";
    private static function run(array $a,array $allowed=[0]):void{$p=proc_open($a,[0=>['file','/dev/null','r'],1=>['file','/dev/null','w'],2=>['file','/dev/null','w']],$pipes);Installer::need(is_resource($p)&&in_array(proc_close($p),$allowed,true),'Recording cleanup service operation failed.');}
    private static function units():array{return ['/etc/systemd/system/nodemin-recordings-cleanup.service'=>self::SERVICE,'/etc/systemd/system/nodemin-recordings-cleanup.timer'=>self::TIMER];}
    public static function install():void{
        $dir='/var/lib/nodemin/web/recordings';Installer::directory($dir,0700);$www=posix_getpwnam('www-data');Installer::need(is_array($www)&&chown($dir,$www['uid'])&&chgrp($dir,$www['gid']),'Cannot protect temporary recordings.');foreach(self::units()as$p=>$s){Installer::regularPath($p);Installer::need(!is_file($p)||hash_equals($s,Installer::read($p)),'Custom recording cleanup unit needs administrator review.');Installer::put($p,$s,0644);}self::run(['/usr/bin/systemctl','daemon-reload']);self::run(['/usr/bin/systemctl','enable','--now','nodemin-recordings-cleanup.timer']);
    }
    public static function remove():void{foreach(self::units()as$p=>$s){Installer::regularPath($p);Installer::need(!is_file($p)||hash_equals($s,Installer::read($p)),'Custom recording cleanup unit retained for administrator review.');}self::run(['/usr/bin/systemctl','disable','--now','nodemin-recordings-cleanup.timer'],[0,1,5]);foreach(self::units()as$p=>$s)if(is_file($p))Installer::remove($p);self::run(['/usr/bin/systemctl','daemon-reload']);echo "Temporary recording files were retained in /var/lib/nodemin/web/recordings; automatic cleanup stopped with NodeMin removal.\n";}
}
