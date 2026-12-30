<?php
// W5UOK edit 2026-12-29: native NodeMin session gate for installed PHP manager helpers.
declare(strict_types=1);
if (!defined('NODEMIN')) { http_response_code(404); exit; }
require_once __DIR__.'/core.php';
require_once __DIR__.'/Auth.php';

final class NmManager {
    public static function allowed(array $config, string $username): bool {
        $users=$config['system_manager_users']??[];
        return is_array($users)&&in_array($username,$users,true);
    }
    public static function report(string $kind, ?array $request=null): array {
        $paths=['report'=>'/usr/local/sbin/nodemin-firewall-readonly','editor'=>'/usr/local/sbin/nodemin-firewall-editor','system'=>'/usr/local/sbin/nodemin-system-readonly','audit'=>'/usr/local/sbin/nodemin-firewall-audit','asterisk'=>'/usr/local/sbin/nodemin-asterisk'];
        if (!isset($paths[$kind])||!is_file($paths[$kind])||!is_callable('proc_open')) throw new RuntimeException('Install the bundled NodeMin System Manager backend first: sudo sh system-install.sh.');
        $input=$request===null?'':json_encode($request,JSON_THROW_ON_ERROR);
        if(strlen($input)>16384) throw new RuntimeException('Manager request is too large.');
        $process=proc_open(['/usr/bin/sudo','-n',$paths[$kind]],[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes);
        if(!is_resource($process)) throw new RuntimeException('Cannot start the manager helper.');
        $out=$err='';$code=null;$problem=null;
        try {
            if($input!==''&&fwrite($pipes[0],$input)!==strlen($input)) throw new RuntimeException('Incomplete manager request.');
            fclose($pipes[0]);stream_set_blocking($pipes[1],false);stream_set_blocking($pipes[2],false);
            $deadline=microtime(true)+30;
            do {
                foreach([1,2] as $which){$chunk=stream_get_contents($pipes[$which],65536);if($chunk===false)throw new RuntimeException('Manager response unavailable.');if($which===1)$out.=$chunk;else $err.=$chunk;}
                if(strlen($out)>8388608||strlen($err)>16384) throw new RuntimeException('Manager response exceeded its limit.');
                $status=proc_get_status($process);
                if(!$status['running']){if($status['exitcode']>=0)$code=$status['exitcode'];if(feof($pipes[1])&&feof($pipes[2]))break;}
                if(microtime(true)>$deadline) throw new RuntimeException('Manager report timed out. Try again.');
                usleep(10000);
            } while(true);
        } catch(Throwable $e){$problem=$e;proc_terminate($process);}
        finally{foreach($pipes as $pipe)if(is_resource($pipe))fclose($pipe);$closed=proc_close($process);}
        if($problem)throw $problem;
        $data=json_decode($out,true,64);
        if(($code??$closed)!==0||!is_array($data)||isset($data['error'])) throw new RuntimeException(is_array($data)&&is_string($data['error']??null)?nm_limit($data['error'],240):'Manager helper unavailable. Check its installation and sudo permissions.');
        if(in_array($kind,['editor','audit'],true)&&($data['ok']??false)!==true) throw new RuntimeException('Manager operation did not complete.');
        return $data;
    }
    public static function open(bool $writable=false): void {
        nm_headers();
        $method=$_SERVER['REQUEST_METHOD']??'GET';
        $json=($_GET['format']??'')==='json';
        $isPost=$method==='POST';
        if(!in_array($method,$writable?['GET','HEAD','POST']:['GET','HEAD'],true)) {http_response_code(405);header('Allow: '.($writable?'GET, HEAD, POST':'GET, HEAD'));exit;}
        try {
            $settings=require __DIR__.'/settings.php';
            $auth=new NmAuth($settings['private_dir'],$settings['state_dir']);$auth->start();
            if(!$auth->valid(!$json||($_GET['activity']??'')==='1')) {
                if($json||$isPost){http_response_code(403);nm_json(['error'=>'NodeMin login required.']);}
                session_write_close();header('Location: index.php',true,303);exit;
            }
            $config=nm_config($settings['private_dir'].'/config.json');
            $user=$_SESSION['user'];
            if(!self::allowed($config,$user)){http_response_code(403);exit('Your NodeMin account is not authorized for System Manager. Ask the administrator to update system_manager_users in /etc/nodemin/config.json.');}
            if(empty($_SESSION['nm_native_manager_audited'])) {
                // Record entry using the existing protected audit helper; never log a password/token.
                self::report('audit',['action'=>'append','event'=>'login_success','ip'=>(string)($_SERVER['REMOTE_ADDR']??''),'browser'=>'NodeMin user '.$user.' | '.substr((string)($_SERVER['HTTP_USER_AGENT']??''),0,120)]);
                $_SESSION['nm_native_manager_audited']=true;
            }
            if($method==='HEAD'){session_write_close();exit;}
        } catch(Throwable $e){http_response_code(503);if($json)nm_json(['error'=>'System Manager is temporarily unavailable.']);exit('System Manager unavailable. Check the PHP helpers, NodeMin configuration and audit storage.');}
    }
}
