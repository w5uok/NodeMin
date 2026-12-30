<?php
// W5UOK edit 2026-12-30: experimental loopback-only native IAX signaling; not enabled by default.
// SPDX-License-Identifier: GPL-3.0-or-later
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}

/** Small pure protocol engine. Construction/encoding never opens a socket or keys a radio. */
final class NmNativeIaxProtocol {
    public bool $ready=false;
    public bool $keyed=false;
    public bool $closed=false;
    public int $peer=0;
    private int $outSeq=0;
    private int $inSeq=0;
    private int $tokens=0;
    private int $challenges=0;
    private bool $accepted=false;
    private array $pending=[];
    private array $packets=[];
    private array $media=[];
    private float $lastRx;
    private float $lastPing;
    private float $keyTime=0;
    private float $repeatKey=0;
    private ?int $voiceTimestamp=null;
    public function __construct(private int $call,private string $username,private string $secret,private string $node,private string $tag,private float $start) {
        if($call<1||$call>32767||!preg_match('/^[a-zA-Z0-9_-]{3,64}$/D',$username)||strlen($secret)<12||strlen($secret)>128||!preg_match('/^[0-9]{3,10}$/D',$node)||!preg_match('/^0NM-[A-Za-z0-9_-]{3,32}-[a-f0-9]{8}$/D',$tag))throw new RuntimeException('Invalid native IAX configuration.');
        $this->lastRx=$this->lastPing=$start;
    }
    public static function ies(array $values):string {$out='';foreach($values as $type=>$value){if(!is_int($type)||$type<1||$type>255||!is_string($value)||strlen($value)>255)throw new RuntimeException('Invalid IAX information element.');$out.=chr($type).chr(strlen($value)).$value;}return $out;}
    public static function parseIes(string $raw):array {$out=[];for($i=0;$i<strlen($raw);){if(strlen($raw)-$i<2)throw new RuntimeException('Truncated IAX information element.');$type=ord($raw[$i++]);$length=ord($raw[$i++]);if(strlen($raw)-$i<$length||isset($out[$type]))throw new RuntimeException('Invalid IAX information elements.');$out[$type]=substr($raw,$i,$length);$i+=$length;}return $out;}
    public static function frame(int $source,int $destination,int $timestamp,int $outSeq,int $inSeq,int $type,int $subclass,string $data=''):string {
        if($source<1||$source>32767||$destination<0||$destination>32767||$timestamp<0||$timestamp>4294967295||$outSeq<0||$outSeq>255||$inSeq<0||$inSeq>255||$type<1||$type>255||$subclass<0||$subclass>255||strlen($data)>4096)throw new RuntimeException('Invalid IAX frame.');
        return pack('nnNCCCC',$source|0x8000,$destination,$timestamp,$outSeq,$inSeq,$type,$subclass).$data;
    }
    private function timestamp(float $now):int{return ((int)round(($now-$this->start)*1000))&0xffffffff;}
    private function send(int $type,int $subclass,string $data,float $now,bool $reliable=true,?int $timestamp=null):void {
        if(count($this->packets)>=64||($reliable&&count($this->pending)>=32))throw new RuntimeException('Native IAX queue exceeded its bound.');
        $seq=$this->outSeq;$ts=$timestamp??$this->timestamp($now);$packet=self::frame($this->call,$this->peer,$ts,$seq,$this->inSeq,$type,$subclass,$data);$this->packets[]=$packet;
        if($reliable){$this->pending[$seq]=['bytes'=>$packet,'time'=>$now,'tries'=>0];$this->outSeq=($this->outSeq+1)&255;}
    }
    public function begin(float $now,string $token=''):void {
        if($this->ready||$this->closed)throw new RuntimeException('Native IAX call already started.');
        $identity='0'.str_pad((string)$this->call,5,'0',STR_PAD_LEFT);
        $this->send(6,1,self::ies([11=>pack('n',2),6=>$this->username,1=>$this->node,5=>'nodemin-radio-native',2=>$identity,4=>$this->tag,8=>pack('N',4),9=>pack('N',4),54=>$token]),$now);
    }
    private function acknowledge(int $timestamp,float $now):void {$this->send(6,4,'',$now,false,$timestamp);}
    public function receive(string $packet,float $now):void {
        if(strlen($packet)<4||strlen($packet)>4108||$this->closed)return;
        $source=unpack('n',substr($packet,0,2))[1];
        if(($source&0x8000)===0){if($this->ready&&$source===$this->peer&&strlen($packet)>4&&strlen($packet)<=324){$this->lastRx=$now;$this->pushMedia(substr($packet,4));}return;}
        if(strlen($packet)<12)throw new RuntimeException('Truncated native IAX frame.');
        $h=unpack('nsource/ndestination/Ntimestamp/Cout/Cin/Ctype/Csubclass',substr($packet,0,12));$source=$h['source']&0x7fff;$destination=$h['destination']&0x7fff;$data=substr($packet,12);
        if($destination!==$this->call)return;
        // CALLTOKEN is a pre-call challenge; reply with a fresh NEW and never expose its contents.
        if($this->peer===0&&!$this->ready&&$h['type']===6&&$h['subclass']===40){$ie=self::parseIes($data);if(++$this->tokens>2||!isset($ie[54])||strlen($ie[54])<1)throw new RuntimeException('Invalid IAX call token.');$this->pending=[];$this->packets=[];$this->outSeq=$this->inSeq=0;$this->begin($now,$ie[54]);return;}
        if($source<1||($this->peer!==0&&$source!==$this->peer))return;
        // Asterisk may acknowledge NEW before sending the authentication challenge.
        if($this->peer===0&&$h['type']===6&&$h['subclass']===4)return;
        if($this->peer===0){if($h['type']!==6||!in_array($h['subclass'],[6,7,8],true))throw new RuntimeException('Unexpected IAX setup response ('.$h['type'].'/'.$h['subclass'].').');$this->peer=$source;}
        $this->lastRx=$now;
        foreach(array_keys($this->pending) as $seq){$distance=($h['in']-$seq)&255;if($distance>0&&$distance<128)unset($this->pending[$seq]);}
        if($h['type']===6&&$h['subclass']===4)return;
        if($h['type']===6&&$h['subclass']===18){foreach($this->pending as $p)$this->packets[]=$p['bytes'];return;}
        if($h['out']!==$this->inSeq){$distance=($h['out']-$this->inSeq)&255;if($distance>=128)$this->acknowledge($h['timestamp'],$now);else $this->send(6,18,'',$now,false);return;}
        $this->inSeq=($this->inSeq+1)&255;$this->acknowledge($h['timestamp'],$now);
        if($h['type']===6){switch($h['subclass']){
            case 8:$ie=self::parseIes($data);if(++$this->challenges>2||!isset($ie[14],$ie[15])||strlen($ie[14])!==2||(unpack('n',$ie[14])[1]&2)===0||strlen($ie[15])<1)throw new RuntimeException('IAX authentication method is unavailable.');
                // Standard IAX MD5 challenge response, using PHP's established implementation.
                $this->send(6,9,self::ies([6=>$this->username,16=>md5($ie[15].$this->secret)]),$now);break;
            case 7:$ie=self::parseIes($data);if($this->challenges<1)throw new RuntimeException('Native IAX requires authenticated call setup.');if(!isset($ie[9])||strlen($ie[9])!==4||unpack('N',$ie[9])[1]!==4)throw new RuntimeException('Native IAX requires G.711 mu-law audio.');$this->accepted=true;break;
            case 2:$this->send(6,3,'',$now,true,$h['timestamp']);break;
            case 11:$this->send(6,12,'',$now,true,$h['timestamp']);break;
            case 5:case 6:case 10:$this->closed=true;$this->keyed=false;throw new RuntimeException('ASL3 ended or rejected the native IAX call.');
        }return;}
        if($h['type']===4){if($h['subclass']===4){if(!$this->accepted)throw new RuntimeException('Native IAX call was not accepted.');$this->ready=true;}elseif(in_array($h['subclass'],[1,5,8],true)){$this->closed=true;$this->keyed=false;throw new RuntimeException('ASL3 native IAX call did not remain connected.');}return;}
        if($h['type']===2){if($h['subclass']!==4)throw new RuntimeException('Unexpected native IAX codec.');if($this->ready)$this->pushMedia($data);}
        // Incoming text/DTMF never become executable NodeMin or radio commands.
    }
    private function pushMedia(string $data):void {if(strlen($data)>320||strlen($data)<1||count($this->media)>=32)throw new RuntimeException('Native IAX receive queue exceeded its bound.');$this->media[]=$data;}
    public function ptt(bool $down,float $now):void {
        if(!$this->ready||$this->closed)throw new RuntimeException('Native IAX audio is not ready.');
        if($down===$this->keyed)return;$this->send(4,$down?12:13,'',$now);$this->keyed=$down;
        if($down){$this->keyTime=$now;$this->repeatKey=$now+1;$this->voiceTimestamp=null;}
    }
    public function microphone(string $data,float $now):void {
        if(strlen($data)!==160)throw new RuntimeException('Invalid native IAX microphone frame.');
        if($this->ready&&$this->keyed&&!$this->closed){$wall=$this->timestamp($now);$ts=$this->voiceTimestamp===null||$wall-$this->voiceTimestamp>200?$wall:$this->voiceTimestamp+20;$this->voiceTimestamp=$ts;$this->send(2,4,$data,$now,true,$ts&0xffffffff);}
    }
    public function tick(float $now):void {
        if($this->closed)return;
        if($now-$this->lastRx>35||(!$this->ready&&$now-$this->start>10))throw new RuntimeException('Native IAX connection timed out.');
        if($this->keyed&&$now-$this->keyTime>=300)$this->ptt(false,$now);
        if($this->keyed&&$now>=$this->repeatKey){$this->send(4,12,'',$now);$this->repeatKey=$now+1;}
        if($this->ready&&$now-$this->lastPing>=15){$this->send(6,2,'',$now);$this->lastPing=$now;}
        foreach($this->pending as $seq=>&$p){$delay=min(1.0,.2*(2**$p['tries']));if($now-$p['time']<$delay)continue;if($p['tries']>=4)throw new RuntimeException('Native IAX acknowledgement timed out.');if(count($this->packets)>=64)throw new RuntimeException('Native IAX retry queue exceeded its bound.');$bytes=$p['bytes'];$bytes[2]=chr(ord($bytes[2])|0x80);$this->packets[]=$bytes;$p['time']=$now;$p['tries']++;}unset($p);
    }
    public function finish(float $now):void {if($this->closed)return;if($this->ready&&$this->keyed)$this->ptt(false,$now);$this->send(6,5,self::ies([22=>'NodeMin disconnect',42=>chr(16)]),$now);$this->keyed=false;$this->closed=true;}
    public function drainPackets():array {$out=$this->packets;$this->packets=[];return $out;}
    public function drainMedia():array {$out=$this->media;$this->media=[];return $out;}
}

/** Loopback UDP adapter, created only after NodeMin session/CSRF/node checks. */
final class NmNativeIaxTransport {
    public mixed $stream;
    public NmNativeIaxProtocol $protocol;
    public function __construct(array $config,string $node,string $tag) {
        $port=$config['iax_port']??0;if(!is_int($port)||$port<1||$port>65535||!is_string($config['iax_secret']??null))throw new RuntimeException('Invalid native IAX endpoint.');
        $this->stream=@stream_socket_client('udp://127.0.0.1:'.$port,$errno,$error,1);if(!is_resource($this->stream))throw new RuntimeException('Local IAX transport is unavailable.');stream_set_blocking($this->stream,false);
        $now=hrtime(true)/1e9;$this->protocol=new NmNativeIaxProtocol(random_int(1,32767),'nodemin-radio-native',$config['iax_secret'],$node,$tag,$now);$this->protocol->begin($now);$this->flush();
    }
    public function flush():void {foreach($this->protocol->drainPackets() as $p)if(@fwrite($this->stream,$p)!==strlen($p))throw new RuntimeException('Local IAX send failed.');}
    public function read(float $now):void {for($i=0;$i<32;$i++){$p=@fread($this->stream,8192);if($p===false)throw new RuntimeException('Local IAX receive failed.');if($p==='')break;$this->protocol->receive($p,$now);}$this->flush();}
    public function tick(float $now):void {$this->protocol->tick($now);$this->flush();}
    public function ptt(bool $down,float $now):void {$this->protocol->ptt($down,$now);$this->flush();}
    public function microphone(string $bytes,float $now):void {$this->protocol->microphone($bytes,$now);$this->flush();}
    public function close():void {try{$this->protocol->finish(hrtime(true)/1e9);$this->flush();}finally{if(is_resource($this->stream))fclose($this->stream);}}
}
