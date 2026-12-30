<?php
// W5UOK edit 2026-12-30: feature-scoped Apache upload limits and removable backup transfer support.
declare(strict_types=1);namespace NodeMin;if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
final class BackupInstall {
    const CONF='/etc/apache2/conf-available/nodemin-backups.conf';
    const TEXT="# W5UOK edit 2026-12-30: NodeMin backup uploads only; no global PHP limits changed.\n<Directory /var/www/html/nodemin>\n    <IfModule php_module>\n        php_admin_value upload_max_filesize 128M\n        php_admin_value post_max_size 130M\n        php_admin_value max_execution_time 180\n    </IfModule>\n</Directory>\n";
    private static function run(array $args):void{$p=proc_open($args,[0=>['file','/dev/null','r'],1=>['file','/dev/null','w'],2=>['file','/dev/null','w']],$pipes);Installer::need(is_resource($p)&&proc_close($p)===0,'Backup Apache configuration failed. Review apache2ctl configtest.');}
    public static function configure():void{
        Installer::need(class_exists('ZipArchive'),'PHP ZIP support is required. Run sudo sh backup-install.sh.');$www=posix_getpwnam('www-data');Installer::need(is_array($www),'Debian www-data account required.');
        Installer::directory('/var/backups/nodemin/station',0700);Installer::directory('/var/lib/nodemin/web/backup-transfer',0700);chown('/var/lib/nodemin/web/backup-transfer',$www['uid']);chgrp('/var/lib/nodemin/web/backup-transfer',$www['gid']);
        Installer::regularPath(self::CONF);Installer::need(!is_file(self::CONF)||Installer::read(self::CONF)===self::TEXT,'Custom backup Apache settings retained. Review them before replacing.');Installer::put(self::CONF,self::TEXT,0644);self::run(['/usr/sbin/a2enconf','nodemin-backups']);self::run(['/usr/sbin/apache2ctl','configtest']);self::run(['/usr/bin/systemctl','reload','apache2']);
    }
    public static function remove():void{Installer::regularPath(self::CONF);if(is_file(self::CONF)){Installer::need(Installer::read(self::CONF)===self::TEXT,'Custom backup Apache settings retained for review.');self::run(['/usr/sbin/a2disconf','nodemin-backups']);Installer::remove(self::CONF);self::run(['/usr/sbin/apache2ctl','configtest']);self::run(['/usr/bin/systemctl','reload','apache2']);}echo "Station archives retained privately in /var/backups/nodemin/station.\n";}
}
