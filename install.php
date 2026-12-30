<?php
// W5UOK edit 2026-12-29: root-only NodeMin installer/uninstaller; PHP CLI only.
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
try {
    if(PHP_VERSION_ID<80200)throw new RuntimeException('PHP CLI 8.2 or newer is required.');
    if(!function_exists('posix_geteuid')||posix_geteuid()!==0)throw new RuntimeException('Use sudo php install.php');
    umask(0077);$check=$uninstall=$replace=$force=$radio=$terminal=false;
    foreach(array_slice($argv,1)as$arg){if($arg==='--with-terminal')$terminal=true;elseif($arg==='--with-radio')$radio=true;elseif($arg==='--check')$check=true;elseif($arg==='--uninstall')$uninstall=true;elseif($arg==='--replace-customized')$replace=true;elseif($arg==='--force')$force=true;else throw new RuntimeException('Unknown option: '.$arg);}
    if(($uninstall&&($check||$replace||$radio||$terminal))||($force&&!$uninstall))throw new RuntimeException('Use --check/--replace-customized/--with-radio to install, or --uninstall [--force] to remove.');
    require __DIR__.'/lib/Installer.php';
    require __DIR__.'/lib/Accounts.php';
    require __DIR__.'/lib/HttpsInstall.php';
    require __DIR__.'/lib/BackupInstall.php';
    require __DIR__.'/lib/RecordingInstall.php';
    require __DIR__.'/lib/AdminInstall.php';
    require __DIR__.'/lib/RadioInstall.php';
    require __DIR__.'/lib/TerminalInstall.php';
    // W5UOK edit 2026-12-29: native System Manager is included in every NodeMin installation.
    require __DIR__.'/lib/SystemInstall.php';
    require __DIR__.'/lib/FileInstall.php';
    require __DIR__.'/lib/AnnouncementInstall.php';
    $voice=new \NodeMin\AnnouncementInstall(__DIR__);
    if(!$uninstall)$voice->check();
    $files=new \NodeMin\FileInstall(__DIR__);
    if(!$uninstall)$files->check();
    $system=new \NodeMin\SystemInstall(__DIR__);
    if(!$uninstall)$system->plan();
    \NodeMin\AdminInstall::check();
    $installer=new \NodeMin\Installer(__DIR__);
    if(!$check&&!$uninstall){$installer->checks();$accounts=new \NodeMin\Accounts();$accounts->layout();if(!is_file('/etc/nodemin/users.json'))$accounts->interactive();}
    if($uninstall&&is_file('/var/lib/nodemin/install/manager-theme.json'))throw new RuntimeException('Restore the optional System Manager appearance first: sudo php tools/style-system-manager.php --uninstall');
    if($uninstall){if(is_file(\NodeMin\AnnouncementInstall::RECORD))$voice->record();if(is_file(\NodeMin\FileInstall::RECORD))$files->record();if(is_file(\NodeMin\SystemInstall::RECORD))$system->record();$installer->validateInstalled($installer->checks(true),$force);if(is_file(\NodeMin\TerminalInstall::RECORD))\NodeMin\TerminalInstall::remove();if(is_file(\NodeMin\RadioInstall::RECORD))\NodeMin\RadioInstall::remove();if(is_file(\NodeMin\SystemInstall::RECORD))$system->remove();if(is_file(\NodeMin\FileInstall::RECORD))$files->remove();if(is_file(\NodeMin\AnnouncementInstall::RECORD))$voice->remove();\NodeMin\BackupInstall::remove();\NodeMin\RecordingInstall::remove();\NodeMin\HttpsInstall::remove();\NodeMin\AdminInstall::remove();try{$installer->uninstall($force);}catch(Throwable $e){\NodeMin\AdminInstall::install();\NodeMin\HttpsInstall::configure();throw $e;}}
    else{$installer->install($check,$replace);if($check&&$terminal)\NodeMin\TerminalInstall::check(__DIR__);if($check&&$radio)\NodeMin\RadioInstall::check(__DIR__);if(!$check){$system->install();$files->install();$voice->install();\NodeMin\AdminInstall::install();\NodeMin\HttpsInstall::configure();\NodeMin\RecordingInstall::install();if(class_exists('ZipArchive'))\NodeMin\BackupInstall::configure();else echo "Optional backup ZIP support: sudo sh backup-install.sh\n";\NodeMin\AdminInstall::administrator();$system->initialAccess();$voice->initialAccess();if($radio||is_file(\NodeMin\RadioInstall::RECORD))\NodeMin\RadioInstall::install(__DIR__);if($terminal||is_file(\NodeMin\TerminalInstall::RECORD))\NodeMin\TerminalInstall::install(__DIR__);echo "Settings administration is ready. Existing single-user installations retain that user as administrator.\n\nInstallation successful!\nHope you enjoy NodeMin.\n73, W5UOK\n";}}
}catch(Throwable $error){fwrite(STDERR,'Stopped: '.$error->getMessage()."\n");exit(1);}
