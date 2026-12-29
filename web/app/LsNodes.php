<?php
// W5UOK edit 2026-12-29: native PHP LsNodes adapter; no Supermon, Perl or remote per-node requests.
declare(strict_types=1);
if(!defined('NODEMIN')){http_response_code(404);exit;}
final class NmLsNodes {
    public static function normalize(array $source,array $config,string $directory='/var/lib/asterisk/astdb.txt'):array{
        $node=(string)($source['node']??'');if(!preg_match('/^[0-9]{3,10}$/D',$node))throw new RuntimeException('Invalid LsNodes node.');
        $reports=$source['reports']??[];$text=static fn($key)=>!empty($reports[$key]['ok'])&&is_string($reports[$key]['output']??null)?$reports[$key]['output']:'';
        $stats=[];foreach(array_slice(explode("\n",$text('stats')),0,100)as$line)if(preg_match('/^(.{1,120}?)\s*:\s*(.{0,240})$/D',trim($line),$m))$stats[]=['name'=>rtrim(trim($m[1]),'. '),'value'=>trim($m[2])];
        $links=[];$direct=[];foreach(array_slice(explode("\n",$text('links')),0,204)as$line){$parts=preg_split('/\s+/',trim($line));if(count($parts)===5)array_splice($parts,1,0,['Unknown']);if(count($parts)!==6||!ctype_digit($parts[2])||!in_array($parts[3],['IN','OUT'],true)||!preg_match('/^[A-Za-z0-9_-]{1,64}$/D',$parts[0]))continue;
            $direct[$parts[0]]=true;$links[]=['number'=>$parts[0],'peer'=>nm_limit($parts[1],128),'reconnects'=>(int)$parts[2],'direction'=>$parts[3],'elapsed'=>nm_limit($parts[4],32),'state'=>nm_limit($parts[5],32)];if(count($links)>=200)break;}
        $network=[];$modes=['T'=>'Transceive','R'=>'Monitor','L'=>'Local Monitor','C'=>'Connecting'];
        preg_match_all('/(?:^|[\s,])([TRLC])((?=[A-Za-z0-9_-]*[0-9])[A-Za-z0-9_-]{1,64})(?=$|[\s,])/D',$text('nodes'),$matches,PREG_SET_ORDER);$capped=count($matches)>200;
        foreach(array_slice($matches,0,200)as$m)$network[$m[2]]=['number'=>$m[2],'mode'=>$modes[$m[1]]];
        foreach($links as$link)if(!isset($network[$link['number']])&&count($network)<200)$network[$link['number']]=['number'=>$link['number'],'mode'=>$link['state']==='CONNECTING'?'Connecting':'Unknown'];
        $wanted=[$node=>true];foreach($network as$n)if(preg_match('/^[0-9]{3,10}$/D',$n['number']))$wanted[$n['number']]=true;$entries=[];
        if(($f=@fopen($directory,'rb'))!==false){$bytes=0;$lines=0;try{while(($line=fgets($f,2049))!==false){$bytes+=strlen($line);if($bytes>8388608||++$lines>100000)break;$p=explode('|',trim($line));$number=$p[0]??'';if(!isset($wanted[$number]))continue;$entries[$number]=['callsign'=>nm_limit($p[1]??'',48),'description'=>nm_limit($p[2]??'',160),'location'=>nm_limit($p[3]??'',160)];unset($wanted[$number]);if(!$wanted)break;}}finally{fclose($f);}}
        $info=static function(string $number)use($entries):array{return $entries[$number]??['callsign'=>preg_match('/^[0-9]{3,10}$/D',$number)?'Unknown':$number,'description'=>preg_match('/^[0-9]{3,10}$/D',$number)?'Not in local directory':'User / phone client','location'=>'Unknown'];};
        $local=['number'=>$node]+$info($node);if($local['callsign']==='Unknown')$local['callsign']=nm_limit($config['station']['callsign']??'Unknown',48);
        foreach($config['nodes']??[]as$n)if((string)($n['number']??'')===$node)$local['name']=nm_limit($n['name']??'',160);
        foreach($network as&$row){$row+=$info($row['number']);$row['direct']=!empty($reports['links']['ok'])?isset($direct[$row['number']]):null;}unset($row);
        $display=[];foreach(['stats'=>'Node statistics','nodes'=>'Reported network nodes','links'=>'Direct links','registrations'=>'HTTP / RPT registrations','iax_registry'=>'IAX2 registrations']as$key=>$title)$display[$key]=['title'=>$title,'ok'=>!empty($reports[$key]['ok']),'output'=>$text($key),'error'=>nm_limit($reports[$key]['error']??'Report unavailable.',240)];
        return ['ok'=>true,'node'=>$node,'local'=>$local,'statistics'=>$stats,'network'=>array_values($network),'direct_links'=>$links,'network_available'=>!empty($reports['nodes']['ok']),'capped'=>$capped,'reports'=>$display,'sampled_utc'=>$source['sampled_utc']??'','cached'=>!empty($source['cached'])];
    }
}
