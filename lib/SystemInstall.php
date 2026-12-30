<?php
// W5UOK edit 2026-12-29: bundled System Manager lifecycle; never edits live firewall rules.
declare(strict_types=1);
namespace NodeMin;
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
class SystemInstall {
    const RECORD='/var/lib/nodemin/install/system-install.json';
    const HELPERS=['nodemin-firewall-readonly','nodemin-firewall-editor','nodemin-system-readonly','nodemin-firewall-audit','nodemin-asterisk'];
    const LIBS=['runtime.php','firewall.php','status.php','audit.php','asterisk.php'];
    const RULE="# W5UOK edit 2026-12-29: NodeMin-owned fixed system helpers; no web command arguments.\nwww-data ALL=(root) NOPASSWD: /usr/local/sbin/nodemin-firewall-readonly \"\", /usr/local/sbin/nodemin-firewall-editor \"\", /usr/local/sbin/nodemin-system-readonly \"\", /usr/local/sbin/nodemin-firewall-audit \"\", /usr/local/sbin/nodemin-asterisk \"\"\n";
    public function __construct(public string $package,public string $prefix=''){}
    public function at(string $path):string{return $this->prefix.$path;}
    public function paths():array{return [...array_map(fn($n)=>'/usr/local/lib/nodemin/system/'.$n,self::LIBS),...array_map(fn($n)=>'/usr/local/sbin/'.$n,self::HELPERS),'/etc/sudoers.d/nodemin-system-manager'];}
    protected function prerequisites():void{
        Installer::need(PHP_VERSION_ID>=80200,'PHP CLI 8.2+ is required.');
        foreach(['/usr/bin/php','/usr/bin/sudo','/usr/sbin/visudo','/usr/bin/ip','/usr/bin/ss','/usr/bin/getconf','/usr/bin/systemctl','/usr/bin/systemd-run']as$p)Installer::need(is_executable($p),'Missing '.$p.'. Install Debian php-cli, sudo, iproute2 and util-linux.');
        Installer::need(function_exists('posix_geteuid')&&posix_geteuid()===0,'Use sudo sh system-install.sh.');
    }
    public function record():?array{
        $p=$this->at(self::RECORD);Installer::regularPath($p);if(!file_exists($p))return null;
        $r=json_decode(Installer::read($p),true,32,JSON_THROW_ON_ERROR);$keys=array_keys($r['files']??[]);$expected=$this->paths();sort($keys);sort($expected);
        $legacy=array_values(array_diff($expected,['/usr/local/lib/nodemin/system/asterisk.php','/usr/local/sbin/nodemin-asterisk']));Installer::need(($r['schema']??null)===1&&($keys===$expected||$keys===$legacy),'Unexpected NodeMin System Manager installation record.');
        foreach($r['files']as$path=>$hash){Installer::need(is_string($hash)&&preg_match('/^[a-f0-9]{64}$/D',$hash)===1,'Invalid System Manager checksum.');$p=$this->at($path);Installer::regularPath($p);Installer::need(is_file($p)&&hash_file('sha256',$p)===$hash,'Customized or missing System Manager file: '.$path.'. Restore it before updating or uninstalling.');}
        return $r;
    }
    public function pending():void{
        $dir=$this->at('/var/lib/nodemin/system/firewall');Installer::regularPath($dir);
        foreach(glob($dir.'/*.json')?:[]as$p){Installer::regularPath($p);$r=json_decode(Installer::read($p),true,32,JSON_THROW_ON_ERROR);Installer::need(!in_array($r['state']??'',['pending','rollback_failed'],true),'Finish or revert the pending NodeMin firewall change before updating or removing System Manager.');}
    }
    public function plan():array{
        $this->prerequisites();$this->pending();$record=$this->record();$plan=[];
        foreach(self::LIBS as$name)$plan['/usr/local/lib/nodemin/system/'.$name]=[Installer::read($this->package.'/services/system/'.$name),0644];
        foreach(self::HELPERS as$name)$plan['/usr/local/sbin/'.$name]=[Installer::read($this->package.'/services/system/'.$name),0755];
        $plan['/etc/sudoers.d/nodemin-system-manager']=[self::RULE,0440];
        foreach($plan as$path=>$entry){$p=$this->at($path);Installer::regularPath($p);if(!$record||!array_key_exists($path,$record['files']))Installer::need(!file_exists($p),'Refusing unmanaged System Manager file: '.$path);}
        return $plan;
    }
    protected function validateRule(string $path):void{
        $p=proc_open(['/usr/sbin/visudo','-cf',$path],[0=>['file','/dev/null','r'],1=>['file','/dev/null','w'],2=>['file','/dev/null','w']],$pipes);
        Installer::need(is_resource($p)&&proc_close($p)===0,'NodeMin System Manager sudo rule validation failed.');
    }
    protected function put(string $path,string $data,int $mode):void{Installer::put($this->at($path),$data,$mode);}
    public function initialAccess():void{
        // Seed only a missing access list; an existing empty list remains an explicit denial.
        $dir=$this->at('/etc/nodemin');foreach(['config.json','users.json','accounts.lock']as$n)Installer::regularPath($dir.'/'.$n);
        $lock=fopen($dir.'/accounts.lock','c');Installer::need($lock!==false&&flock($lock,LOCK_EX),'Account storage busy.');
        try{$path=$dir.'/config.json';$c=json_decode(Installer::read($path),true,32,JSON_THROW_ON_ERROR);if(array_key_exists('system_manager_users',$c))return;
            $u=json_decode(Installer::read($dir.'/users.json'),true,32,JSON_THROW_ON_ERROR)['users']??[];$admins=$c['user_admin_users']??[];
            Installer::need(is_array($admins)&&is_array($u),'Invalid administrator configuration.');$c['system_manager_users']=array_values(array_intersect($admins,array_keys($u)));
            Installer::put($path,Installer::encode($c),0640,PHP_OS_FAMILY==='Windows'?0:posix_getpwnam('www-data')['gid']);
        }finally{flock($lock,LOCK_UN);fclose($lock);}
    }
    private function layout():void{
        foreach(['/usr/local/lib/nodemin/system'=>0755,'/usr/local/sbin'=>0755,'/etc/sudoers.d'=>0750,'/var/lib/nodemin/install'=>0700,'/var/lib/nodemin/system'=>0700,'/var/lib/nodemin/system/firewall'=>0700,'/var/lib/nodemin/system/asterisk'=>0700,'/var/log/nodemin/system'=>0700,'/var/backups/nodemin'=>0700]as$p=>$mode){$target=$this->at($p);Installer::regularPath($target);if(!is_dir($target))Installer::directory($target,$mode);}
    }
    public function install(bool $check=false):void{
        $plan=$this->plan();if($check){echo "Bundled NodeMin System Manager checks passed. No firewall rules changed.\n";return;}
        $this->layout();$this->maintenance(fn()=>$this->writePlan($plan));
    }
    private function maintenance(callable $body):void{
        $dir=$this->at('/var/lib/nodemin/system/firewall');Installer::regularPath($dir.'/lock');$lock=fopen($dir.'/lock','c');Installer::need($lock!==false,'System Manager maintenance lock unavailable.');
        try{Installer::need(flock($lock,LOCK_EX|LOCK_NB),'A firewall operation is running. Try again shortly.');$this->pending();$this->record();$body();}
        finally{flock($lock,LOCK_UN);fclose($lock);}
    }
    private function writePlan(array $plan):void{
        $backup='/var/backups/nodemin/system-'.gmdate('Ymd-His').'-'.bin2hex(random_bytes(4));Installer::directory($this->at($backup),0700);$before=[];$written=[];
        foreach([...array_keys($plan),self::RECORD]as$path){$p=$this->at($path);$before[$path]=is_file($p)?[Installer::read($p),fileperms($p)&0777]:null;if($before[$path])Installer::put($this->at($backup).'/'.hash('sha256',$path),$before[$path][0],0600);}
        $tmp=$this->at($backup).'/sudoers';Installer::put($tmp,self::RULE,0440);$this->validateRule($tmp);
        try{
            foreach($plan as$path=>[$data,$mode]){$this->put($path,$data,$mode);$written[]=$path;}
            $this->put(self::RECORD,Installer::encode(['schema'=>1,'backup'=>$backup,'files'=>array_map(fn($v)=>hash('sha256',$v[0]),$plan)]),0600);
        }catch(\Throwable $e){foreach(array_reverse($written)as$path){$old=$before[$path];if($old)Installer::put($this->at($path),$old[0],$old[1]);else Installer::remove($this->at($path));}throw new \RuntimeException('System Manager install stopped; previous files restored. '.$e->getMessage());}
        echo "Native NodeMin System Manager installed. No separate Supermon package is required.\nNo firewall rules or ASL3 services changed. Backup: $backup\n";
    }
    public function remove():void{
        $this->prerequisites();$this->pending();$r=$this->record();if(!$r){echo "NodeMin System Manager backend is not installed.\n";return;}
        $this->maintenance(fn()=>$this->removeFiles());
    }
    private function removeFiles():void{
        $backup='/var/backups/nodemin/system-removed-'.gmdate('Ymd-His').'-'.bin2hex(random_bytes(4));Installer::directory($this->at($backup),0700);$paths=[...array_keys($this->record()['files']),self::RECORD];$before=[];
        foreach($paths as$path){$p=$this->at($path);$before[$path]=[Installer::read($p),fileperms($p)&0777];Installer::put($this->at($backup).'/'.hash('sha256',$path),$before[$path][0],0600);}
        // Revoke web access first; keep private change journals and audit history for recovery.
        $paths=array_values(array_unique(['/etc/sudoers.d/nodemin-system-manager',...$paths]));$removed=[];
        try{foreach($paths as$path){Installer::remove($this->at($path));$removed[]=$path;}}
        catch(\Throwable $e){foreach(array_reverse($removed)as$path)Installer::put($this->at($path),$before[$path][0],$before[$path][1]);throw new \RuntimeException('System Manager removal stopped; files restored. '.$e->getMessage());}
        echo "NodeMin System Manager backend removed. Firewall rules, logs and other packages preserved. Recovery: $backup\n";
    }
}
