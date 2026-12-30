<?php
// W5UOK edit 2026-12-30: subprocess authentication fixtures, no HTTP server or live probes.
declare(strict_types=1);if(PHP_SAPI!=='cli')exit(1);
$root=__DIR__.'/auth-fixture-'.bin2hex(random_bytes(6));mkdir($root,0700);$count=0;
function verify(bool $ok,string $name):void{global $count;if(!$ok)throw new RuntimeException($name);$count++;echo 'PASS '.$name."\n";}
function cleanup(string $p):void{if(is_file($p)||is_link($p)){unlink($p);return;}foreach(new FilesystemIterator($p) as $f)cleanup($f->getPathname());rmdir($p);}
try{
    foreach(['web/app','web/digital-voice','private','state/sessions'] as $dir)mkdir($root.'/'.$dir,0700,true);
    foreach(['core.php','Auth.php','SessionPolicy.php','Release.php'] as $f)copy(dirname(__DIR__,3).'/web/app/'.$f,$root.'/web/app/'.$f);
    foreach(['Status.php','View.php'] as $f)copy(dirname(__DIR__).'/web/digital-voice/'.$f,$root.'/web/digital-voice/'.$f);
    copy(dirname(__DIR__).'/web/digital-voice.php',$root.'/web/digital-voice.php');
    file_put_contents($root.'/web/app/settings.php','<?php return '.var_export(['private_dir'=>$root.'/private','state_dir'=>$root.'/state'],true).';');
    file_put_contents($root.'/private/users.json',json_encode(['users'=>['admin'=>['version'=>'v1'],'viewer'=>['version'=>'v1']]]));
    file_put_contents($root.'/private/config.json',json_encode(['nodes'=>[],'user_admin_users'=>['admin']]));
    file_put_contents($root.'/private/digital-voice.json','{"schema":1,"enabled":false}');
    $run=static function(?string $user,array $get=[],string $method='GET',bool $expired=false)use($root):array{
        $id=bin2hex(random_bytes(12));
        if($user!==null){$data=['user'=>$user,'version'=>'v1','active'=>time()-($expired?7201:0),'csrf'=>'fixture'];$raw='';foreach($data as $k=>$v)$raw.=$k.'|'.serialize($v);file_put_contents($root.'/state/sessions/sess_'.$id,$raw);}
        $script='$_SERVER='.var_export(['HTTPS'=>'on','HTTP_HOST'=>'fixture.local','REQUEST_METHOD'=>$method],true).';$_GET='.var_export($get,true).';$_COOKIE["nodemin1"]='.var_export($id,true).';http_response_code(200);register_shutdown_function(static function(){fwrite(STDERR,"CODE=".http_response_code());});require '.var_export($root.'/web/digital-voice.php',true).';';
        $p=proc_open([PHP_BINARY,'-r',$script],[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes);fclose($pipes[0]);$out=stream_get_contents($pipes[1]);$err=stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);proc_close($p);preg_match('/CODE=(\d+)/',$err,$m);return [(int)($m[1]??0),$out,$err];
    };
    [$c,$out]=$run(null,['format'=>'json']);verify($c===401&&!str_contains($out,'services'),'unauthenticated JSON denied');
    [$c]=$run(null);verify($c===303,'HTML requires NodeMin login');
    [$c]=$run('viewer',['format'=>'json']);verify($c===403,'ordinary account denied');
    [$c]=$run('admin',['format'=>'json'],'GET',true);verify($c===401,'two-hour expiry enforced');
    [$c,$out]=$run('admin',['format'=>'json']);$json=json_decode($out,true);verify($c===200&&$json['enabled']===false&&$json['status']['sampled']===null,'disabled admin request returns no probe data');
    [$c,$out]=$run('admin',['preview'=>'1']);verify($c===200&&str_contains($out,'LAYOUT PREVIEW')&&str_contains($out,'sample data'),'authorized preview explicitly illustrative');
    [$c]=$run('admin',[],'POST');verify($c===405,'no mutation endpoint exists');
    $old=time()-100;file_put_contents($root.'/state/sessions/sess_idlefixture','user|s:5:"admin";version|s:2:"v1";active|i:'.$old.';csrf|s:7:"fixture";');
    verify(!file_exists($root.'/state/digital-voice/snapshot.json'),'disabled and preview requests never create status cache');
    echo "$count access checks passed. No live services were inspected.\n";
}finally{cleanup($root);}
