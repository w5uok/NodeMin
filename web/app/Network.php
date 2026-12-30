<?php
// W5UOK edit 2026-12-29: PHP NetworkManager adapter; called only after AccountService authorization.
declare(strict_types=1);if(PHP_SAPI!=='cli'&&!defined('NODEMIN')){http_response_code(404);exit;}
final class NmNetwork {
    private mixed $runner;
    public function __construct(mixed $runner=null,private string $prefix=''){
        if($runner===null){require_once '/usr/local/lib/nodemin/system/runtime.php';$runner=new \NodeMin\System\Runner();}$this->runner=$runner;
    }
    private static function need(bool $ok,string $message):void{if(!$ok)throw new RuntimeException($message);}
    private function at(string $p):string{return $this->prefix.$p;}
    private function run(array $args,float $timeout=8,string $input='',array $allowed=[0]):string{
        try{return $this->runner->run($args,$input,$timeout,65536,$allowed)['text'];}catch(Throwable){throw new RuntimeException('NetworkManager operation failed. Refresh status before retrying; the current connection may be changing.');}
    }
    public static function fields(string $line):array{
        $out=[];$part='';$escape=false;for($i=0;$i<strlen($line);$i++){$c=$line[$i];if($escape){$part.=$c;$escape=false;}elseif($c==='\\')$escape=true;elseif($c===':'){$out[]=$part;$part='';}else $part.=$c;}if($escape)$part.='\\';$out[]=$part;return$out;
    }
    private function rows(array $args,float $timeout=8):array{return array_map(self::fields(...),array_values(array_filter(explode("\n",trim($this->run($args,$timeout))),static fn($s)=>$s!=='')));}
    private static function iface(string $s):string{self::need(preg_match('/^[A-Za-z0-9][A-Za-z0-9_.:-]{0,14}$/D',$s)===1,'Choose a Wi-Fi adapter.');return$s;}
    private static function uuid(string $s):string{self::need(preg_match('/^[a-f0-9]{8}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{12}$/D',$s)===1,'Choose a saved Wi-Fi profile.');return$s;}
    private function regular(string $p):void{for($q=$p;$q!==dirname($q);$q=dirname($q))self::need(!is_link($q),'Linked network storage is not allowed.');}
    private function put(string $p,string $s):void{$this->regular($p);\NodeMin\System\atomic($p,$s,0600);}
    private function readState(string $name):?array{$p=$this->at('/var/lib/nodemin/network/'.$name.'.json');$this->regular($p);if(!is_file($p))return null;self::need(filesize($p)<=32768,'Network state is too large.');$r=json_decode(file_get_contents($p),true);self::need(is_array($r),'Invalid network state.');return$r;}
    private function writeState(string $name,array $r):void{$this->put($this->at('/var/lib/nodemin/network/'.$name.'.json'),json_encode($r,JSON_THROW_ON_ERROR));}
    private function path(string $uuid):string{return$this->at('/etc/NetworkManager/system-connections/nodemin-wifi-'.self::uuid($uuid).'.nmconnection');}
    private function owns(string $uuid):bool{$p=$this->path($uuid);$this->regular($p);return is_file($p)&&(PHP_OS_FAMILY==='Windows'||fileowner($p)===0&&(fileperms($p)&0077)===0);}
    private function fallbackName():string{
        $p=$this->at('/etc/default/fallback-ap');$this->regular($p);$s=is_file($p)&&filesize($p)<=32768?file_get_contents($p):'';
        if(preg_match('/^\s*AP_CONN_NAME\s*=\s*(.+?)\s*$/m',$s,$m)){$n=trim($m[1]," \t\r\n\"'");if($n!==''&&strlen($n)<=120&&!preg_match('/[\x00-\x1f]/',$n))return$n;}return'asl-fallback-ap';
    }
    private function inventory():array{
        $devices=[];$adapters=[];foreach(array_slice($this->rows(['/usr/bin/nmcli','-t','-e','yes','-f','DEVICE,TYPE,STATE,CONNECTION','device','status']),0,32)as$row){if(count($row)!==4)continue;[$name,$type,$state,$connection]=$row;$devices[]=['name'=>$name,'type'=>$type,'state'=>$state,'connection'=>$connection];if($type==='wifi'){
            self::iface($name);$details=explode("\n",trim($this->run(['/usr/bin/nmcli','-g','GENERAL.CON-UUID,GENERAL.DBUS-PATH,IP4.ADDRESS','device','show',$name])));$adapters[]=['name'=>$name,'state'=>$state,'connection'=>$connection,'uuid'=>$details[0]??'','path'=>$details[1]??'','addresses'=>array_values(array_filter(array_slice($details,2)))];}}
        $profiles=[];foreach(array_slice($this->rows(['/usr/bin/nmcli','-t','-e','yes','-f','UUID,NAME,TYPE,AUTOCONNECT,DEVICE','connection','show']),0,64)as$row){if(count($row)!==5||$row[2]!=='802-11-wireless')continue;[$uuid,$name,$type,$auto,$device]=$row;self::uuid($uuid);if(count($profiles)>=24)break;
            $d=explode("\n",trim($this->run(['/usr/bin/nmcli','-g','802-11-wireless.ssid,802-11-wireless.mode,802-11-wireless-security.key-mgmt,ipv4.addresses','connection','show','uuid',$uuid])));$mode=$d[1]??'';$profiles[]=['uuid'=>$uuid,'name'=>$name,'ssid'=>$d[0]??'','mode'=>$mode,'security'=>$d[2]??'','addresses'=>$d[3]??'','autoconnect'=>$auto==='yes','device'=>$device,'active'=>$device!=='','owned'=>$this->owns($uuid),'connectable'=>$mode===''||$mode==='infrastructure'];}
        return ['devices'=>$devices,'adapters'=>$adapters,'profiles'=>$profiles];
    }
    private function fallback(array $inventory):array{
        $s=$this->run(['/usr/bin/systemctl','show','fallback-ap.timer','--property=LoadState,UnitFileState,ActiveState'],4);$props=[];foreach(explode("\n",trim($s))as$l)if(str_contains($l,'=')){[$k,$v]=explode('=',$l,2);$props[$k]=$v;}
        $name=$this->fallbackName();$profile=null;foreach($inventory['profiles']as$p)if($p['name']===$name&&$p['mode']==='ap')$profile=$p;
        return ['available'=>($props['LoadState']??'not-found')==='loaded','enabled'=>in_array($props['UnitFileState']??'',['enabled','enabled-runtime'],true),'timer_active'=>($props['ActiveState']??'')==='active','active'=>($profile['active']??false)||count(array_filter($inventory['devices'],static fn($d)=>$d['type']==='wifi'&&$d['connection']===$name))>0,'ssid'=>$profile['ssid']??null,'address'=>$profile['addresses']??null];
    }
    private function pending():?array{
        $p=$this->readState('pending');if(!$p)return null;
        self::need(is_string($p['checkpoint']??null)&&preg_match('#^/org/freedesktop/NetworkManager/Checkpoint/[0-9]+$#D',$p['checkpoint'])===1&&is_int($p['deadline']??null),'Invalid pending network change.');
        if($p['deadline']<=time())return null;return$p;
    }
    private function bus(string $method,array $args):string{return$this->run(['/usr/bin/busctl','call','org.freedesktop.NetworkManager','/org/freedesktop/NetworkManager','org.freedesktop.NetworkManager',$method,...$args],6);}
    private function status(array $i):array{
        $pending=$this->pending();$adapters=array_map(static function($a){unset($a['path']);return$a;},$i['adapters']);
        return ['ok'=>true,'available'=>true,'devices'=>$i['devices'],'adapters'=>$adapters,'profiles'=>$i['profiles'],'fallback'=>$this->fallback($i),'pending'=>$pending?['device'=>$pending['device'],'profile'=>$pending['profile'],'uuid'=>$pending['uuid'],'seconds_left'=>max(0,$pending['deadline']-time())]:null];
    }
    public static function validateProfile(array $r):array{
        $ssid=$r['wifi_ssid']??'';self::need(is_string($ssid)&&strlen($ssid)>=1&&strlen($ssid)<=32&&preg_match('//u',$ssid)===1&&!preg_match('/[\x00-\x1f\x7f]/',$ssid),'Enter a Wi-Fi name of 1 to 32 UTF-8 bytes without control characters.');
        $security=$r['wifi_security']??'';self::need(in_array($security,['wpa2','wpa3','open'],true),'Choose WPA/WPA2 Personal, WPA3 Personal or Open.');$password=$r['wifi_password']??'';self::need(is_string($password),'Invalid Wi-Fi password.');
        if($security!=='open')self::need(preg_match('/^[\x20-\x7e]{8,63}$/D',$password)===1||$security==='wpa2'&&preg_match('/^[a-fA-F0-9]{64}$/D',$password)===1,'Use an 8–63 character ASCII Wi-Fi passphrase, or a 64-digit hexadecimal WPA2 key.');
        return ['ssid'=>$ssid,'security'=>$security,'password'=>$security==='open'?'':$password,'hidden'=>($r['wifi_hidden']??'')==='1','autoconnect'=>($r['wifi_autoconnect']??'')==='1'];
    }
    public static function keyValue(string $s):string{return str_replace(['\\'," ","\t","\r","\n"],['\\\\','\\s','\\t','\\r','\\n'],$s);}
    private function save(array $r,array $i):array{
        self::need(!$this->pending(),'Confirm or roll back the pending connection first.');$d=self::validateProfile($r);$device=self::iface($r['wifi_ifname']??'');self::need(in_array($device,array_column($i['adapters'],'name'),true),'Choose an installed Wi-Fi adapter.');
        $hex=bin2hex(random_bytes(16));$uuid=substr($hex,0,8).'-'.substr($hex,8,4).'-4'.substr($hex,13,3).'-a'.substr($hex,17,3).'-'.substr($hex,20,12);$path=$this->path($uuid);
        // nmcli generates the SSID keyfile representation; the Wi-Fi secret never appears in argv or an API response.
        $keyfile=$this->run(['/usr/bin/nmcli','--offline','connection','add','type','wifi','ifname',$device,'con-name','NodeMin Wi-Fi '.$d['ssid'],'ssid',$d['ssid'],'connection.uuid',$uuid,'connection.autoconnect',$d['autoconnect']?'yes':'no','802-11-wireless.hidden',$d['hidden']?'yes':'no','ipv4.method','auto','ipv6.method','auto'],5);
        self::need(str_contains($keyfile,'[connection]')&&str_contains($keyfile,$uuid)&&!str_contains($keyfile,'[wifi-security]'),'NetworkManager did not create a valid new profile.');
        if($d['security']!=='open')$keyfile.="\n[wifi-security]\nkey-mgmt=".($d['security']==='wpa3'?'sae':'wpa-psk')."\npsk-flags=0\npsk=".self::keyValue($d['password'])."\n";
        self::need(!file_exists($path),'A new profile identifier collided. Try again.');$this->put($path,$keyfile);
        try{$this->run(['/usr/bin/nmcli','connection','load',$path]);}catch(Throwable $e){unlink($path);throw$e;}
        unset($keyfile,$d['password']);return ['ok'=>true,'message'=>'Wi-Fi profile saved. The current connection was not disconnected.','uuid'=>$uuid];
    }
    private function connect(array $r,array $i,string $actor):array{
        self::need(!$this->pending(),'A connection change is already pending. Confirm it or wait for rollback.');$uuid=self::uuid($r['wifi_uuid']??'');$name=self::iface($r['wifi_ifname']??'');$device=null;$profile=null;
        foreach($i['adapters']as$d)if($d['name']===$name)$device=$d;foreach($i['profiles']as$p)if($p['uuid']===$uuid)$profile=$p;
        self::need($device!==null&&$profile!==null&&$profile['connectable'],'Choose a saved client Wi-Fi profile and an installed adapter.');if($device['uuid']===$uuid)return ['ok'=>true,'message'=>'That Wi-Fi profile is already connected.'];
        self::need(preg_match('#^/org/freedesktop/NetworkManager/Devices/[0-9]+$#D',$device['path'])===1,'Cannot protect this adapter with a NetworkManager checkpoint.');
        $out=$this->bus('CheckpointCreate',['aouu','1',$device['path'],'120','0']);self::need(preg_match('#^o "(/org/freedesktop/NetworkManager/Checkpoint/[0-9]+)"\s*$#D',trim($out),$m)===1,'A rollback checkpoint could not be created. The connection was not changed.');
        $checkpoint=$m[1];$pending=['checkpoint'=>$checkpoint,'device'=>$name,'uuid'=>$uuid,'profile'=>$profile['name'],'actor'=>$actor,'deadline'=>time()+120];
        try{$this->writeState('pending',$pending);$this->run(['/usr/bin/nmcli','--wait','0','connection','up','uuid',$uuid,'ifname',$name],6);}catch(Throwable $e){try{$this->bus('CheckpointRollback',['o',$checkpoint]);$this->bus('CheckpointDestroy',['o',$checkpoint]);}catch(Throwable){}throw$e;}
        return ['ok'=>true,'message'=>'Connection requested. Confirm within two minutes from the new network to keep it. Otherwise NetworkManager rolls back.','pending'=>['device'=>$name,'profile'=>$profile['name'],'uuid'=>$uuid,'seconds_left'=>120]];
    }
    public function execute(string $operation,array $r,string $actor):array{
        $op=substr($operation,8);self::need(in_array($op,['status','scan','save','connect','confirm','rollback','forget','fallback-enable','fallback-disable'],true),'Unknown network operation.');
        foreach(['/usr/bin/nmcli','/usr/bin/busctl']as$p)if($this->prefix===''&&!is_executable($p))return ['ok'=>true,'available'=>false,'message'=>'NetworkManager and systemd busctl are required on this ASL3 server.'];
        $dir=$this->at('/var/lib/nodemin/network');$this->regular($dir);\NodeMin\System\directory($dir,0700);$this->regular($dir.'/lock');
        return \NodeMin\System\withLock($dir.'/lock',function()use($op,$r,$actor){
            $i=$this->inventory();if($op==='status')return$this->status($i);
            if($op==='scan'){$name=self::iface($r['wifi_ifname']??'');self::need(in_array($name,array_column($i['adapters'],'name'),true),'Choose an installed Wi-Fi adapter.');foreach($i['profiles']as$profile)self::need(!($profile['mode']==='ap'&&$profile['active']&&$profile['device']===$name),'This adapter is serving a hotspot. Enter the Wi-Fi name manually, or scan after normal client Wi-Fi is restored.');$rate=$this->readState('scans')??[];self::need(time()-($rate[$name]??0)>=20,'Please wait twenty seconds between Wi-Fi scans.');$rate[$name]=time();$this->writeState('scans',$rate);
                $rows=$this->rows(['/usr/bin/nmcli','-t','-e','yes','-f','IN-USE,SSID,SIGNAL,SECURITY,CHAN','device','wifi','list','ifname',$name,'--rescan','yes'],16);$networks=[];foreach(array_slice($rows,0,100)as$row)if(count($row)===5)$networks[]=['in_use'=>$row[0]==='*','ssid'=>$row[1],'signal'=>(int)$row[2],'security'=>$row[3],'channel'=>$row[4]];return ['ok'=>true,'networks'=>$networks];}
            if($op==='save')return$this->save($r,$i);
            if($op==='connect')return$this->connect($r,$i,$actor);
            if(in_array($op,['confirm','rollback'],true)){$p=$this->pending();self::need($p!==null,'There is no pending change. The rollback window may have expired.');self::need($p['actor']===$actor,'The administrator who started the connection must confirm or roll it back.');if($op==='confirm'){$active=null;foreach($i['adapters']as$d)if($d['name']===$p['device'])$active=$d;self::need(($active['uuid']??null)===$p['uuid']&&str_starts_with($active['state'],'connected'),'The requested Wi-Fi profile is not connected yet. Refresh status.');$this->bus('CheckpointDestroy',['o',$p['checkpoint']]);}else{$result=$this->bus('CheckpointRollback',['o',$p['checkpoint']]);self::need(preg_match('/"[^"\n]+"\s+0(?:\s|$)/',$result)===1,'Rollback was not confirmed. Check the connection status.');try{$this->bus('CheckpointDestroy',['o',$p['checkpoint']]);}catch(Throwable){}}$this->regular($this->at('/var/lib/nodemin/network/pending.json'));unlink($this->at('/var/lib/nodemin/network/pending.json'));return ['ok'=>true,'message'=>$op==='confirm'?'Wi-Fi connection confirmed and kept.':'Wi-Fi rollback requested. Refresh status.'];}
            self::need(!$this->pending(),'Finish the pending connection change first.');
            if($op==='forget'){$uuid=self::uuid($r['wifi_uuid']??'');self::need(($r['wifi_confirm']??'')==='FORGET','Type FORGET to remove a saved profile.');$profile=null;foreach($i['profiles']as$p)if($p['uuid']===$uuid)$profile=$p;self::need($profile!==null&&$profile['owned']&&!$profile['active']&&$profile['connectable'],'Only an inactive Wi-Fi client profile created by NodeMin can be forgotten.');$this->run(['/usr/bin/nmcli','connection','delete','uuid',$uuid]);return ['ok'=>true,'message'=>'Saved NodeMin Wi-Fi profile removed.'];}
            $fallback=$this->fallback($i);self::need($fallback['available'],'The ASL3 fallback access point is not installed.');
            if($op==='fallback-disable'){self::need(!$fallback['active'],'First connect normal Wi-Fi or Ethernet. Disabling the hotspot while you are using it could disconnect this page.');self::need(!file_exists($this->at('/run/fallback-ap-watchdog/suppressed-connections.json')),'Wait for ASL3 fallback recovery to restore client profiles before disabling it.');$this->run(['/usr/bin/systemctl','disable','--now','fallback-ap.timer']);$this->run(['/usr/bin/systemctl','stop','fallback-ap-scan.timer']);}
            else{$this->run(['/usr/bin/systemctl','unmask','fallback-ap.timer']);$this->run(['/usr/bin/systemctl','enable','--now','fallback-ap.timer']);}
            return ['ok'=>true,'message'=>$op==='fallback-enable'?'ASL3 fallback hotspot enabled.':'ASL3 fallback hotspot disabled. ASL3 package updates may enable it again.'];
        });
    }
}
