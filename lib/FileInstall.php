<?php
// W5UOK edit 2026-12-29: independent, transactional lifecycle for NodeMin File Loader & Editor.
declare(strict_types=1);namespace NodeMin;if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
class FileInstall {
    const RECORD='/var/lib/nodemin/install/files-install.json';
    const RULE="# W5UOK edit 2026-12-29: exact NodeMin file helper only, with no command arguments.\nwww-data ALL=(root) NOPASSWD: /usr/local/sbin/nodemin-files \"\"\n";
    const PATHS=['/usr/local/lib/nodemin/FileService.php','/usr/local/sbin/nodemin-files','/etc/sudoers.d/nodemin-files'];
    public function __construct(public string $package,public string $prefix=''){}
    public function at(string $p):string{return $this->prefix.$p;}
    protected function prerequisites():void{Installer::need(function_exists('posix_geteuid')&&posix_geteuid()===0,'Use sudo sh files-install.sh.');foreach(['/usr/bin/php','/usr/bin/sudo','/usr/sbin/visudo']as$p)Installer::need(is_executable($p),'Debian PHP CLI and sudo are required.');}
    protected function validate(string $p):void{$c=proc_open(['/usr/sbin/visudo','-cf',$p],[0=>['file','/dev/null','r'],1=>['file','/dev/null','w'],2=>['file','/dev/null','w']],$pipes);Installer::need(is_resource($c)&&proc_close($c)===0,'File editor sudo rule validation failed.');}
    protected function put(string $p,string $data,int $mode):void{Installer::put($this->at($p),$data,$mode);}
    public function record():?array{
        $p=$this->at(self::RECORD);Installer::regularPath($p);if(!is_file($p))return null;$r=json_decode(Installer::read($p),true,32,JSON_THROW_ON_ERROR);$keys=array_keys($r['files']??[]);$expected=self::PATHS;sort($keys);sort($expected);Installer::need(($r['schema']??null)===1&&$keys===$expected,'Invalid file editor installation record.');
        foreach($r['files']as$name=>$hash){$p=$this->at($name);Installer::regularPath($p);Installer::need(is_file($p)&&is_string($hash)&&hash_file('sha256',$p)===$hash,'Customized or missing file editor backend: '.$name);}
        return $r;
    }
    public function check():array{
        $this->prerequisites();$r=$this->record();$plan=[self::PATHS[0]=>[Installer::read($this->package.'/services/FileService.php'),0644],self::PATHS[1]=>[Installer::read($this->package.'/services/nodemin-files'),0755],self::PATHS[2]=>[self::RULE,0440]];
        foreach($plan as$p=>$v){Installer::regularPath($this->at($p));if(!$r)Installer::need(!file_exists($this->at($p)),'Unmanaged file editor destination: '.$p);}return $plan;
    }
    private function layout():void{foreach(['/usr/local/lib/nodemin'=>0755,'/usr/local/sbin'=>0755,'/etc/sudoers.d'=>0750,'/var/lib/nodemin/install'=>0700,'/var/lib/nodemin/file-editor'=>0700,'/var/lib/nodemin/file-editor/grants'=>0700,'/var/backups/nodemin/file-editor'=>0700]as$p=>$mode){$p=$this->at($p);Installer::regularPath($p);if(!is_dir($p))Installer::directory($p,$mode);}}
    private function locked(callable $fn):void{$p=$this->at('/var/lib/nodemin/file-editor/lock');Installer::regularPath($p);$lock=fopen($p,'c');Installer::need($lock!==false&&flock($lock,LOCK_EX|LOCK_NB),'An editor operation is running. Try again shortly.');try{$fn();}finally{flock($lock,LOCK_UN);fclose($lock);}}
    private function revoke():void{foreach(glob($this->at('/var/lib/nodemin/file-editor/grants/*.json'))?:[]as$p)if(preg_match('/^[a-f0-9]{64}\.json$/D',basename($p))===1)Installer::remove($p);}
    public function install(bool $check=false):void{
        $plan=$this->check();if($check){echo "File Loader & Editor prerequisites passed; no files changed.\n";return;}$this->layout();
        $this->locked(function()use($plan){$this->record();$backup=$this->at('/var/backups/nodemin/files-install-'.gmdate('Ymd-His').'-'.bin2hex(random_bytes(4)));Installer::directory($backup,0700);$before=[];$written=[];
            foreach([...self::PATHS,self::RECORD]as$p){$path=$this->at($p);$before[$p]=is_file($path)?[Installer::read($path),fileperms($path)&0777]:null;if($before[$p])Installer::put($backup.'/'.hash('sha256',$p),$before[$p][0],0600);}
            Installer::put($backup.'/sudoers',self::RULE,0440);$this->validate($backup.'/sudoers');
            try{foreach($plan as$p=>[$data,$mode]){$this->put($p,$data,$mode);$written[]=$p;}$this->put(self::RECORD,Installer::encode(['schema'=>1,'backup'=>$backup,'files'=>array_map(fn($e)=>hash('sha256',$e[0]),$plan)]),0600);}
            catch(\Throwable $e){foreach(array_reverse($written)as$p){$old=$before[$p];if($old)Installer::put($this->at($p),$old[0],$old[1]);else Installer::remove($this->at($p));}throw new \RuntimeException('File editor install stopped; previous files restored. '.$e->getMessage());}
            $this->revoke();echo "NodeMin File Loader & Editor backend installed. No configuration files were edited or services reloaded.\n";
        });
    }
    public function remove():void{
        $this->prerequisites();if(!$this->record()){echo "File editor backend is not installed.\n";return;}
        $this->locked(function(){$this->record();$backup=$this->at('/var/backups/nodemin/files-removed-'.gmdate('Ymd-His').'-'.bin2hex(random_bytes(4)));Installer::directory($backup,0700);$before=[];$removed=[];$paths=[self::PATHS[2],self::PATHS[1],self::PATHS[0],self::RECORD];
            foreach($paths as$p){$before[$p]=[Installer::read($this->at($p)),fileperms($this->at($p))&0777];Installer::put($backup.'/'.hash('sha256',$p),$before[$p][0],0600);}
            try{foreach($paths as$p){Installer::remove($this->at($p));$removed[]=$p;}}catch(\Throwable $e){foreach(array_reverse($removed)as$p)Installer::put($this->at($p),$before[$p][0],$before[$p][1]);throw $e;}
            $this->revoke();echo "File editor backend removed. Edited files, backups and audit history were preserved.\n";
        });
    }
}
