<?php
// W5UOK edit 2026-12-30: fixed root worker; no browser-supplied commands, paths, or certificate authorities.
declare(strict_types=1);if(PHP_SAPI!=='cli'){http_response_code(404);exit;}if(!function_exists('posix_geteuid')||posix_geteuid()!==0)exit(1);umask(0077);
require '/usr/local/lib/nodemin/system/runtime.php';require __DIR__.'/Https.php';
use function NodeMin\System\{atomic,directory,withLock};
$manager=new NmHttps();$path=NmHttps::STATE.'/job.json';NmHttps::regular($path);
function httpsJobSave(array $j):void{atomic(NmHttps::STATE.'/job.json',json_encode($j,JSON_THROW_ON_ERROR),0600);}
try{withLock(NmHttps::STATE.'/worker.lock',function()use($manager,$path){
    $job=json_decode(file_get_contents($path),true,16,JSON_THROW_ON_ERROR);NmHttps::need(is_array($job)&&($job['state']??'')==='queued','No queued certificate job.');$args=NmHttps::command($job);$job['state']='running';$job['message']=$job['mode']==='request'?'Validating the hostname and requesting/installing its certificate...':'Testing renewal against the Let’s Encrypt staging service...';httpsJobSave($job);
    $modified=false;$old=null;$site='/etc/apache2/sites-available/000-asl3-appliance-ssl.conf';
    try{
        if($job['mode']==='request'){
            $manager->check($job['hostname']);NmHttps::regular($site);NmHttps::need(is_file($site)&&fileowner($site)===0&&filesize($site)<=131072,'The standard ASL3 Apache HTTPS site is required. Custom virtual hosts need administrator setup.');$old=file_get_contents($site);
            NmHttps::need(substr_count(strtolower($old),'<virtualhost')===1,'Multiple virtual hosts in the ASL3 HTTPS file require manual review.');
            if(preg_match('/^\s*ServerName\s+([^\s#]+)/mi',$old,$m))NmHttps::need(strtolower($m[1])===$job['hostname'],'The HTTPS site already belongs to a different hostname. Review Apache manually before changing it.');
            $backup='/var/backups/nodemin/https-'.gmdate('Ymd-His').'-'.bin2hex(random_bytes(4));directory($backup,0700);$manager->run(['/usr/bin/cp','-a','--','/etc/apache2',$backup.'/apache2'],20);$job['backup']=$backup;httpsJobSave($job);
            if(!preg_match('/^\s*ServerName\s+/mi',$old)){$updated=preg_replace('/(<VirtualHost[^>]*>)/i',"$1\n    ServerName ".$job['hostname'],$old,1);$st=stat($site);atomic($site,$updated,$st['mode']&0777,$st['uid'],$st['gid']);$modified=true;}
            $manager->run(['/usr/sbin/apache2ctl','configtest']);
        }
        $manager->run($args,480);$manager->run(['/usr/sbin/apache2ctl','configtest']);
        if($job['mode']==='request'){$manager->run(['/usr/bin/systemctl','reload','apache2']);$manager->run(['/usr/bin/systemctl','enable','--now','certbot.timer']);
            // Verify name, chain and active Apache deployment using system trust. Do not bypass TLS checks.
            $manager->run(['/usr/bin/curl','--silent','--show-error','--max-time','10','--noproxy','*','--resolve',$job['hostname'].':443:127.0.0.1','--output','/dev/null','https://'.$job['hostname'].'/nodemin/'],15);
        }
        $job['state']='done';$job['message']=$job['mode']==='request'?'Certificate installed and HTTPS verified. Automatic renewal is enabled. Open NodeMin using this hostname.':'Renewal test passed. The live certificate was not replaced.';
    }catch(Throwable $e){
        // Keep Certbot's certificate/renewal data. If our ServerName edit was the only change, restore it.
        if($modified&&$old!==null&&is_file($site)){$current=file_get_contents($site);$expected=preg_replace('/(<VirtualHost[^>]*>)/i',"$1\n    ServerName ".$job['hostname'],$old,1);if(hash_equals($expected,$current)){$st=stat($site);atomic($site,$old,$st['mode']&0777,$st['uid'],$st['gid']);}}
        $job['state']='error';$job['message']='Certificate job did not finish. Check DNS, public TCP port 80, the Apache site and the administrator log: sudo journalctl -u nodemin-https. Existing recovery copies and certificates were retained.';fwrite(STDERR,$e->getMessage()."\n");
    }
    $job['finished_utc']=gmdate('c');httpsJobSave($job);echo $job['message']."\n";
});}catch(Throwable $e){fwrite(STDERR,'Certificate worker stopped: '.$e->getMessage()."\n");exit(1);}
