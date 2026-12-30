<?php
// W5UOK edit 2026-12-30: administrator-only certificate status and fixed asynchronous Certbot jobs.
declare(strict_types=1);if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
final class NmHttps {
    public const STATE='/var/lib/nodemin/https';
    public const PAM="# W5UOK edit 2026-12-30: Pi password verification for HTTPS changes only.\n@include common-auth\n@include common-account\n";
    private mixed $runner;
    public function __construct(mixed $runner=null,private string $prefix=''){if($runner===null){require_once '/usr/local/lib/nodemin/system/runtime.php';$runner=new \NodeMin\System\Runner();}$this->runner=$runner;}
    private function at(string $p):string{return $this->prefix.$p;}
    public static function need(bool $v,string $m):void{if(!$v)throw new RuntimeException($m);}
    public static function regular(string $path):void{for($p=$path;$p!==dirname($p);$p=dirname($p))self::need(!is_link($p),'Linked certificate-manager storage is not allowed.');}
    public static function hostname(mixed $name):string{
        self::need(is_string($name),'Enter a public hostname.');$name=strtolower(trim($name));
        self::need(strlen($name)<=253&&preg_match('/^(?=.{4,253}$)(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$/D',$name)===1&&!preg_match('/\.(local|localhost|internal|invalid|test|example|home|lan)$/D',$name),'Enter a public DNS hostname only, without https://, a port, path, wildcard, or IP address.');return $name;
    }
    public static function input(array $r):array{
        $hostname=self::hostname($r['https_hostname']??'');$email=$r['https_email']??'';
        self::need(is_string($email)&&strlen($email)<=254&&filter_var($email,FILTER_VALIDATE_EMAIL)&&!preg_match('/[\r\n\0]/',$email),'Enter a valid contact email address.');
        self::need(($r['https_terms']??'')==='1','Accept the Let’s Encrypt subscriber agreement before requesting a certificate.');
        self::need(($r['https_reachable']??'')==='1','Confirm that public TCP port 80 reaches this Pi before requesting a certificate.');return ['hostname'=>$hostname,'email'=>$email];
    }
    public static function command(array $job):array{
        $host=self::hostname($job['hostname']??'');
        if(($job['mode']??'')==='renew-test')return ['/usr/bin/certbot','renew','--cert-name',self::lineage($job['certificate']??$host),'--dry-run','--no-random-sleep-on-renew','--non-interactive'];
        self::need(($job['mode']??'')==='request'&&is_string($job['email']??null)&&filter_var($job['email'],FILTER_VALIDATE_EMAIL),'Invalid certificate job.');
        return ['/usr/bin/certbot','--apache','--non-interactive','--agree-tos','--email='.$job['email'],'--cert-name',$host,'--domain',$host,'--keep-until-expiring','--redirect'];
    }
    public static function lineage(mixed $name):string{self::need(is_string($name)&&strlen($name)<=253&&preg_match('/^[a-z0-9][a-z0-9.-]*[a-z0-9]$/D',$name)===1&&!str_contains($name,'..'),'Choose an installed certificate.');return $name;}
    public function run(array $args,float $timeout=8):string{return $this->runner->run($args,'',$timeout,65536)['text'];}
    private function unit(string $name):array{$p=[];try{$s=$this->run(['/usr/bin/systemctl','show',$name,'--property=LoadState,ActiveState,UnitFileState,Result']);foreach(explode("\n",trim($s))as$l)if(str_contains($l,'=')){[$k,$v]=explode('=',$l,2);$p[$k]=$v;}}catch(Throwable){}return $p;}
    public static function certificate(array $parsed):array{
        $names=[];foreach(explode(',',$parsed['extensions']['subjectAltName']??'')as$part)if(preg_match('/^DNS:([a-zA-Z0-9.*-]+)$/D',trim($part),$m))$names[]=strtolower($m[1]);
        return ['names'=>$names,'issuer'=>$parsed['issuer']['O']??$parsed['issuer']['CN']??'Unknown','expires_utc'=>isset($parsed['validTo_time_t'])?gmdate('c',$parsed['validTo_time_t']):null,'days_left'=>isset($parsed['validTo_time_t'])?(int)floor(($parsed['validTo_time_t']-time())/86400):null,'valid_now'=>($parsed['validFrom_time_t']??PHP_INT_MAX)<=time()&&($parsed['validTo_time_t']??0)>time()];
    }
    private function certificates():array{
        $rows=[];foreach(array_slice(glob($this->at('/etc/letsencrypt/live/*/fullchain.pem'))?:[],0,32)as$p){
            $real=realpath($p);$base=realpath($this->at('/etc/letsencrypt/archive'));if(!$real||!$base||!str_starts_with(str_replace('\\','/',$real),str_replace('\\','/',$base).'/')||filesize($real)>131072)continue;
            if($this->prefix===''&&fileowner($real)!==0)continue;$pem=file_get_contents($real);$parsed=@openssl_x509_parse($pem);if(is_array($parsed))$rows[]=['name'=>basename(dirname($p)),...self::certificate($parsed)];
        }return $rows;
    }
    public function job():?array{$p=$this->at(self::STATE.'/job.json');self::regular($p);if(!is_file($p))return null;self::need(filesize($p)<=16384,'Certificate job state is invalid.');$j=json_decode(file_get_contents($p),true,16,JSON_THROW_ON_ERROR);self::need(is_array($j),'Certificate job state is invalid.');return array_intersect_key($j,array_flip(['state','mode','hostname','message','started_utc','finished_utc','backup']));}
    public function status():array{
        $timer=$this->unit('certbot.timer');$job=$this->unit('nodemin-https.service');$site=$this->at('/etc/apache2/sites-available/000-asl3-appliance-ssl.conf');self::regular($site);$name='';$served=null;
        if(is_file($site)&&filesize($site)<=131072){$s=file_get_contents($site);if(preg_match('/^\s*ServerName\s+([^\s#]+)/mi',$s,$m))$name=$m[1];
            // Read only the configured public certificate, never a private key.
            if(preg_match('/^\s*SSLCertificateFile\s+["\x27]?([^\s"\x27#]+)/mi',$s,$m)){$p=$this->at($m[1]);$real=realpath($p);$allowed=[$this->at('/etc/letsencrypt/archive/'),$this->at('/etc/ssl/certs/')];if($real&&filesize($real)<=131072){foreach($allowed as$base)if(str_starts_with(str_replace('\\','/',$real),str_replace('\\','/',$base))){$d=@openssl_x509_parse(file_get_contents($real));if(is_array($d))$served=self::certificate($d);break;}}}
        }
        $pam=$this->at('/etc/pam.d/nodemin-https');self::regular($pam);$ready=is_executable($this->at('/usr/bin/certbot'))&&is_executable($this->at('/usr/bin/pamtester'))&&is_file($pam)&&hash_equals(self::PAM,file_get_contents($pam));
        return ['ok'=>true,'ready'=>$ready,'hostname'=>$name,'certificates'=>$this->certificates(),'served_certificate'=>$served,'renewal_enabled'=>in_array($timer['UnitFileState']??'',['enabled','enabled-runtime'],true),'renewal_active'=>($timer['ActiveState']??'')==='active','working'=>in_array($job['ActiveState']??'',['active','activating'],true),'job'=>$this->job()];
    }
    public function check(string $hostname):array{
        $hostname=self::hostname($hostname);$ips=[];foreach(@dns_get_record($hostname,DNS_A|DNS_AAAA)?:[]as$r){$ip=$r['ip']??$r['ipv6']??'';if(filter_var($ip,FILTER_VALIDATE_IP))$ips[]=$ip;}$ips=array_values(array_unique($ips));
        self::need($ips!==[],'No public A or AAAA record was found. Set up DNS or dynamic DNS first.');
        $public=true;foreach($ips as$ip)if(!filter_var($ip,FILTER_VALIDATE_IP,FILTER_FLAG_NO_PRIV_RANGE|FILTER_FLAG_NO_RES_RANGE))$public=false;
        $local=[];try{foreach(json_decode($this->run(['/usr/sbin/ip','-j','address','show']),true,32,JSON_THROW_ON_ERROR)as$iface)foreach($iface['addr_info']??[]as$a)if(is_string($a['local']??null))$local[]=inet_pton($a['local']);}catch(Throwable){}
        $match=false;foreach($ips as$ip)if(in_array(inet_pton($ip),$local,true))$match=true;
        return ['ok'=>true,'hostname'=>$hostname,'addresses'=>$ips,'direct_match'=>$match,'public_addresses'=>$public,'message'=>!$public?'This lookup includes a private/reserved address, possibly from local split DNS. Confirm that public DNS points to this Pi’s public connection and TCP 80 reaches Apache from outside your network.':($match?'DNS includes an address assigned to this Pi. Public port 80 must still reach Apache.':'DNS resolves. If this is your router’s public address, forward public TCP 80 and 443 to this Pi. DNS lookup alone cannot verify forwarding.')];
    }
    public static function verifyPi(string $username,string $password):bool{
        if(!preg_match('/^[a-z_][a-z0-9_-]{0,31}$/D',$username)||$password===''||strlen($password)>512||preg_match('/[\r\n\0]/',$password))return false;
        $user=posix_getpwnam($username);$group=posix_getgrnam('sudo');if(!$user||!$group)return false;
        if($user['uid']!==0&&$user['gid']!==$group['gid']&&!in_array($username,$group['members'],true))return false;
        self::regular('/etc/pam.d/nodemin-https');if(!is_file('/etc/pam.d/nodemin-https')||fileowner('/etc/pam.d/nodemin-https')!==0||!hash_equals(self::PAM,file_get_contents('/etc/pam.d/nodemin-https')))return false;
        // Password uses a pipe only; it is never an argument, environment variable, temporary file, or log entry.
        $p=proc_open(['/usr/bin/pamtester','nodemin-https',$username,'authenticate(PAM_DISALLOW_NULL_AUTHTOK)','acct_mgmt'],[0=>['pipe','r'],1=>['file','/dev/null','w'],2=>['file','/dev/null','w']],$pipes,null,['PATH'=>'/usr/sbin:/usr/bin:/sbin:/bin','LANG'=>'C']);if(!is_resource($p))return false;$code=-1;
        try{fwrite($pipes[0],$password."\n");fclose($pipes[0]);unset($password);$deadline=microtime(true)+15;do{$s=proc_get_status($p);if(!$s['running']){$code=$s['exitcode'];break;}usleep(20000);}while(microtime(true)<$deadline);if($code<0)proc_terminate($p,9);}finally{$closed=proc_close($p);}return ($code>=0?$code:$closed)===0;
    }
    public function authorize(array $r,string $actor,?callable $verifier=null):void{
        $dir=$this->at(self::STATE);self::regular($dir);\NodeMin\System\directory($dir,0700);$path=$dir.'/auth-rate.json';self::regular($path);
        \NodeMin\System\withLock($dir.'/auth.lock',function()use($path,$r,$actor,$verifier){$now=time();$rates=is_file($path)?json_decode(file_get_contents($path),true):[];self::need(is_array($rates),'Pi authorization unavailable.');foreach($rates as$k=>$v)if($now-($v['since']??0)>=900)unset($rates[$k]);$key=hash('sha256',$actor);self::need(($rates[$key]['count']??0)<5&&($rates['global']['count']??0)<20,'Too many incorrect Pi passwords. Try again in 15 minutes.');
            $check=$verifier??self::verifyPi(...);$ok=$check($r['pi_username']??'',$r['pi_password']??'');if(!$ok){foreach([$key,'global']as$k)$rates[$k]=['since'=>$rates[$k]['since']??$now,'count'=>($rates[$k]['count']??0)+1];\NodeMin\System\atomic($path,json_encode($rates,JSON_THROW_ON_ERROR),0600);throw new RuntimeException('Pi administrator authorization failed. Use a working root or sudo-group Linux account and its Pi password.');}unset($rates[$key]);\NodeMin\System\atomic($path,json_encode($rates,JSON_THROW_ON_ERROR),0600);
        });
    }
    public function start(string $mode,array $r,string $actor):array{
        self::need($this->prefix==='','Live certificate changes are disabled in test fixtures.');self::need(in_array($mode,['request','renew-test'],true),'Unknown certificate operation.');$status=$this->status();self::need($status['ready'],'Run sudo sh https-install.sh once to install the certificate tools.');self::need(!$status['working'],'A certificate job is already running. Refresh status.');
        if($mode==='request'){$input=self::input($r);$this->check($input['hostname']);foreach($status['certificates']as$c){if($c['name']===$input['hostname'])self::need($c['names']===[$input['hostname']],'The existing certificate covers additional names. Use Certbot manually to preserve them.');elseif(in_array($input['hostname'],$c['names'],true))throw new RuntimeException('An existing certificate already covers this hostname under a different certificate name. Review its Apache deployment manually instead of requesting a duplicate.');}}else{$name=self::lineage($r['https_hostname']??'');$cert=null;foreach($status['certificates']as$c)if($c['name']===$name)$cert=$c;self::need($cert!==null,'Choose an installed certificate.');$input=['hostname'=>self::hostname($cert['names'][0]??''),'certificate'=>$name];}
        $this->authorize($r,$actor);$script='/var/www/html/nodemin/app/HttpsJob.php';self::regular($script);self::need(is_file($script)&&fileowner($script)===0&&(fileperms($script)&0022)===0,'Trusted certificate worker missing. Update NodeMin.');
        return \NodeMin\System\withLock(self::STATE.'/launch.lock',function()use($mode,$input,$actor){self::need(!$this->status()['working'],'A certificate job is already running.');$job=['mode'=>$mode,...$input,'actor'=>$actor,'state'=>'queued','started_utc'=>gmdate('c'),'message'=>'Certificate job queued.'];\NodeMin\System\atomic(self::STATE.'/job.json',json_encode($job,JSON_THROW_ON_ERROR),0600);
            try{$this->run(['/usr/bin/systemd-run','--unit=nodemin-https','--collect','--property=Type=exec','--property=RuntimeMaxSec=600','/usr/bin/php','/var/www/html/nodemin/app/HttpsJob.php']);}catch(Throwable){$job['state']='error';$job['message']='Could not launch the certificate job.';\NodeMin\System\atomic(self::STATE.'/job.json',json_encode($job,JSON_THROW_ON_ERROR),0600);throw new RuntimeException($job['message']);}return ['ok'=>true,'message'=>'Certificate job started. This page checks progress while it is open.'];
        });
    }
}
