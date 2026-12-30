<?php
// W5UOK edit 2026-12-29: bounded terminal WebSocket transport; terminal bytes are relayed, never recorded.
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
final class NmTerminalSocket {
    public string $buffer='';public string $out='';
    public function __construct(public mixed $stream,public bool $maskedInput,public bool $maskOutput=false){stream_set_blocking($stream,false);}
    public static function headers(mixed $stream,bool $response=false):array{
        stream_set_blocking($stream,true);stream_set_timeout($stream,1);$s='';$deadline=microtime(true)+2;
        while(!str_contains($s,"\r\n\r\n")){if(strlen($s)>16384)throw new RuntimeException('Terminal handshake exceeded its limit.');if(microtime(true)>$deadline)throw new RuntimeException('Terminal handshake timed out.');$v=fread($stream,2048);if($v===false||$v==='')throw new RuntimeException('Terminal handshake timed out.');$s.=$v;}
        [$head,$rest]=explode("\r\n\r\n",$s,2);$lines=explode("\r\n",$head);$first=array_shift($lines);$h=[];foreach($lines as$l){if(!str_contains($l,':'))throw new RuntimeException('Invalid radio handshake.');[$k,$v]=explode(':',$l,2);$k=strtolower(trim($k));if(isset($h[$k]))throw new RuntimeException('Duplicate radio handshake field.');$h[$k]=trim($v);}return[$first,$h,$rest];
    }
    public static function frame(int $opcode,string $payload,bool $mask=false):string{
        $n=strlen($payload);if($n>4096)throw new RuntimeException('Terminal frame exceeded its limit.');$header=chr(128|$opcode).($n<126?chr(($mask?128:0)|$n):chr(($mask?128:0)|126).pack('n',$n));if(!$mask)return$header.$payload;$key=random_bytes(4);for($i=0;$i<$n;$i++)$payload[$i]=$payload[$i]^$key[$i%4];return$header.$key.$payload;
    }
    public function send(int $opcode,string $payload):void{$this->out.=self::frame($opcode,$payload,$this->maskOutput);if(strlen($this->out)>32768)throw new RuntimeException('Terminal connection is too slow.');}
    public function json(array $value):void{$this->send(1,json_encode($value,JSON_THROW_ON_ERROR));}
    public function flush():void{if($this->out==='')return;$n=@fwrite($this->stream,$this->out);if($n===false)throw new RuntimeException('Terminal connection closed.');$this->out=substr($this->out,$n);}
    public function read():void{$s=@fread($this->stream,8192);if($s===false||($s===''&&feof($this->stream)))throw new RuntimeException('Terminal connection closed.');$this->buffer.=$s;if(strlen($this->buffer)>16384)throw new RuntimeException('Terminal receive buffer exceeded its limit.');}
    public function next():?array{
        if(strlen($this->buffer)<2)return null;$a=ord($this->buffer[0]);$b=ord($this->buffer[1]);$op=$a&15;$masked=(bool)($b&128);$n=$b&127;$offset=2;
        if(($a&128)===0||($a&112)!==0||!in_array($op,[1,2,8,9,10],true)||$masked!==$this->maskedInput||$n===127)throw new RuntimeException('Unsupported radio frame.');
        if($n===126){if(strlen($this->buffer)<4)return null;$n=unpack('n',substr($this->buffer,2,2))[1];$offset=4;if($n<126)throw new RuntimeException('Invalid radio frame length.');}
        if($n>4096||($op>=8&&$n>125))throw new RuntimeException('Terminal frame exceeded its limit.');$key='';if($masked){if(strlen($this->buffer)<$offset+4)return null;$key=substr($this->buffer,$offset,4);$offset+=4;}if(strlen($this->buffer)<$offset+$n)return null;$payload=substr($this->buffer,$offset,$n);$this->buffer=substr($this->buffer,$offset+$n);if($masked)for($i=0;$i<$n;$i++)$payload[$i]=$payload[$i]^$key[$i%4];return[$op,$payload];
    }
    public function close():void{if(is_resource($this->stream))fclose($this->stream);}
}
