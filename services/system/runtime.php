<?php
// W5UOK edit 2026-12-29: native NodeMin system backend; no external dashboard dependency.
declare(strict_types=1);
namespace NodeMin\System;
// W5UOk edit 2026-12-28: shared PHP CLI operations; no shell command interpolation.
const VERSION = '2026.12.29-nodemin';
const SYSTEM_PATH = '/usr/sbin:/usr/bin:/sbin:/bin';
function need(bool $ok, string $message): void { if (!$ok) throw new \RuntimeException($message); }
function rootOnly(): void {
    need(PHP_SAPI === 'cli' && function_exists('posix_geteuid') && posix_geteuid() === 0, 'Run this CLI utility using sudo or root.');
    umask(0077);
}
function readText(string $path, int $limit=262144): string {
    $f=@fopen($path,'rb'); if (!$f) return ''; try {return (string)stream_get_contents($f,$limit);} finally {fclose($f);}
}
function json(string $raw): array {
    $v=json_decode($raw,true,64,JSON_THROW_ON_ERROR); need(is_array($v),'Expected a JSON object or array.'); return $v;
}
function encode(array $data): string {return json_encode($data,JSON_THROW_ON_ERROR|JSON_INVALID_UTF8_SUBSTITUTE|JSON_UNESCAPED_SLASHES)."\n";}
function stdinJson(int $limit): array {$s=(string)stream_get_contents(STDIN,$limit+1);need(strlen($s)<=$limit,'Request too large.');return json($s);}
function removeFile(string $path): void {if (file_exists($path)||is_link($path)) {if(PHP_OS_FAMILY==='Windows'&&!is_link($path))chmod($path,0600);need(unlink($path),'Cannot remove '.$path);}}
function directory(string $path, int $mode=0700): void {
    need(!is_link($path),'Refusing a symlink directory: '.$path);
    if (!is_dir($path)) need(mkdir($path,$mode,true),'Cannot create '.$path);
}
function atomic(string $path,string $data,int $mode=0600,?int $uid=0,?int $gid=0): void {
    directory(dirname($path)); need(!is_link($path),'Refusing a symlink: '.$path);
    $parent=dirname($path); while ($parent!==dirname($parent)) {need(!is_link($parent),'Refusing a symlink parent: '.$parent);$parent=dirname($parent);}
    $tmp=tempnam(dirname($path),'.sm-php-');need($tmp!==false,'Cannot create temporary file.');
    try {
        $f=fopen($tmp,'wb');try {need(fwrite($f,$data)===strlen($data),'Incomplete file write.');fflush($f);if(function_exists('fsync'))fsync($f);}finally{fclose($f);}
        need(chmod($tmp,$mode),'Cannot set file permissions.');
        if(PHP_OS_FAMILY!=='Windows'){if($uid!==null)need(chown($tmp,$uid),'Cannot set file owner.');if($gid!==null)need(chgrp($tmp,$gid),'Cannot set file group.');}
        if(PHP_OS_FAMILY==='Windows'&&is_file($path))chmod($path,0600);
        need(rename($tmp,$path),'Cannot replace '.$path);
    }finally{if(is_file($tmp))unlink($tmp);}
}
function withLock(string $path,callable $body): mixed {
    directory(dirname($path));need(!is_link($path),'Refusing a lock symlink.');$f=fopen($path,'c');need($f!==false,'Cannot open lock.');
    try {need(flock($f,LOCK_EX),'Cannot lock.');return $body();} finally {flock($f,LOCK_UN);fclose($f);}
}
class Runner {
    public function find(string $name): ?string {
        foreach(explode(':',SYSTEM_PATH) as $dir)if(is_executable($dir.'/'.$name))return $dir.'/'.$name;
        return null;
    }
    public function run(array $argv,string $input='',float $timeout=8,int $limit=1048576,array $allowed=[0]): array {
        need($argv!==[],'Missing command.');
        if(!str_contains($argv[0],'/')&&!str_contains($argv[0],'\\'))$argv[0]=$this->find($argv[0])??throw new \RuntimeException($argv[0].' is required.');
        // Private temporary streams avoid stdout/stderr pipe deadlocks.
        $dir=sys_get_temp_dir().'/sm-php-command-'.bin2hex(random_bytes(12));need(mkdir($dir,0700),'Cannot create private command directory.');
        $in=fopen($dir.'/stdin','x+b');$out=fopen($dir.'/stdout','x+b');$err=fopen($dir.'/stderr','x+b');need($in&&$out&&$err,'Cannot open command streams.');
        fwrite($in,$input);rewind($in);$pipes=[];$process=null;
        try {
            $env=['PATH'=>SYSTEM_PATH,'LANG'=>'C','LC_ALL'=>'C','HOME'=>'/root'];
            if(PHP_OS_FAMILY==='Windows'){$env['SystemRoot']=(string)getenv('SystemRoot');$env['TEMP']=sys_get_temp_dir();}
            $process=proc_open($argv,[0=>$in,1=>$out,2=>$err],$pipes,null,$env,['bypass_shell'=>true]);
            need(is_resource($process),'Cannot launch command.');$start=microtime(true);$timed=false;$oversized=false;
            do {$status=proc_get_status($process);if(!$status['running'])break;
                $oversized=(fstat($out)['size']+fstat($err)['size'])>max($limit*2,2097152);
                if(microtime(true)-$start>$timeout||$oversized){$timed=!$oversized;proc_terminate($process);usleep(100000);if(proc_get_status($process)['running'])proc_terminate($process,9);break;}usleep(10000);
            }while(true);
            $exit=$status['exitcode'];$closed=proc_close($process);$process=null;if($exit<0)$exit=$closed;
            rewind($out);rewind($err);$stdout=(string)stream_get_contents($out,$limit+1);$stderr=(string)stream_get_contents($err,4097);
            need(!$timed,'Command exceeded time limit: '.basename($argv[0]));
            need(in_array($exit,$allowed,true),basename($argv[0]).': '.trim(substr($stderr?:$stdout,0,4096)));
            return ['code'=>$exit,'text'=>substr($stdout,0,$limit),'message'=>trim(substr($stderr,0,4096)),'truncated'=>$oversized||strlen($stdout)>$limit];
        }finally{if(is_resource($process)){proc_terminate($process,9);proc_close($process);}foreach([$in,$out,$err]as$f)if(is_resource($f))fclose($f);foreach(['stdin','stdout','stderr']as$name)if(is_file($dir.'/'.$name))unlink($dir.'/'.$name);rmdir($dir);}
    }
}
function cli(callable $body): never {
    try {rootOnly();echo encode($body());exit(0);}catch(\Throwable $e){echo encode(['ok'=>false,'error'=>$e->getMessage()]);exit(1);}
}
