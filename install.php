<?php
// W5UOK edit 2026-12-29: root-only NodeMin installer/uninstaller; PHP CLI only.
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
try {
    if(PHP_VERSION_ID<80200)throw new RuntimeException('PHP CLI 8.2 or newer is required.');
    if(!function_exists('posix_geteuid')||posix_geteuid()!==0)throw new RuntimeException('Use sudo php install.php');
    umask(0077);$check=$uninstall=$replace=$force=false;
    foreach(array_slice($argv,1)as$arg){if($arg==='--check')$check=true;elseif($arg==='--uninstall')$uninstall=true;elseif($arg==='--replace-customized')$replace=true;elseif($arg==='--force')$force=true;else throw new RuntimeException('Unknown option: '.$arg);}
    if(($uninstall&&($check||$replace))||($force&&!$uninstall))throw new RuntimeException('Use --check/--replace-customized to install, or --uninstall [--force] to remove.');
    require __DIR__.'/lib/Installer.php';
    require __DIR__.'/lib/Accounts.php';
    $installer=new \NodeMin\Installer(__DIR__);
    if(!$check&&!$uninstall){$installer->checks();$accounts=new \NodeMin\Accounts();$accounts->layout();if(!is_file('/etc/nodemin/users.json'))$accounts->interactive();}
    if($uninstall&&is_file('/var/lib/nodemin/install/manager-theme.json'))throw new RuntimeException('Restore the optional System Manager appearance first: sudo php tools/style-system-manager.php --uninstall');
    if($uninstall)$installer->uninstall($force);else $installer->install($check,$replace);
}catch(Throwable $error){fwrite(STDERR,'Stopped: '.$error->getMessage()."\n");exit(1);}
