<?php
// W5UOK edit 2026-12-29: root-managed independent accounts and private runtime setup.
declare(strict_types=1);
namespace NodeMin;
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
final class Accounts {
    public string $private;public string $webState;
    public function __construct(string $prefix=''){$prefix=rtrim(str_replace('\\','/',$prefix),'/');$this->private=$prefix.'/etc/nodemin';$this->webState=$prefix.'/var/lib/nodemin/web';}
    public function layout(): int {
        $account=PHP_OS_FAMILY==='Windows'?['uid'=>0,'gid'=>0]:posix_getpwnam('www-data');Installer::need(is_array($account),'Debian www-data account required.');$gid=$account['gid'];
        Installer::directory(dirname($this->webState),0711);Installer::directory($this->private,0750);
        if(PHP_OS_FAMILY!=='Windows')Installer::need(chgrp($this->private,$gid),'Cannot protect private settings.');
        foreach([$this->webState,$this->webState.'/sessions',$this->webState.'/cache']as$path){Installer::directory($path,0700);if(PHP_OS_FAMILY!=='Windows')Installer::need(chown($path,$account['uid'])&&chgrp($path,$gid),'Cannot set runtime owner.');}
        if(!is_file($this->private.'/config.json'))Installer::put($this->private.'/config.json',Installer::encode(['nodes'=>[],'ami'=>['host'=>'127.0.0.1','port'=>5038,'username'=>'','secret'=>'']]),0640,$gid);
        return $gid;
    }
    public function set(string $username,string $first,string $second): void {
        Installer::need(preg_match('/^[A-Za-z0-9_-]{3,32}$/D',$username)===1,'Use a username of 3-32 letters, numbers, underscores or hyphens.');
        Installer::need(hash_equals($first,$second),'Passwords do not match.');Installer::need(strlen($first)>=12&&strlen($first)<=72&&!str_contains($first,"\0")&&preg_match('//u',$first)===1,'Use 12-72 UTF-8 bytes without null characters.');
        $gid=$this->layout();$path=$this->private.'/users.json';Installer::regularPath($path);
        $lock=fopen($this->private.'/accounts.lock','c');Installer::need($lock!==false&&flock($lock,LOCK_EX),'Cannot lock account settings.');
        try{$data=is_file($path)?json_decode(Installer::read($path),true,64,JSON_THROW_ON_ERROR):['users'=>[]];Installer::need(is_array($data['users']??null),'Invalid account configuration.');Installer::need(isset($data['users'][$username])||count($data['users'])<64,'Account limit reached.');$data['users'][$username]=['hash'=>password_hash($first,PASSWORD_BCRYPT),'version'=>bin2hex(random_bytes(16))];Installer::put($path,Installer::encode($data),0640,$gid);}finally{flock($lock,LOCK_UN);fclose($lock);}
    }
    public function interactive(): void {
        $tty=fopen('/dev/tty','r+');Installer::need($tty!==false,'An interactive terminal is required.');
        fwrite($tty,'NodeMin username (new user or existing account to update): ');$username=fgets($tty,128);Installer::need($username!==false,'Input cancelled.');
        $run=static function(array $args): string {$p=proc_open($args,[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes);Installer::need(is_resource($p),'Cannot read terminal settings.');fclose($pipes[0]);$out=stream_get_contents($pipes[1]);fclose($pipes[1]);stream_get_contents($pipes[2]);fclose($pipes[2]);Installer::need(proc_close($p)===0,'Terminal command failed.');return trim($out);};
        $saved=$run(['/usr/bin/stty','-F','/dev/tty','-g']);Installer::need(preg_match('/^[a-fA-F0-9:]+$/D',$saved)===1,'Unexpected terminal settings.');$done=false;
        $restore=static function()use($saved,$run,&$done){if(!$done){$done=true;$run(['/usr/bin/stty','-F','/dev/tty',$saved]);}};register_shutdown_function(static function()use($restore){try{$restore();}catch(\Throwable){}});
        if(function_exists('pcntl_async_signals')){pcntl_async_signals(true);foreach([SIGINT,SIGTERM,SIGHUP]as$signal)pcntl_signal($signal,static function()use($restore){$restore();exit(130);});}
        try{$run(['/usr/bin/stty','-F','/dev/tty','-echo']);fwrite($tty,'New password (12-72 UTF-8 bytes): ');$a=fgets($tty,1025);fwrite($tty,"\nRepeat password: ");$b=fgets($tty,1025);fwrite($tty,"\n");Installer::need($a!==false&&$b!==false,'Input cancelled.');$this->set(trim($username),rtrim($a,"\r\n"),rtrim($b,"\r\n"));}finally{$restore();fclose($tty);}
        echo "NodeMin account saved. Previous sessions for that account must sign in again.\n";
    }
}
