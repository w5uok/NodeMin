<?php
// W5UOK edit 2026-12-30: build the complete current-version download; never run by the website or installer.
declare(strict_types=1);if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
try{
    if(count($argv)!==1||!class_exists('ZipArchive'))throw new RuntimeException('Use php tools/package.php with PHP ZIP support installed.');
    require __DIR__.'/package-files.php';require dirname(__DIR__).'/web/app/Release.php';$root=dirname(__DIR__);$version=trim(file_get_contents($root.'/VERSION'));
    if($version!==NmRelease::VERSION||!preg_match('/^[0-9]+\.[0-9]+\.[0-9]+(?:-[a-z]+\.[0-9]+)?$/D',$version))throw new RuntimeException('Package version does not match website release.');
    if(!is_dir($root.'/downloads')&&!mkdir($root.'/downloads',0755))throw new RuntimeException('Cannot create download directory.');
    $files=nm_package_files($root);$target=$root.'/downloads/nodemin-'.$version.'.zip';$tmp=$target.'.building';$zip=new ZipArchive();if($zip->open($tmp,ZipArchive::CREATE|ZipArchive::OVERWRITE)!==true)throw new RuntimeException('Cannot create package archive.');
    try{foreach($files as$name=>$path){$entry='nodemin/'.$name;if(!$zip->addFile($path,$entry))throw new RuntimeException('Cannot add '.$name);$mode=str_ends_with($name,'.sh')||$name==='services/nodemin-files'||$name==='services/nodemin-announcements'?0755:0644;$zip->setExternalAttributesName($entry,ZipArchive::OPSYS_UNIX,(0100000|$mode)<<16);}if(!$zip->close())throw new RuntimeException('Cannot finish package.');if(!rename($tmp,$target))throw new RuntimeException('Cannot save package.');}
    finally{try{$zip->close();}catch(Throwable){}if(is_file($tmp))unlink($tmp);}
    echo 'Built '.basename($target).' from '.count($files).' source files. Run php tools/check-package.php before publishing.'."\n";
}catch(Throwable $e){fwrite(STDERR,'Stopped: '.$e->getMessage()."\n");exit(1);}
