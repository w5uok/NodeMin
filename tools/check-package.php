<?php
// W5UOK edit 2026-12-30: verify release/version, managed assets, documentation and complete ZIP byte-for-byte.
declare(strict_types=1);if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
try{
    if(count($argv)!==1||!class_exists('ZipArchive'))throw new RuntimeException('Use php tools/check-package.php with PHP ZIP support installed.');
    require __DIR__.'/package-files.php';require dirname(__DIR__).'/lib/Installer.php';$root=dirname(__DIR__);$version=trim(file_get_contents($root.'/VERSION'));if($version!==NmRelease::VERSION)throw new RuntimeException('Release versions differ.');
    $manifest=json_decode(file_get_contents($root.'/MANIFEST.json'),true,32,JSON_THROW_ON_ERROR);$keys=array_keys($manifest);sort($keys);if($keys!==NodeMin\Installer::FILES)throw new RuntimeException('Manifest and installer file list differ.');
    foreach($manifest as$name=>$hash)if(!is_file($root.'/web/'.$name)||hash_file('sha256',$root.'/web/'.$name)!==$hash)throw new RuntimeException('Stale managed asset: '.$name);
    echo count($manifest)." managed web files match the installer and checksums.\n";
    $files=nm_package_files($root);$archive=$root.'/downloads/nodemin-'.$version.'.zip';$z=new ZipArchive();if($z->open($archive,ZipArchive::RDONLY)!==true)throw new RuntimeException('Current package download is missing.');
    try{if($z->numFiles!==count($files))throw new RuntimeException('ZIP entry count differs from source.');foreach($files as$name=>$path){$bytes=$z->getFromName('nodemin/'.$name);if($bytes===false||!hash_equals(hash_file('sha256',$path),hash('sha256',$bytes)))throw new RuntimeException('ZIP/source mismatch: '.$name);
            if(str_ends_with($name,'.sh')&&str_contains($bytes,"\r"))throw new RuntimeException('Shell script has incompatible line endings: '.$name);
            if(str_ends_with($name,'.md')){if(preg_match('/[\x00-\x08\x0b\x0c\x0e-\x1f]/',$bytes))throw new RuntimeException('Invalid documentation control character: '.$name);preg_match_all('/\]\(([^\s)]+)\)/',$bytes,$links);foreach($links[1]as$link){if(preg_match('~^(?:[a-z]+:|#|/)~i',$link))continue;$target=explode('#',rawurldecode($link),2)[0];if($target!==''&&!is_file(dirname($path).'/'.$target)&&!is_dir(dirname($path).'/'.$target))throw new RuntimeException('Broken local link: '.$name.' -> '.$link);}}
        }}finally{$z->close();}
    $readme=file_get_contents($root.'/README.md');if(!str_contains($readme,'v'.$version)||!str_contains($readme,'downloads/nodemin-'.$version.'.zip'))throw new RuntimeException('README release/download are stale.');
    echo count($files).' source files match '.basename($archive)." byte-for-byte; local documentation links and shell line endings pass.\n";
    echo 'SHA256 '.hash_file('sha256',$archive)."\n";
}catch(Throwable $e){fwrite(STDERR,'Stopped: '.$e->getMessage()."\n");exit(1);}
