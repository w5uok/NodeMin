<?php
// W5UOK edit 2026-12-29: one exact sudo command, root-owned service and explicit administrator recovery.
declare(strict_types=1);
namespace NodeMin;
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
final class AdminInstall {
    const PATH='/etc/sudoers.d/nodemin-administration';
    const LEGACY_RULE="# W5UOK edit 2026-12-29: exact installed NodeMin administration service only.\nwww-data ALL=(root) NOPASSWD: /usr/bin/php /var/www/html/nodemin/app/AccountService.php\n";
    const RULE=self::LEGACY_RULE."www-data ALL=(root) NOPASSWD: /usr/bin/php /var/www/html/nodemin/app/NodeControlService.php\n";
    public static function check(): void{
        Installer::regularPath(self::PATH);
        Installer::need(!file_exists(self::PATH)||in_array(Installer::read(self::PATH),[self::RULE,self::LEGACY_RULE],true),'An unmanaged NodeMin administration sudo rule exists. Review it using sudo visudo.');
        Installer::need(is_executable('/usr/sbin/visudo')&&is_executable('/usr/bin/sudo')&&is_executable('/usr/bin/php'),'Debian sudo, visudo and PHP CLI are required for Settings administration.');
    }
    public static function install(): void{
        self::check();$tmp=tempnam('/etc/sudoers.d','.nodemin-check-');Installer::need($tmp!==false,'Cannot validate administration grant.');
        try{Installer::put($tmp,self::RULE,0440);$p=proc_open(['/usr/sbin/visudo','-cf',$tmp],[0=>['file','/dev/null','r'],1=>['file','/dev/null','w'],2=>['file','/dev/null','w']],$pipes);Installer::need(is_resource($p)&&proc_close($p)===0,'Administration sudo rule validation failed.');Installer::put(self::PATH,self::RULE,0440);}finally{if(is_file($tmp))Installer::remove($tmp);}
    }
    public static function remove(): void{self::check();Installer::remove(self::PATH);}
    public static function administrator(?string $name=null): void{
        $a=new Accounts();$gid=$a->layout();$lock=fopen($a->private.'/accounts.lock','c');Installer::need($lock!==false&&flock($lock,LOCK_EX),'Account storage busy.');
        try{$path=$a->private.'/config.json';$c=json_decode(Installer::read($path),true,32,JSON_THROW_ON_ERROR);$u=json_decode(Installer::read($a->private.'/users.json'),true,32,JSON_THROW_ON_ERROR)['users'];
            if($name!==null){Installer::need(isset($u[$name]),'Create that NodeMin account first.');$list=$c['user_admin_users']??[];Installer::need(is_array($list),'Invalid administrator list.');$list[]=$name;$c['user_admin_users']=array_values(array_unique($list));}
            elseif(!array_key_exists('user_admin_users',$c)&&count($u)===1)$c['user_admin_users']=array_keys($u);
            else return;
            Installer::put($path,Installer::encode($c),0640,$gid);
        }finally{flock($lock,LOCK_UN);fclose($lock);}
    }
}
