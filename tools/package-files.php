<?php
// W5UOK edit 2026-12-30: source-only package inventory shared by the beta builder and checker.
declare(strict_types=1);if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
function nm_package_files(string $root):array {
    $result=[];$bytes=0;$skip=['.git','downloads','.codex','.agents','.aws'];
    $filter=new RecursiveCallbackFilterIterator(new RecursiveDirectoryIterator($root,FilesystemIterator::SKIP_DOTS),function($f)use($skip){
        if($f->isLink())throw new RuntimeException('Linked package entries are not supported.');
        return !($f->isDir()&&in_array($f->getFilename(),$skip,true));
    });
    foreach(new RecursiveIteratorIterator($filter)as$f){if(!$f->isFile())throw new RuntimeException('Non-regular package entry.');$name=str_replace('\\','/',substr($f->getPathname(),strlen($root)+1));
        if($name==='updates/beta.json')continue;
        if(in_array(basename($name),['config.json','users.json','initial-login.txt'],true)||preg_match('/\.(pem|key|p12)$/iD',$name))throw new RuntimeException('Private-looking file refused: '.$name);
        $bytes+=$f->getSize();if($f->getSize()>4194304||$bytes>33554432||count($result)>=1000)throw new RuntimeException('Package source exceeds its size/count limit.');$result[$name]=$f->getPathname();
    }ksort($result);return $result;
}
