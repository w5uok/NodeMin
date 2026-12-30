<?php
// W5UOK edit 2026-12-30: explicit, reversible retirement of the separately installed announcement package.
// Audio libraries are retained. Unknown existing schedules block retirement rather than being silently dropped.
declare(strict_types=1);if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require dirname(__DIR__).'/lib/Installer.php';require dirname(__DIR__).'/lib/AnnouncementInstall.php';
use NodeMin\Installer as I;
function runVoiceRetire(array $args):void{$p=proc_open($args,[0=>['file','/dev/null','r'],1=>['pipe','w'],2=>['redirect',1]],$pipes);I::need(is_resource($p),'Cannot start legacy retirement operation.');$out=stream_get_contents($pipes[1],8192);fclose($pipes[1]);I::need(proc_close($p)===0,'Legacy retirement operation failed: '.trim($out));}
try{
    I::need(posix_geteuid()===0,'Use sudo php tools/retire-legacy-announcements.php [--apply].');umask(0077);$args=array_slice($argv,1);I::need($args===[]||$args===['--apply'],'Use no arguments to check, or --apply to retire the legacy package.');
    (new NodeMin\AnnouncementInstall(dirname(__DIR__)))->record()??throw new RuntimeException('Install and test the native NodeMin backend first.');
    $files=['/usr/local/share/announcement-manager','/etc/asterisk/local/announcement-manager.sh','/etc/asterisk/local/announcement-nodes.conf','/etc/asterisk/local/audio_convert.sh','/etc/asterisk/local/playaudio.sh','/etc/asterisk/local/playglobal.sh','/etc/asterisk/local/polite_play.sh','/etc/asterisk/local/polite_global.sh','/etc/apache2/conf-available/announcement-manager.conf','/etc/sudoers.d/99-supermon-announcements'];
    $existing=[];foreach($files as$p){I::regularPath($p);if(file_exists($p))$existing[]=$p;}if(!$existing){echo "Legacy Announcement Manager is already absent.\n";exit;}
    foreach(array_merge(glob('/var/spool/cron/crontabs/*')?:[],glob('/etc/cron.d/*')?:[])as$p){if(is_file($p))I::need(!preg_match('/playaudio\.sh|playglobal\.sh|polite_play\.sh|polite_global\.sh|announcement-manager/',I::read($p)),'Existing legacy schedule needs migration before retirement: '.basename($p));}
    foreach(new RecursiveIteratorIterator(new RecursiveDirectoryIterator('/etc/asterisk',FilesystemIterator::SKIP_DOTS))as$f){if(!$f->isFile()||$f->isLink()||in_array($f->getPathname(),$files,true)||$f->getSize()>1048576)continue;I::need(!preg_match('/playaudio\.sh|playglobal\.sh|polite_play\.sh|polite_global\.sh|audio_convert\.sh/',I::read($f->getPathname())),'An ASL3 configuration still calls a legacy helper: '.$f->getPathname());}
    $ul=glob('/usr/local/share/asterisk/sounds/announcements/*.ul')?:[];foreach($ul as$p){I::regularPath($p);$name=basename($p);I::need(preg_match('/^[A-Za-z0-9_-][A-Za-z0-9_.-]{0,100}\.ul$/D',$name)===1&&!str_contains($name,'..')&&filesize($p)<=8388608,'Review this legacy audio filename before migration.');$to='/var/lib/nodemin/announcements/audio/'.$name;I::regularPath($to);I::need(!file_exists($to)||hash_equals(hash_file('sha256',$p),hash_file('sha256',$to)),'An installed announcement name conflicts with legacy audio.');}
    if($args===[]){echo count($existing).' legacy package paths can be retired; '.count($ul)." installed audio files will be copied into NodeMin. No legacy schedules found. /mp3 and Freeloader will be retained.\n";exit;}
    $backup='/var/backups/nodemin/legacy-announcements-'.gmdate('Ymd-His').'-'.bin2hex(random_bytes(4));I::directory($backup,0700);$enabled=is_link('/etc/apache2/conf-enabled/announcement-manager.conf');$moved=[];$copied=[];
    I::put($backup.'/manifest.json',I::encode(['schema'=>1,'paths'=>$existing,'apache_enabled'=>$enabled,'audio_retained'=>'/mp3','created_utc'=>gmdate('c')]),0600);
    try{
        foreach($ul as$p){$to='/var/lib/nodemin/announcements/audio/'.basename($p);if(!file_exists($to)){I::put($to,I::read($p),0644);$copied[]=$to;}}
        if($enabled)runVoiceRetire(['/usr/sbin/a2disconf','announcement-manager']);
        foreach($existing as$p){$dest=$backup.'/files'.$p;I::directory(dirname($dest),0700);I::need(rename($p,$dest),'Cannot retire '.$p);$moved[$p]=$dest;}
        runVoiceRetire(['/usr/sbin/apache2ctl','configtest']);runVoiceRetire(['/usr/bin/systemctl','reload','apache2']);
    }catch(Throwable $e){foreach(array_reverse($moved,true)as$p=>$dest)if(file_exists($dest))rename($dest,$p);if($enabled)runVoiceRetire(['/usr/sbin/a2enconf','announcement-manager']);runVoiceRetire(['/usr/sbin/apache2ctl','configtest']);runVoiceRetire(['/usr/bin/systemctl','reload','apache2']);throw $e;}
    I::put($backup.'/completed.json',I::encode(['utc'=>gmdate('c'),'copied_audio'=>$copied,'restoration'=>'Restore the exact paths listed in manifest.json from files/, then a2enconf announcement-manager if previously enabled and reload Apache. Do not enable old schedules alongside native jobs.']),0600);
    echo "Legacy Announcement Manager uninstalled. Its files were retained privately at $backup. Audio in /mp3 and original installed audio were retained; Freeloader was not changed. Apache reloaded; ASL3 was not restarted.\n";
}catch(Throwable $e){fwrite(STDERR,'Stopped: '.$e->getMessage()."\n");exit(1);}
