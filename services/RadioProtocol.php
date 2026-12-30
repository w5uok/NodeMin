<?php
// W5UOK edit 2026-12-29: bounded WebSocket/AMI transport; audio bytes are relayed, never recorded.
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
final class NmRadioSocket {
    public string $buffer='';public string $out='';
    public function __construct(public mixed $stream,public bool $maskedInput,public bool $maskOutput=false){stream_set_blocking($stream,false);}
    public static function headers(mixed $stream,bool $response=false):array{
        stream_set_blocking($stream,true);stream_set_timeout($stream,2);$s='';
        while(!str_contains($s,"\r\n\r\n")){if(strlen($s)>16384)throw new RuntimeException('Radio handshake exceeded its limit.');$v=fread($stream,2048);if($v===false||$v==='')throw new RuntimeException('Radio handshake timed out.');$s.=$v;}
        [$head,$rest]=explode("\r\n\r\n",$s,2);$lines=explode("\r\n",$head);$first=array_shift($lines);$h=[];foreach($lines as$l){if(!str_contains($l,':'))throw new RuntimeException('Invalid radio handshake.');[$k,$v]=explode(':',$l,2);$k=strtolower(trim($k));if(isset($h[$k]))throw new RuntimeException('Duplicate radio handshake field.');$h[$k]=trim($v);}return[$first,$h,$rest];
    }
    public static function frame(int $opcode,string $payload,bool $mask=false):string{
        $n=strlen($payload);if($n>4096)throw new RuntimeException('Radio frame exceeded its limit.');$header=chr(128|$opcode).($n<126?chr(($mask?128:0)|$n):chr(($mask?128:0)|126).pack('n',$n));if(!$mask)return$header.$payload;$key=random_bytes(4);for($i=0;$i<$n;$i++)$payload[$i]=$payload[$i]^$key[$i%4];return$header.$key.$payload;
    }
    public function send(int $opcode,string $payload):void{$this->out.=self::frame($opcode,$payload,$this->maskOutput);if(strlen($this->out)>32768)throw new RuntimeException('Radio connection is too slow.');}
    public function json(array $value):void{$this->send(1,json_encode($value,JSON_THROW_ON_ERROR));}
    public function flush():void{if($this->out==='')return;$n=@fwrite($this->stream,$this->out);if($n===false)throw new RuntimeException('Radio connection closed.');$this->out=substr($this->out,$n);}
    public function read():void{$s=@fread($this->stream,8192);if($s===false||($s===''&&feof($this->stream)))throw new RuntimeException('Radio connection closed.');$this->buffer.=$s;if(strlen($this->buffer)>16384)throw new RuntimeException('Radio receive buffer exceeded its limit.');}
    public function next():?array{
        if(strlen($this->buffer)<2)return null;$a=ord($this->buffer[0]);$b=ord($this->buffer[1]);$op=$a&15;$masked=(bool)($b&128);$n=$b&127;$offset=2;
        if(($a&128)===0||($a&112)!==0||!in_array($op,[1,2,8,9,10],true)||$masked!==$this->maskedInput||$n===127)throw new RuntimeException('Unsupported radio frame.');
        if($n===126){if(strlen($this->buffer)<4)return null;$n=unpack('n',substr($this->buffer,2,2))[1];$offset=4;if($n<126)throw new RuntimeException('Invalid radio frame length.');}
        if($n>4096||($op>=8&&$n>125))throw new RuntimeException('Radio frame exceeded its limit.');$key='';if($masked){if(strlen($this->buffer)<$offset+4)return null;$key=substr($this->buffer,$offset,4);$offset+=4;}if(strlen($this->buffer)<$offset+$n)return null;$payload=substr($this->buffer,$offset,$n);$this->buffer=substr($this->buffer,$offset+$n);if($masked)for($i=0;$i<$n;$i++)$payload[$i]=$payload[$i]^$key[$i%4];return[$op,$payload];
    }
    public function close():void{if(is_resource($this->stream))fclose($this->stream);}
}
final class NmRadioAmi {
    public mixed $stream;private string $buffer='';public array $events=[];
    public function __construct(array $config){$port=$config['ami_port'];if(!is_int($port)||$port<1||$port>65535)throw new RuntimeException('Invalid local radio manager port.');$this->stream=@stream_socket_client('tcp://127.0.0.1:'.$port,$errno,$error,1);if(!$this->stream)throw new RuntimeException('Local ASL3 manager is unavailable.');stream_set_timeout($this->stream,1);$greeting=fgets($this->stream,256);if(!is_string($greeting)||!str_starts_with($greeting,'Asterisk Call Manager/'))throw new RuntimeException('Unexpected ASL3 manager response.');stream_set_blocking($this->stream,false);$this->request(['Action'=>'Login','Username'=>$config['ami_username'],'Secret'=>$config['ami_secret'],'Events'=>'call,user']);}
    public function read():void{$v=fread($this->stream,8192);if($v===false||($v===''&&feof($this->stream)))throw new RuntimeException('ASL3 manager disconnected.');$this->buffer.=$v;if(strlen($this->buffer)>131072)throw new RuntimeException('ASL3 manager report exceeded its limit.');}
    public function frame():?array{if(!str_contains($this->buffer,"\r\n\r\n"))return null;[$raw,$this->buffer]=explode("\r\n\r\n",$this->buffer,2);$f=[];foreach(explode("\r\n",$raw)as$line)if(str_contains($line,':')){[$k,$v]=explode(':',$line,2);$f[strtolower(trim($k))]=trim($v);}return$f;}
    public function request(array $fields):array{
        $id=bin2hex(random_bytes(8));$fields['ActionID']=$id;$out='';foreach($fields as$key=>$value){if(!is_string($value)||preg_match('/[\r\n\0]/',$value))throw new RuntimeException('Invalid radio manager request.');$out.=$key.': '.$value."\r\n";}$out.="\r\n";stream_set_blocking($this->stream,true);stream_set_timeout($this->stream,1);$n=fwrite($this->stream,$out);stream_set_blocking($this->stream,false);if($n!==strlen($out))throw new RuntimeException('Radio manager request failed.');$end=hrtime(true)/1e9+1.5;
        while(hrtime(true)/1e9<$end){while(($f=$this->frame())!==null){if(($f['actionid']??'')===$id&&isset($f['response'])){if(strtolower($f['response'])!=='success')throw new RuntimeException('ASL3 rejected the radio operation.');return$f;}$this->queue($f);} $r=[$this->stream];$w=$e=[];if(@stream_select($r,$w,$e,0,100000)>0)$this->read();}throw new RuntimeException('Radio manager request timed out.');
    }
    public function queue(array $event):void{if(isset($event['event'])){$this->events[]=$event;if(count($this->events)>256)throw new RuntimeException('Radio manager event backlog.');}}
    public function pump():void{while(($f=$this->frame())!==null)$this->queue($f);}
    public function digit(string $channel,string $digit):void{if(!in_array($digit,['*','#'],true)||!str_starts_with($channel,'WebSocket/INCOMING/'))throw new RuntimeException('Invalid radio PTT request.');$this->request(['Action'=>'PlayDTMF','Channel'=>$channel,'Digit'=>$digit,'Duration'=>'100','Receive'=>'true']);}
    public function close():void{if(is_resource($this->stream))fclose($this->stream);}
}
final class NmRadioSafety {
    // W5UOK edit 2026-12-29: only the three selected transmit limits; five minutes is the hard ceiling.
    public const LIMITS=[60,180,300];
    public bool $keyed=false;public bool $mustRelease=false;public float $beat=0;public float $started=0;
    private int $limitSeconds=60;
    public static function validLimit(mixed $seconds):int{if(!is_int($seconds)||!in_array($seconds,self::LIMITS,true))throw new RuntimeException('Select a transmit limit of 1, 3 or 5 minutes.');return$seconds;}
    public function heartbeat(float $now):void{$this->beat=$now;}
    public function down(float $now,mixed $seconds=60):bool{$seconds=self::validLimit($seconds);if($this->keyed||$this->mustRelease)return false;$this->limitSeconds=$seconds;$this->keyed=true;$this->started=$now;return true;}
    public function up():bool{$was=$this->keyed;$this->keyed=false;$this->mustRelease=false;return$was;}
    public function expired(float $now):bool{if($this->keyed&&($now-$this->beat>2||$now-$this->started>=min($this->limitSeconds,300))){$this->keyed=false;$this->mustRelease=true;return true;}return false;}
}

// W5UOK edit 2026-12-29: native WebSocket pong liveness is separate from the two-second transmit watchdog.
final class NmRadioLiveness {
    private float $pong;private float $ping;
    public function __construct(float $now){$this->pong=$this->ping=$now;}
    public function alive(float $now):void{$this->pong=$now;}
    public function pingDue(float $now):bool{if($now-$this->ping<15)return false;$this->ping=$now;return true;}
    public function expired(float $now):bool{return $now-$this->pong>60;}
}

// W5UOK edit 2026-12-29: scope only NodeMin Web Radio notices; never change another link's telemetry.
final class NmRadioAnnouncements {
    public static function handoff(mixed $value):bool{if(!is_bool($value))throw new RuntimeException('Invalid radio handoff request.');return$value;}
    public static function scope(mixed $scope):string{if(!is_string($scope)||!in_array($scope,['local','global'],true))throw new RuntimeException('Choose Local or Global for Web Radio announcements.');return $scope;}
    public static function tag(string $actor,string $nonce):string{if(!preg_match('/^[A-Za-z0-9_-]{3,32}$/D',$actor)||!preg_match('/^[a-f0-9]{8}$/D',$nonce))throw new RuntimeException('Invalid radio client identity.');return '0NM-'.$actor.'-'.$nonce;}
    public static function command(string $node,mixed $scope,string $event,array $nodes):string{
        $scope=self::scope($scope);if(!preg_match('/^[0-9]{3,10}$/D',$node)||!in_array($node,$nodes,true)||!in_array($event,['connected','disconnected'],true))throw new RuntimeException('Invalid Web Radio announcement.');
        return 'rpt '.($scope==='local'?'localplay':'playback').' '.$node.' /usr/share/asterisk/sounds/en/rpt/'.($event==='connected'?'connected':'remote_disc');
    }
    public static function emit(string $node,string $scope,string $event,array $nodes):void{
        $command=self::command($node,$scope,$event,$nodes);$p=proc_open(['/usr/sbin/asterisk','-rx',$command],[0=>['file','/dev/null','r'],1=>['pipe','w'],2=>['redirect',1]],$pipes);if(!is_resource($p))throw new RuntimeException('Cannot queue Web Radio announcement.');
        stream_set_blocking($pipes[1],false);$out='';$deadline=microtime(true)+1;
        try{do{$out.=stream_get_contents($pipes[1],4097-strlen($out));if(strlen($out)>4096)throw new RuntimeException('Unexpected announcement response.');$status=proc_get_status($p);if(!$status['running'])break;usleep(10000);}while(microtime(true)<$deadline);
            if($status['running']||$status['exitcode']!==0||preg_match('/No such command|Usage:|Unable|not found/i',$out))throw new RuntimeException('ASL3 did not confirm the announcement request.');
        }finally{if(proc_get_status($p)['running'])proc_terminate($p,9);fclose($pipes[1]);proc_close($p);}
    }
}

final class NmRadioAdmission {
    public ?NmRadioSocket $front=null;
    public bool $done=false;
    private string $buffer='';
    private ?array $identity=null;
    private float $deadline;
    private bool $closing=false;
    public function __construct(public mixed $stream,float $now){stream_set_blocking($stream,false);$this->deadline=$now+3;}
    public static function handshake(string $raw):array {
        if(strlen($raw)>16384||!str_contains($raw,"\r\n\r\n"))throw new RuntimeException('Invalid radio handshake.');
        [$head,$rest]=explode("\r\n\r\n",$raw,2);$lines=explode("\r\n",$head);$first=array_shift($lines);$h=[];
        foreach($lines as$l){if(!str_contains($l,':'))throw new RuntimeException('Invalid radio handshake.');[$k,$v]=explode(':',$l,2);$k=strtolower(trim($k));if(isset($h[$k]))throw new RuntimeException('Duplicate radio handshake field.');$h[$k]=trim($v);}
        $host=$h['host']??'';$key=$h['sec-websocket-key']??'';
        if($first!=='GET / HTTP/1.1'||!preg_match('/^(?:[A-Za-z0-9.-]+|\[[a-fA-F0-9:]+\])(?::[0-9]{1,5})?$/D',$host)||strtolower($h['origin']??'')!==strtolower('https://'.$host)||strtolower($h['upgrade']??'')!=='websocket'||!in_array('upgrade',array_map('trim',explode(',',strtolower($h['connection']??''))),true)||($h['sec-websocket-version']??'')!=='13'||strlen(base64_decode($key,true)?:'')!==16)throw new RuntimeException('Invalid radio origin or handshake.');
        if(!preg_match('/(?:^|;\s*)nodemin1=([A-Za-z0-9,-]{16,128})(?:;|$)/',$h['cookie']??'',$m))throw new RuntimeException('NodeMin login required.');
        return ['sid'=>$m[1],'key'=>$key,'rest'=>$rest];
    }
    public function step(float $now,callable $authenticate,callable $validate):?array {
        if($this->done)return null;
        try{
            if($now>$this->deadline)throw new RuntimeException('Radio request timed out.');
            if($this->closing){$this->front->flush();if($this->front->out==='')$this->close();return null;}
            $chunk=@fread($this->stream,8192);if($chunk===false||($chunk===''&&feof($this->stream)))throw new RuntimeException('Radio disconnected.');
            if(!$this->front){
                $this->buffer.=$chunk;if(strlen($this->buffer)>16384)throw new RuntimeException('Radio handshake exceeded its limit.');
                if(!str_contains($this->buffer,"\r\n\r\n"))return null;
                $h=self::handshake($this->buffer);$this->identity=['sid'=>$h['sid'],'session'=>$authenticate($h['sid'])];$this->buffer='';
                $this->front=new NmRadioSocket($this->stream,true);$this->front->buffer=$h['rest'];
                $accept=base64_encode(sha1($h['key'].'258EAFA5-E914-47DA-95CA-C5AB0DC85B11',true));
                $this->front->out="HTTP/1.1 101 Switching Protocols\r\nUpgrade: websocket\r\nConnection: Upgrade\r\nSec-WebSocket-Accept: $accept\r\n\r\n";
            }else{$this->front->buffer.=$chunk;if(strlen($this->front->buffer)>16384)throw new RuntimeException('Radio request exceeded its limit.');}
            $this->front->flush();$f=$this->front->next();if($f===null)return null;
            if($f[0]!==1)throw new RuntimeException('Radio setup request required.');
            $hello=json_decode($f[1],true,8,JSON_THROW_ON_ERROR);$validate($hello,$this->identity['session']);
            if(($hello['takeover']??false)===true){$this->done=true;return $this->identity+['front'=>$this->front,'hello'=>$hello];}
            $this->front->json(['type'=>'error','code'=>'radio_busy','message'=>'Another device or browser tab is already connected to Web Radio.']);$this->front->flush();$this->closing=true;$this->deadline=$now+.5;
        }catch(Throwable){$this->close();}
        return null;
    }
    public function close():void{if(is_resource($this->stream))fclose($this->stream);$this->done=true;}
}
