<?php
// W5UOK edit 2026-12-29: independent NodeMin login, CSRF and bounded throttling.
declare(strict_types=1);
if (!defined('NODEMIN')) { http_response_code(404); exit; }
require_once __DIR__.'/SessionPolicy.php';
final class NmAuth {
    // W5UOK edit 2026-12-30: two-hour inactivity timeout shared with native authentication.
    public const IDLE_SECONDS=NmSessionPolicy::IDLE_SECONDS;
    public array $users;
    public function __construct(public string $private, public string $state) {
        $raw=nm_read($private.'/users.json',131072);$data=json_decode($raw,true);
        if(!is_array($data)||!is_array($data['users']??null))throw new RuntimeException('NodeMin accounts are not configured.');
        $this->users=$data['users'];
        if(!is_dir($state.'/sessions'))throw new RuntimeException('NodeMin session directory is missing.');
    }
    public function start(): void {
        $secure=($_SERVER['HTTPS']??'')==='on'||($_SERVER['SERVER_PORT']??'')==='443';
        if(!$secure)throw new RuntimeException('Use a trusted HTTPS address for NodeMin login and audio.');
        session_save_path($this->state.'/sessions');session_name('nodemin1');
        session_start(['use_strict_mode'=>1,'serialize_handler'=>'php','cookie_httponly'=>true,'cookie_secure'=>true,'cookie_samesite'=>'Lax','cookie_path'=>'/nodemin/','gc_probability'=>1,'gc_divisor'=>100,'gc_maxlifetime'=>self::IDLE_SECONDS]);
        $_SESSION['csrf']??=bin2hex(random_bytes(24));
    }
    public function valid(bool $touch=false): bool {
        $user=$_SESSION['user']??'';$entry=is_string($user)?($this->users[$user]??null):null;
        $valid=is_array($entry)&&is_string($entry['version']??null)&&is_string($_SESSION['version']??null)&&hash_equals($entry['version'],$_SESSION['version'])&&time()-(int)($_SESSION['active']??0)<self::IDLE_SECONDS;
        if($valid&&$touch)$_SESSION['active']=time();return $valid;
    }
    public function csrf(mixed $token): bool {return is_string($token)&&isset($_SESSION['csrf'])&&hash_equals($_SESSION['csrf'],$token);}
    public function rate(callable $body): mixed {
        $path=$this->state.'/login-rate.json';$file=fopen($path,'c+');if(!$file)throw new RuntimeException('Login throttling unavailable.');if(!flock($file,LOCK_EX|LOCK_NB)){fclose($file);throw new RuntimeException('Login is busy. Please try again shortly.');}
        try{
            chmod($path,0600);$raw=(string)stream_get_contents($file,131073);if(strlen($raw)>131072)throw new RuntimeException('Login throttling unavailable.');
            $records=$raw===''?[]:json_decode($raw,true);if(!is_array($records))throw new RuntimeException('Login throttling unavailable.');
            $now=time();foreach($records as$key=>$entry)if(!is_array($entry)||$now-(int)($entry['since']??0)>=900)unset($records[$key]);
            $result=$body($records,$now);$encoded=json_encode($records,JSON_THROW_ON_ERROR);rewind($file);ftruncate($file,0);if(fwrite($file,$encoded)!==strlen($encoded))throw new RuntimeException('Cannot save login throttle.');fflush($file);return $result;
        }finally{flock($file,LOCK_UN);fclose($file);}
    }
    public function login(mixed $username,mixed $password): bool {
        if(!is_string($username)||!is_string($password)||strlen($password)>72||strlen($username)>32)return false;
        $ip=filter_var($_SERVER['REMOTE_ADDR']??'',FILTER_VALIDATE_IP)?:'unknown';$key=hash('sha256',$ip);
        $ok=$this->rate(function(array &$records,int $now)use($key,$username,$password){
            if(($records[$key]['count']??0)>=5||(!isset($records[$key])&&count($records)>=512))return false;
            $entry=$this->users[$username]??null;
            // A fixed dummy bcrypt hash keeps unknown-account checks on the same path.
            $hash=is_array($entry)&&is_string($entry['hash']??null)?$entry['hash']:'$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.';
            $valid=password_verify($password,$hash)&&is_array($entry)&&is_string($entry['version']??null);
            if($valid)unset($records[$key]);else{$records[$key]??=['since'=>$now,'count'=>0];$records[$key]['count']++;}
            return $valid;
        });
        if($ok){session_regenerate_id(true);$_SESSION=['user'=>$username,'version'=>$this->users[$username]['version'],'active'=>time(),'csrf'=>bin2hex(random_bytes(24))];}
        return $ok;
    }
    public function logout(): void {$_SESSION=[];session_destroy();}
}
