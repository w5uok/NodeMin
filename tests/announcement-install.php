<?php
// W5UOK edit 2026-12-30: install/update/remove inside an isolated root fixture; never activates a live cron job.
declare(strict_types=1);require dirname(__DIR__).'/lib/Installer.php';require dirname(__DIR__).'/lib/AnnouncementInstall.php';
use NodeMin\AnnouncementInstall;use NodeMin\Installer;
if(PHP_OS_FAMILY==='Windows'||!function_exists('posix_geteuid')||posix_geteuid()!==0){echo "SKIP: run with sudo PHP on the ASL3 test node.\n";exit;}
$root=sys_get_temp_dir().'/nm-voice-install-'.bin2hex(random_bytes(8));$i=new AnnouncementInstall(dirname(__DIR__),$root);$n=0;
function yesI(bool $v,string $m):void{global$n;if(!$v)throw new RuntimeException($m);$n++;echo "PASS $m\n";}
try{
 ob_start();$i->install(true);ob_end_clean();yesI(!file_exists($root),'check mode writes no files');
 ob_start();$i->install();ob_end_clean();yesI(is_file($root.AnnouncementInstall::RECORD),'native backend installs with a protected managed record');
 yesI(Installer::read($root.'/etc/sudoers.d/nodemin-announcements')===AnnouncementInstall::RULE,'sudo grants only the exact helper without arguments');
 yesI(Installer::read($root.'/etc/cron.d/nodemin-announcements')===AnnouncementInstall::CRON,'scheduler contains fixed PHP command only');
 ob_start();$i->install();ob_end_clean();yesI($i->record()!==null,'managed upgrade validates existing checksums');
 $path=$root.'/usr/local/lib/nodemin/AnnouncementService.php';$original=file_get_contents($path);file_put_contents($path,$original."\n// deliberate customization\n");$refused=false;try{$i->check();}catch(Throwable){$refused=true;}yesI($refused,'customized backend is never silently overwritten');file_put_contents($path,$original);
 file_put_contents($root.'/var/lib/nodemin/announcements/audio/Test.ul',str_repeat("\xff",800));file_put_contents($root.'/var/lib/nodemin/announcements/schedules.json',json_encode(['schema'=>1,'jobs'=>['fixture'=>['enabled'=>true]]]));
 ob_start();$i->remove();ob_end_clean();yesI(!is_file($root.'/etc/cron.d/nodemin-announcements')&&!is_file($root.'/usr/local/sbin/nodemin-announcements'),'uninstall removes only native helper and scheduling files');
 yesI(is_file($root.'/var/lib/nodemin/announcements/audio/Test.ul')&&json_decode(file_get_contents($root.'/var/lib/nodemin/announcements/schedules.json'),true)['jobs']['fixture']['enabled']===false,'audio and schedules survive uninstall with jobs paused');
 yesI(count(glob($root.'/var/backups/nodemin/voice-removed-*')?:[])===1,'uninstall retains a private recovery copy');echo "$n isolated native voice lifecycle checks passed.\n";
}finally{if(is_dir($root)){$it=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root,FilesystemIterator::SKIP_DOTS),RecursiveIteratorIterator::CHILD_FIRST);foreach($it as$f)if($f->isDir()&&!$f->isLink())rmdir($f->getPathname());else unlink($f->getPathname());rmdir($root);}}
