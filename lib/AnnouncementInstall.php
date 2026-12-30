<?php
// W5UOK edit 2026-12-30: bundled original voice backend; guarded install, update and removal.
declare(strict_types=1);namespace NodeMin;if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
final class AnnouncementInstall {
    const RECORD='/var/lib/nodemin/install/announcements-install.json';
    const RULE="# W5UOK edit 2026-12-30: exact native NodeMin announcement helper, no arguments.\nwww-data ALL=(root) NOPASSWD: /usr/local/sbin/nodemin-announcements \"\"\n";
    const CRON="# W5UOK edit 2026-12-30: native numeric schedule runner; no resident process.\n* * * * * root /usr/bin/php /usr/local/lib/nodemin/announcements-tick.php\n";
    public function __construct(public string $package,public string $prefix=''){}
    private function at(string $p):string{return $this->prefix.$p;}
    public function initialAccess():void{
        $dir=$this->at('/etc/nodemin');foreach(['config.json','users.json','accounts.lock']as$n)Installer::regularPath($dir.'/'.$n);
        Installer::need(is_file($dir.'/config.json')&&is_file($dir.'/users.json'),'Install NodeMin accounts before authorizing Voice Announcements.');$f=fopen($dir.'/accounts.lock','c');Installer::need($f!==false&&flock($f,LOCK_EX),'Account storage is busy.');
        try{$c=json_decode(Installer::read($dir.'/config.json'),true,32,JSON_THROW_ON_ERROR);if(array_key_exists('announcement_manager_users',$c))return;$users=json_decode(Installer::read($dir.'/users.json'),true,32,JSON_THROW_ON_ERROR)['users']??[];$admins=$c['user_admin_users']??[];Installer::need(is_array($admins)&&is_array($users),'Invalid account settings.');if(!$admins)return;$c['announcement_manager_users']=array_values(array_intersect($admins,array_keys($users)));Installer::put($dir.'/config.json',Installer::encode($c),0640,posix_getpwnam('www-data')['gid']);}
        finally{flock($f,LOCK_UN);fclose($f);}
    }
    private function plan():array{return [
        '/usr/local/lib/nodemin/AnnouncementService.php'=>[Installer::read($this->package.'/services/AnnouncementService.php'),0644],
        '/usr/local/lib/nodemin/announcements-tick.php'=>[Installer::read($this->package.'/services/announcements-tick.php'),0644],
        '/usr/local/sbin/nodemin-announcements'=>[Installer::read($this->package.'/services/nodemin-announcements'),0755],
        '/etc/sudoers.d/nodemin-announcements'=>[self::RULE,0440],'/etc/cron.d/nodemin-announcements'=>[self::CRON,0644]];}
    public function record():?array{$p=$this->at(self::RECORD);Installer::regularPath($p);if(!is_file($p))return null;$r=json_decode(Installer::read($p),true,32,JSON_THROW_ON_ERROR);$keys=array_keys($r['files']??[]);$wanted=array_keys($this->plan());sort($keys);sort($wanted);Installer::need(($r['schema']??null)===1&&$keys===$wanted,'Invalid voice installation record.');foreach($r['files']as$p=>$hash){$p=$this->at($p);Installer::regularPath($p);Installer::need(is_file($p)&&is_string($hash)&&hash_equals($hash,hash_file('sha256',$p)),'Customized voice backend needs review: '.$p);}return $r;}
    public function check():array{Installer::need(function_exists('posix_geteuid')&&posix_geteuid()===0,'Use sudo sh announcements-install.sh.');foreach(['/usr/bin/php','/usr/bin/sudo','/usr/sbin/visudo','/usr/sbin/asterisk','/usr/bin/sox','/usr/bin/crontab']as$p)Installer::need(is_executable($p),'Required ASL3/PHP/SoX/cron component missing: '.$p);$r=$this->record();$plan=$this->plan();foreach($plan as$p=>$v){Installer::regularPath($this->at($p));if(!$r)Installer::need(!file_exists($this->at($p)),'Unmanaged voice destination: '.$p);}return $plan;}
    public function install(bool $check=false):void{
        $plan=$this->check();if($check){echo "Native Voice Announcements prerequisites passed; no changes.\n";return;}
        foreach(['/usr/local/lib/nodemin'=>0755,'/usr/local/sbin'=>0755,'/etc/sudoers.d'=>0750,'/etc/cron.d'=>0755,'/var/lib/nodemin/install'=>0700,'/var/lib/nodemin/announcements'=>0755,'/var/lib/nodemin/announcements/audio'=>0755,'/var/backups/nodemin'=>0700]as$p=>$mode)Installer::directory($this->at($p),$mode);
        $media=$this->at('/mp3');Installer::regularPath($media);if(!file_exists($media)){Installer::directory($media,02775);$www=posix_getpwnam('www-data');Installer::need(is_array($www)&&chgrp($media,$www['gid']),'Cannot prepare audio library.');}
        $lockPath=$this->at('/var/lib/nodemin/announcements/lock');Installer::regularPath($lockPath);$lock=fopen($lockPath,'c');Installer::need($lock!==false&&flock($lock,LOCK_EX|LOCK_NB),'Voice service busy. Retry when playback operations finish.');
        try{$this->record();$backup=$this->at('/var/backups/nodemin/voice-install-'.gmdate('Ymd-His').'-'.bin2hex(random_bytes(4)));Installer::directory($backup,0700);$before=[];$written=[];
            foreach([...array_keys($plan),self::RECORD]as$p){$before[$p]=is_file($this->at($p))?[Installer::read($this->at($p)),fileperms($this->at($p))&0777]:null;if($before[$p])Installer::put($backup.'/'.hash('sha256',$p),$before[$p][0],0600);}
            Installer::put($backup.'/sudoers',self::RULE,0440);$p=proc_open(['/usr/sbin/visudo','-cf',$backup.'/sudoers'],[0=>['file','/dev/null','r'],1=>['file','/dev/null','w'],2=>['file','/dev/null','w']],$pipes);Installer::need(is_resource($p)&&proc_close($p)===0,'Voice sudo rule validation failed.');
            try{foreach($plan as$p=>[$s,$mode]){Installer::put($this->at($p),$s,$mode);$written[]=$p;}Installer::put($this->at(self::RECORD),Installer::encode(['schema'=>1,'backup'=>$backup,'files'=>array_map(fn($v)=>hash('sha256',$v[0]),$plan)]),0600);}catch(\Throwable $e){foreach(array_reverse($written)as$p)if($before[$p])Installer::put($this->at($p),...$before[$p]);else Installer::remove($this->at($p));throw $e;}
        }finally{flock($lock,LOCK_UN);fclose($lock);}
        echo "Native NodeMin Voice Announcements installed. No radio playback, ASL3 restart or legacy removal performed.\n";
        if(!is_executable('/usr/bin/piper'))echo "Speech generation needs an installed Piper binary and voice models. Upload, recording and playback do not require Piper.\n";
    }
    public function remove():void{
        Installer::need(posix_geteuid()===0,'Use sudo sh announcements-install.sh --uninstall.');$r=$this->record();if(!$r){echo "Native voice backend is not installed.\n";return;}
        $p=$this->at('/var/lib/nodemin/announcements/lock');Installer::regularPath($p);$f=fopen($p,'c');Installer::need($f!==false&&flock($f,LOCK_EX|LOCK_NB),'Voice operation running. Retry after it finishes.');
        try{$this->record();$backup=$this->at('/var/backups/nodemin/voice-removed-'.gmdate('Ymd-His').'-'.bin2hex(random_bytes(4)));Installer::directory($backup,0700);$before=[];$removed=[];$paths=[...array_reverse(array_keys($this->plan())),self::RECORD];
            foreach($paths as$p){$before[$p]=[Installer::read($this->at($p)),fileperms($this->at($p))&0777];Installer::put($backup.'/'.hash('sha256',$p),$before[$p][0],0600);}
            $state=$this->at('/var/lib/nodemin/announcements/schedules.json');Installer::regularPath($state);if(is_file($state)){Installer::put($backup.'/schedules.json',Installer::read($state),0600);$jobs=json_decode(Installer::read($state),true,32,JSON_THROW_ON_ERROR);Installer::need(($jobs['schema']??null)===1&&is_array($jobs['jobs']??null),'Invalid schedule store.');foreach($jobs['jobs']as&$job)$job['enabled']=false;unset($job);Installer::put($state,Installer::encode($jobs),0600);}
            try{foreach($paths as$p){Installer::remove($this->at($p));$removed[]=$p;}}catch(\Throwable $e){foreach(array_reverse($removed)as$p)Installer::put($this->at($p),...$before[$p]);if(is_file($backup.'/schedules.json'))Installer::put($state,Installer::read($backup.'/schedules.json'),0600);throw $e;}
        }finally{flock($f,LOCK_UN);fclose($f);}echo "Native voice helper and scheduler removed. Audio, schedules, audit and private backups retained.\n";
    }
}
