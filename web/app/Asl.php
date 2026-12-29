<?php
// W5UOK edit 2026-12-29: direct, bounded AMI RptStatus adapter; no CLI actions.
declare(strict_types=1);
if (!defined('NODEMIN')) { http_response_code(404); exit; }
final class NmAsl {
    private mixed $socket=null;private string $buffer='';private float $deadline=0;
    public function __construct(public array $config) {}
    public function __destruct(){if(is_resource($this->socket))fclose($this->socket);}
    private function frame(): array {
        while(!str_contains($this->buffer,"\r\n\r\n")){
            if(microtime(true)>$this->deadline||strlen($this->buffer)>262144)throw new RuntimeException('ASL3 report timed out or exceeded the size limit.');
            $chunk=fread($this->socket,8192);if($chunk===false||($chunk===''&&feof($this->socket)))throw new RuntimeException('ASL3 status connection closed.');
            $this->buffer.=$chunk;
        }
        [$raw,$this->buffer]=explode("\r\n\r\n",$this->buffer,2);$frame=[];
        foreach(explode("\r\n",$raw)as$line){if(!str_contains($line,':'))continue;[$key,$value]=explode(':',$line,2);$frame[strtolower(trim($key))][]=trim($value);}
        return $frame;
    }
    private function action(array $fields): array {
        $id=bin2hex(random_bytes(8));$fields['ActionID']=$id;$out='';
        foreach($fields as$key=>$value){if(!is_string($value)||preg_match('/[\r\n\x00]/',$value))throw new RuntimeException('Invalid ASL3 credential or request.');$out.=$key.': '.$value."\r\n";}
        $out.="\r\n";$offset=0;while($offset<strlen($out)){if(microtime(true)>$this->deadline)throw new RuntimeException('ASL3 write timed out.');$n=fwrite($this->socket,substr($out,$offset));if(!$n)throw new RuntimeException('ASL3 connection unavailable.');$offset+=$n;}
        for($n=0;$n<12;$n++){$frame=$this->frame();if(($frame['actionid'][0]??'')!==$id)continue;if(strcasecmp($frame['response'][0]??'','Success')!==0)throw new RuntimeException('ASL3 rejected the status request. Check the dedicated AMI account and configured node.');return $frame;}
        throw new RuntimeException('Unexpected ASL3 response.');
    }
    public function snapshot(string $node): array {
        if(!preg_match('/^[0-9]{3,10}$/D',$node))throw new RuntimeException('Invalid configured node.');
        $ami=$this->config['ami']??[];$user=$ami['username']??'';$secret=$ami['secret']??'';$host=$ami['host']??'127.0.0.1';$port=$ami['port']??5038;
        if(!is_string($user)||!is_string($secret)||$user===''||$secret==='')throw new RuntimeException('ASL3 connection not configured. Add your AMI account in /etc/nodemin/config.json.');
        if(!in_array($host,['127.0.0.1','::1'],true)||!is_int($port)||$port<1||$port>65535)throw new RuntimeException('This build supports local ASL3 AMI connections only.');
        if(strlen($user)>128||strlen($secret)>256||preg_match('/[\r\n\x00]/',$user.$secret))throw new RuntimeException('Invalid AMI configuration.');
        $this->deadline=microtime(true)+4;$address=$host==='::1'?'[::1]':$host;
        $this->socket=@stream_socket_client('tcp://'.$address.':'.$port,$errno,$error,1.0,STREAM_CLIENT_CONNECT);
        if(!is_resource($this->socket))throw new RuntimeException('Cannot reach local ASL3 AMI. Check its listener and NodeMin configuration.');
        stream_set_timeout($this->socket,0,250000);
        $banner=fgets($this->socket,256);if(!is_string($banner)||!str_starts_with($banner,'Asterisk Call Manager/'))throw new RuntimeException('Unexpected ASL3 AMI greeting.');
        $this->action(['Action'=>'Login','Username'=>$user,'Secret'=>$secret,'Events'=>'off']);
        $x=$this->action(['Action'=>'RptStatus','Command'=>'XStat','Node'=>$node]);
        $stats=$this->action(['Action'=>'RptStatus','Command'=>'NodeStat','Node'=>$node]);
        return self::normalize($node,$x,$stats);
    }
    public static function normalize(string $node,array $x,array $stats): array {
        if(($x['node'][0]??'')!==$node)throw new RuntimeException('ASL3 returned another node.');
        $boolean=static fn($v)=>$v==='YES'?true:($v==='NO'?false:null);
        $rows=[];$raw=$x['conn']??[];
        foreach(array_slice($raw,0,100)as$conn){$parts=preg_split('/\s+/',trim($conn));if(count($parts)<6)throw new RuntimeException('ASL3 link format is not recognized.');
            [$number,$unusedPeer,$unusedReconnects,$direction,$elapsed,$state]=$parts;
            $rows[]=['number'=>nm_limit($number,24),'name'=>'ASL3 link','active'=>null,'direction'=>$direction==='OUT'?'Outbound':($direction==='IN'?'Inbound':'Unknown'),'elapsed'=>nm_limit($elapsed,24),'mode'=>$state==='ESTABLISHED'?'Connected':nm_limit($state,24)];
        }
        return ['node'=>$node,'rx'=>$boolean($stats['signaloninput'][0]??null),'tx'=>$boolean($stats['transmitterkeyed'][0]??null),'links'=>$rows,'capped'=>count($raw)>100,'sampled_utc'=>gmdate('c')];
    }
}
