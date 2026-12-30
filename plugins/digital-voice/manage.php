<?php
// W5UOK edit 2026-12-30: root-only optional plugin lifecycle, no DVSwitch service operations.
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/lib/Lifecycle.php';
try{
    if(!function_exists('posix_geteuid')||posix_geteuid()!==0)throw new RuntimeException('Use sudo or root to manage this plugin.');
    $args=$argv;array_shift($args);$action=array_shift($args)??'help';
    if($args||!in_array($action,['install','uninstall','enable','disable','help'],true))throw new RuntimeException('Usage: sudo php manage.php install|uninstall|enable|disable');
    if($action==='help'){echo "NodeMin Digital Voice: install | uninstall | enable | disable\nEnable activates read-only status only, never DVSwitch services or audio.\n";exit;}
    $life=new NmDvLifecycle(__DIR__);$life->apply($action);
    if($action==='install'){
        echo "Installed disabled by default. No DVSwitch services, configuration or ASL routes were changed.\n";
        if(function_exists('stream_isatty')&&stream_isatty(STDIN)){
            echo "Enable the read-only dashboard now? This does not activate audio. [y/N] ";
            if(strtolower(trim((string)fgets(STDIN)))==='y'){$life->apply('enable');echo "Read-only dashboard enabled.\n";}
        }
        echo "Open https://YOUR-NODE/nodemin/digital-voice.php after signing in as a NodeMin administrator.\nEnjoy NodeMin. 73, W5UOK\n";
    }else echo ucfirst($action)." completed. No radio or digital service commands were run.\n";
}catch(Throwable $e){fwrite(STDERR,'Digital Voice: '.$e->getMessage()."\n");exit(1);}
