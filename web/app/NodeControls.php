<?php
// W5UOK edit 2026-12-29: NodeMin session/CSRF gate, local lookup and fixed operator bridge.
declare(strict_types=1);
if(!defined('NODEMIN')){http_response_code(404);exit;}
require_once __DIR__.'/NodeControlService.php';
final class NmNodeControls {
    public static function backend(array $request):array{
        $json=json_encode($request,JSON_THROW_ON_ERROR);if(strlen($json)>8192)throw new RuntimeException('Node request is too large.');
        $p=proc_open(['/usr/bin/sudo','-n','/usr/bin/php','/var/www/html/nodemin/app/NodeControlService.php'],[0=>['pipe','r'],1=>['pipe','w'],2=>['file','/dev/null','w']],$pipes);if(!is_resource($p))throw new RuntimeException('Node control service is not installed.');$out='';$done=false;
        try{if(fwrite($pipes[0],$json)!==strlen($json))throw new RuntimeException('Incomplete node request.');fclose($pipes[0]);stream_set_blocking($pipes[1],false);$end=microtime(true)+10;while(true){$out.=(string)stream_get_contents($pipes[1],8192);if(strlen($out)>65536||microtime(true)>$end)throw new RuntimeException('Node response was not confirmed. Check status before retrying.');$s=proc_get_status($p);if(!$s['running']&&feof($pipes[1])){$done=true;break;}usleep(10000);}}
        finally{if(!$done)proc_terminate($p);foreach($pipes as$pipe)if(is_resource($pipe))fclose($pipe);proc_close($p);}
        $data=json_decode($out,true);if(!is_array($data)||empty($data['ok']))throw new RuntimeException(is_string($data['error']??null)?$data['error']:'Node control service unavailable. Install the latest NodeMin package.');return $data;
    }
    public static function authorize(string $password):void{
        $r=self::backend(['operation'=>'authorize','actor'=>$_SESSION['user'],'actor_version'=>$_SESSION['version'],'current_password'=>$password]);
        if(!is_string($r['token']??null)||preg_match('/^[a-f0-9]{64}$/D',$r['token'])!==1||!is_int($r['expires']??null))throw new RuntimeException('Invalid operator authorization response.');
        $_SESSION['nm_control_token']=$r['token'];$_SESSION['nm_control_expires']=$r['expires'];
    }
    public static function lookup(string $node,string $path='/var/lib/asterisk/astdb.txt'):array{
        if(preg_match('/^[0-9]{3,10}$/D',$node)!==1)throw new InvalidArgumentException('Enter a numeric node number.');
        $f=@fopen($path,'rb');if(!$f)throw new RuntimeException('The local ASL3 node directory is unavailable.');$bytes=0;$lines=0;
        try{while(($line=fgets($f,2049))!==false){$bytes+=strlen($line);if($bytes>8388608||++$lines>100000)throw new RuntimeException('The ASL3 directory exceeded its lookup limit.');$fields=explode('|',trim($line));if(($fields[0]??'')!==$node)continue;return ['number'=>$node,'callsign'=>nm_limit($fields[1]??'',48),'description'=>nm_limit($fields[2]??'',160),'location'=>nm_limit($fields[3]??'',160)];}}
        finally{fclose($f);}return ['number'=>$node,'found'=>false];
    }
    public static function favorites(string $node,string $private):array{
        $p=$private.'/node-favorites.json';if(!is_file($p))return [];$raw=nm_read($p,262145);if(strlen($raw)>262144)throw new RuntimeException('Favorites storage exceeded its limit.');$f=json_decode($raw,true);if(!is_array($f))throw new RuntimeException('Favorites storage is invalid.');$rows=[];
        foreach(array_slice($f[$node]??[],0,64,true)as$number=>$label)if(preg_match('/^[0-9]{3,10}$/D',(string)$number)&&is_string($label))$rows[]=['number'=>(string)$number,'label'=>nm_limit($label,100)];return $rows;
    }
}
