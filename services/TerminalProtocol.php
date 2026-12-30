<?php
// W5UOK edit 2026-12-29: bounded, loopback-only OpenSSH terminal; never stores passwords or terminal contents.
declare(strict_types=1);if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
final class NmTerminalProtocol {
    public static function username(mixed $name):string{if(!is_string($name)||preg_match('/^[a-z_][a-z0-9_-]{0,31}$/D',$name)!==1)throw new RuntimeException('Enter your Pi Linux username.');return$name;}
    public static function dimensions(mixed $cols,mixed $rows):array{if(!is_int($cols)||!is_int($rows)||$cols<20||$cols>240||$rows<10||$rows>80)throw new RuntimeException('Invalid terminal dimensions.');return[$cols,$rows];}
    public static function sshCommand(string $user,array $config):array{
        self::username($user);$port=$config['ssh_port']??0;if(!is_int($port)||$port<1||$port>65535)throw new RuntimeException('Local SSH port is not configured.');
        $ssh=['/usr/bin/ssh','-tt','-F','/dev/null','-p',(string)$port,'-l',$user];
        foreach(['StrictHostKeyChecking=yes','UserKnownHostsFile=/etc/nodemin/terminal_known_hosts','GlobalKnownHostsFile=/dev/null','HostKeyAlias=nodemin-local','HostKeyAlgorithms=ssh-ed25519','UpdateHostKeys=no','PreferredAuthentications=keyboard-interactive,password','PubkeyAuthentication=no','PasswordAuthentication=yes','KbdInteractiveAuthentication=yes','NumberOfPasswordPrompts=3','ForwardAgent=no','ForwardX11=no','ClearAllForwardings=yes','PermitLocalCommand=no','ProxyCommand=none','EscapeChar=none','ConnectTimeout=8','ConnectionAttempts=1','ServerAliveInterval=15','ServerAliveCountMax=2']as$option){$ssh[]='-o';$ssh[]=$option;}$ssh[]='127.0.0.1';
        return ['/usr/bin/script','--quiet','--flush','--return','--echo=never','--command',implode(' ',array_map('escapeshellarg',$ssh)),'/dev/null'];
    }
    public static function session(string $id,string $base='/var/lib/nodemin/web',string $private='/etc/nodemin'):array{
        if(!preg_match('/^[A-Za-z0-9,-]{16,128}$/D',$id))throw new RuntimeException('Sign in to NodeMin again.');$path=$base.'/sessions/sess_'.$id;self::regular($path);
        if(!is_file($path)||($base==='/var/lib/nodemin/web'&&fileowner($path)!==posix_geteuid()))throw new RuntimeException('Sign in to NodeMin again.');$f=fopen($path,'rb');try{if(!flock($f,LOCK_SH|LOCK_NB))throw new RuntimeException('NodeMin session is busy.');$raw=stream_get_contents($f,16385);flock($f,LOCK_UN);}finally{fclose($f);}
        $s=NmNodeControlService::sessionValues($raw);$users=self::json($private.'/users.json');$u=$users['users'][$s['user']??'']??null;$now=time();
        if(!is_array($u)||!is_string($s['version']??null)||!is_string($u['version']??null)||!hash_equals($u['version'],$s['version'])||!is_int($s['active']??null)||$s['active']>$now+60||$now-$s['active']>=NmSessionPolicy::IDLE_SECONDS||!is_string($s['csrf']??null)||!preg_match('/^[A-Za-z0-9_-]{3,32}$/D',$s['user']??''))throw new RuntimeException('Sign in to NodeMin again.');return$s;
    }
    public static function regular(string $path):void{for($p=$path;$p!==dirname($p);$p=dirname($p))if(is_link($p))throw new RuntimeException('Linked terminal storage is not allowed.');}
    public static function json(string $path):array{self::regular($path);clearstatcache(true,$path);if(!is_file($path)||filesize($path)>131072||fileowner($path)!==0)throw new RuntimeException('Terminal configuration unavailable.');$d=json_decode(file_get_contents($path),true,16,JSON_THROW_ON_ERROR);if(!is_array($d))throw new RuntimeException('Invalid terminal configuration.');return$d;}
    public static function origin(string $first,array $headers):array{
        $host=$headers['host']??'';$origin=$headers['origin']??'';$key=$headers['sec-websocket-key']??'';
        if($first!=='GET / HTTP/1.1'||!preg_match('/^(?:[A-Za-z0-9.-]+|\[[a-fA-F0-9:]+\])(?::[0-9]{1,5})?$/D',$host)||strtolower($origin)!==strtolower('https://'.$host)||strtolower($headers['upgrade']??'')!=='websocket'||($headers['sec-websocket-version']??'')!=='13'||strlen(base64_decode($key,true)?:'')!==16)throw new RuntimeException('Invalid terminal origin or handshake.');
        if(!preg_match('/(?:^|;\s*)nodemin1=([A-Za-z0-9,-]{16,128})(?:;|$)/',$headers['cookie']??'',$m))throw new RuntimeException('NodeMin login required.');return[$key,$m[1]];
    }
    public static function resize(int $pid,int $cols,int $rows):bool{
        self::dimensions($cols,$rows);$children=@file_get_contents('/proc/'.$pid.'/task/'.$pid.'/children');if(!is_string($children))return false;
        foreach(array_slice(preg_split('/\s+/',trim($children)),0,8)as$child){if(!ctype_digit($child))continue;$tty=@readlink('/proc/'.$child.'/fd/0');if(!is_string($tty)||!preg_match('#^/dev/pts/[0-9]{1,8}$#D',$tty))continue;
            $p=proc_open(['/usr/bin/stty','--file',$tty,'rows',(string)$rows,'cols',(string)$cols],[0=>['file','/dev/null','r'],1=>['file','/dev/null','w'],2=>['file','/dev/null','w']],$pipes);return is_resource($p)&&proc_close($p)===0;
        }return false;
    }
}
