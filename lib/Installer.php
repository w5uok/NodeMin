<?php
// W5UOK edit 2026-12-29: isolated installation with bounded paths and private recovery.
declare(strict_types=1);
namespace NodeMin;
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
final class Installer {
    const LEGACY_FILES = ['app/Asl.php','app/Auth.php','app/core.php','app/layout.php','app/login.php','app/settings.php','assets/nodemin.css','assets/nodemin.js','assets/recorder.js','index.php'];
    const MANAGER_FILES = ['app/Asl.php','app/Auth.php','app/Manager.php','app/core.php','app/layout.php','app/login.php','app/settings.php','assets/nodemin.css','assets/nodemin.js','assets/recorder.js','assets/system-status.js','index.php','system-login-history.php','system-manager.php','system-status.php'];
    const ANNOUNCEMENT_FILES = ['announcement-manager.php','app/Announcements.php','app/Asl.php','app/Auth.php','app/Manager.php','app/core.php','app/layout.php','app/login.php','app/settings.php','assets/nodemin.css','assets/nodemin.js','assets/recorder.js','assets/system-status.js','index.php','system-login-history.php','system-manager.php','system-status.php'];
    const SETTINGS_FILES = ['announcement-manager.php','app/AccountService.php','app/Admin.php','app/AdminPanel.php','app/Announcements.php','app/Asl.php','app/Auth.php','app/Manager.php','app/core.php','app/layout.php','app/login.php','app/settings.php','assets/nodemin.css','assets/nodemin.js','assets/recorder.js','assets/system-status.js','index.php','system-login-history.php','system-manager.php','system-status.php'];
    const CONTROL_FILES = ['announcement-manager.php','app/AccountService.php','app/Admin.php','app/AdminPanel.php','app/Announcements.php','app/Asl.php','app/Auth.php','app/Manager.php','app/NodeControlPanel.php','app/NodeControlService.php','app/NodeControls.php','app/core.php','app/layout.php','app/login.php','app/settings.php','assets/node-control.js','assets/nodemin.css','assets/nodemin.js','assets/recorder.js','assets/system-status.js','index.php','node-control.php','system-login-history.php','system-manager.php','system-status.php'];
    const WIREGUARD_FILES = ['announcement-manager.php','app/AccountService.php','app/Admin.php','app/AdminPanel.php','app/Announcements.php','app/Asl.php','app/Auth.php','app/Manager.php','app/NodeControlPanel.php','app/NodeControlService.php','app/NodeControls.php','app/WireGuard.php','app/WireGuardPanel.php','app/core.php','app/layout.php','app/login.php','app/settings.php','assets/node-control.js','assets/nodemin.css','assets/nodemin.js','assets/recorder.js','assets/system-status.js','assets/wireguard.js','index.php','node-control.php','system-login-history.php','system-manager.php','system-status.php'];
    const STATION_FILES = ['announcement-manager.php','app/AccountService.php','app/Admin.php','app/AdminPanel.php','app/Announcements.php','app/Asl.php','app/Auth.php','app/Connections.php','app/Manager.php','app/NodeControlPanel.php','app/NodeControlService.php','app/NodeControls.php','app/Overview.php','app/Station.php','app/Terminal.php','app/Weather.php','app/WireGuard.php','app/WireGuardPanel.php','app/core.php','app/layout.php','app/login.php','app/settings.php','assets/node-control.js','assets/nodemin.css','assets/nodemin.js','assets/overview.js','assets/recorder.js','assets/system-status.js','assets/wireguard.js','index.php','node-control.php','system-login-history.php','system-manager.php','system-status.php'];
    const RADIO_FILES = ['announcement-manager.php','app/AccountService.php','app/Admin.php','app/AdminPanel.php','app/Announcements.php','app/Asl.php','app/Auth.php','app/Connections.php','app/Manager.php','app/NodeControlPanel.php','app/NodeControlService.php','app/NodeControls.php','app/Overview.php','app/Station.php','app/Terminal.php','app/Weather.php','app/WireGuard.php','app/WireGuardPanel.php','app/core.php','app/layout.php','app/login.php','app/settings.php','assets/node-control.js','assets/nodemin.css','assets/nodemin.js','assets/overview.js','assets/radio-audio-worklet.js','assets/recorder.js','assets/system-status.js','assets/web-radio.js','assets/wireguard.js','index.php','node-control.php','system-login-history.php','system-manager.php','system-status.php'];
    const LSNODES_FILES = ['announcement-manager.php','app/AccountService.php','app/Admin.php','app/AdminPanel.php','app/Announcements.php','app/Asl.php','app/Auth.php','app/Connections.php','app/LsNodes.php','app/Manager.php','app/NodeControlPanel.php','app/NodeControlService.php','app/NodeControls.php','app/Overview.php','app/Station.php','app/Terminal.php','app/Weather.php','app/WireGuard.php','app/WireGuardPanel.php','app/core.php','app/layout.php','app/login.php','app/settings.php','assets/lsnodes.js','assets/node-control.js','assets/nodemin.css','assets/nodemin.js','assets/overview.js','assets/radio-audio-worklet.js','assets/recorder.js','assets/system-status.js','assets/web-radio.js','assets/wireguard.js','index.php','node-control.php','system-login-history.php','system-manager.php','system-status.php'];
    const TERMINAL_FILES = ['announcement-manager.php','app/AccountService.php','app/Admin.php','app/AdminPanel.php','app/Announcements.php','app/Asl.php','app/Auth.php','app/Connections.php','app/LsNodes.php','app/Manager.php','app/NodeControlPanel.php','app/NodeControlService.php','app/NodeControls.php','app/Overview.php','app/Station.php','app/Terminal.php','app/Weather.php','app/WireGuard.php','app/WireGuardPanel.php','app/core.php','app/layout.php','app/login.php','app/settings.php','assets/lsnodes.js','assets/node-control.js','assets/nodemin.css','assets/nodemin.js','assets/overview.js','assets/radio-audio-worklet.js','assets/recorder.js','assets/system-status.js','assets/terminal-style.js','assets/terminal.js','assets/vendor/xterm-LICENSE.txt','assets/vendor/xterm-addon-fit-LICENSE.txt','assets/vendor/xterm-addon-fit.js','assets/vendor/xterm.css','assets/vendor/xterm.js','assets/web-radio.js','assets/wireguard.js','index.php','node-control.php','system-login-history.php','system-manager.php','system-status.php'];
    // W5UOK edit 2026-12-29: split manager landing and firewall pages, preserving prior managed-file upgrades.
    const SYSTEM_PAGES_FILES = ['announcement-manager.php','app/AccountService.php','app/Admin.php','app/AdminPanel.php','app/Announcements.php','app/Asl.php','app/Auth.php','app/Connections.php','app/LsNodes.php','app/Manager.php','app/NodeControlPanel.php','app/NodeControlService.php','app/NodeControls.php','app/Overview.php','app/Station.php','app/Terminal.php','app/Weather.php','app/WireGuard.php','app/WireGuardPanel.php','app/core.php','app/layout.php','app/login.php','app/settings.php','assets/lsnodes.js','assets/node-control.js','assets/nodemin.css','assets/nodemin.js','assets/overview.js','assets/radio-audio-worklet.js','assets/recorder.js','assets/system-status.js','assets/terminal-style.js','assets/terminal.js','assets/vendor/xterm-LICENSE.txt','assets/vendor/xterm-addon-fit-LICENSE.txt','assets/vendor/xterm-addon-fit.js','assets/vendor/xterm.css','assets/vendor/xterm.js','assets/web-radio.js','assets/wireguard.js','index.php','node-control.php','system-firewall.php','system-login-history.php','system-manager.php','system-status.php'];
    // W5UOK edit 2026-12-29: shared announcement WAV recorder and device controls.
    const VOICE_RECORDER_FILES = ['announcement-manager.php','app/AccountService.php','app/Admin.php','app/AdminPanel.php','app/Announcements.php','app/Asl.php','app/Auth.php','app/Connections.php','app/LsNodes.php','app/Manager.php','app/NodeControlPanel.php','app/NodeControlService.php','app/NodeControls.php','app/Overview.php','app/Station.php','app/Terminal.php','app/VoiceRecorder.php','app/Weather.php','app/WireGuard.php','app/WireGuardPanel.php','app/core.php','app/layout.php','app/login.php','app/settings.php','assets/announcement-recorder.js','assets/lsnodes.js','assets/node-control.js','assets/nodemin.css','assets/nodemin.js','assets/overview.js','assets/radio-audio-worklet.js','assets/recorder.js','assets/system-status.js','assets/terminal-style.js','assets/terminal.js','assets/vendor/xterm-LICENSE.txt','assets/vendor/xterm-addon-fit-LICENSE.txt','assets/vendor/xterm-addon-fit.js','assets/vendor/xterm.css','assets/vendor/xterm.js','assets/web-radio.js','assets/wireguard.js','index.php','node-control.php','system-firewall.php','system-login-history.php','system-manager.php','system-status.php'];
    // W5UOK edit 2026-12-29: native allowlisted file editor and upload interface.
    const FILE_EDITOR_FILES = ['announcement-manager.php','app/AccountService.php','app/Admin.php','app/AdminPanel.php','app/Announcements.php','app/Asl.php','app/Auth.php','app/Connections.php','app/FileEditor.php','app/LsNodes.php','app/Manager.php','app/NodeControlPanel.php','app/NodeControlService.php','app/NodeControls.php','app/Overview.php','app/Station.php','app/Terminal.php','app/VoiceRecorder.php','app/Weather.php','app/WireGuard.php','app/WireGuardPanel.php','app/core.php','app/layout.php','app/login.php','app/settings.php','assets/announcement-recorder.js','assets/file-editor.js','assets/lsnodes.js','assets/node-control.js','assets/nodemin.css','assets/nodemin.js','assets/overview.js','assets/radio-audio-worklet.js','assets/recorder.js','assets/system-status.js','assets/terminal-style.js','assets/terminal.js','assets/vendor/xterm-LICENSE.txt','assets/vendor/xterm-addon-fit-LICENSE.txt','assets/vendor/xterm-addon-fit.js','assets/vendor/xterm.css','assets/vendor/xterm.js','assets/web-radio.js','assets/wireguard.js','file-editor.php','index.php','node-control.php','system-firewall.php','system-login-history.php','system-manager.php','system-status.php'];
    // W5UOK edit 2026-12-29: native Asterisk page and service bridge.
    const ASTERISK_FILES = ['announcement-manager.php','app/AccountService.php','app/Admin.php','app/AdminPanel.php','app/Announcements.php','app/Asl.php','app/AsteriskPanel.php','app/Auth.php','app/Connections.php','app/FileEditor.php','app/LsNodes.php','app/Manager.php','app/NodeControlPanel.php','app/NodeControlService.php','app/NodeControls.php','app/Overview.php','app/Station.php','app/Terminal.php','app/VoiceRecorder.php','app/Weather.php','app/WireGuard.php','app/WireGuardPanel.php','app/core.php','app/layout.php','app/login.php','app/settings.php','assets/announcement-recorder.js','assets/asterisk.js','assets/file-editor.js','assets/lsnodes.js','assets/node-control.js','assets/nodemin.css','assets/nodemin.js','assets/overview.js','assets/radio-audio-worklet.js','assets/recorder.js','assets/system-status.js','assets/terminal-style.js','assets/terminal.js','assets/vendor/xterm-LICENSE.txt','assets/vendor/xterm-addon-fit-LICENSE.txt','assets/vendor/xterm-addon-fit.js','assets/vendor/xterm.css','assets/vendor/xterm.js','assets/web-radio.js','assets/wireguard.js','asterisk.php','file-editor.php','index.php','node-control.php','system-firewall.php','system-login-history.php','system-manager.php','system-status.php'];
    // W5UOK edit 2026-12-29: bundled searchable Help and references.
    const HELP_FILES = ['announcement-manager.php','app/AccountService.php','app/Admin.php','app/AdminPanel.php','app/Announcements.php','app/Asl.php','app/AsteriskPanel.php','app/Auth.php','app/Connections.php','app/FileEditor.php','app/HelpData.php','app/HelpPanel.php','app/LsNodes.php','app/Manager.php','app/NodeControlPanel.php','app/NodeControlService.php','app/NodeControls.php','app/Overview.php','app/Station.php','app/Terminal.php','app/VoiceRecorder.php','app/Weather.php','app/WireGuard.php','app/WireGuardPanel.php','app/core.php','app/layout.php','app/login.php','app/settings.php','assets/announcement-recorder.js','assets/asterisk.js','assets/file-editor.js','assets/help.js','assets/lsnodes.js','assets/node-control.js','assets/nodemin.css','assets/nodemin.js','assets/overview.js','assets/radio-audio-worklet.js','assets/recorder.js','assets/system-status.js','assets/terminal-style.js','assets/terminal.js','assets/vendor/xterm-LICENSE.txt','assets/vendor/xterm-addon-fit-LICENSE.txt','assets/vendor/xterm-addon-fit.js','assets/vendor/xterm.css','assets/vendor/xterm.js','assets/web-radio.js','assets/wireguard.js','asterisk.php','file-editor.php','index.php','node-control.php','system-firewall.php','system-login-history.php','system-manager.php','system-status.php'];
    // W5UOK edit 2026-12-29: native NetworkManager Wi-Fi settings and ASL3 fallback information.
    const NETWORK_FILES = ['announcement-manager.php','app/AccountService.php','app/Admin.php','app/AdminPanel.php','app/Announcements.php','app/Asl.php','app/AsteriskPanel.php','app/Auth.php','app/Connections.php','app/FileEditor.php','app/HelpData.php','app/HelpPanel.php','app/LsNodes.php','app/Manager.php','app/Network.php','app/NetworkPanel.php','app/NodeControlPanel.php','app/NodeControlService.php','app/NodeControls.php','app/Overview.php','app/Station.php','app/Terminal.php','app/VoiceRecorder.php','app/Weather.php','app/WireGuard.php','app/WireGuardPanel.php','app/core.php','app/layout.php','app/login.php','app/settings.php','assets/announcement-recorder.js','assets/asterisk.js','assets/file-editor.js','assets/help.js','assets/lsnodes.js','assets/network.js','assets/node-control.js','assets/nodemin.css','assets/nodemin.js','assets/overview.js','assets/radio-audio-worklet.js','assets/recorder.js','assets/system-status.js','assets/terminal-style.js','assets/terminal.js','assets/vendor/xterm-LICENSE.txt','assets/vendor/xterm-addon-fit-LICENSE.txt','assets/vendor/xterm-addon-fit.js','assets/vendor/xterm.css','assets/vendor/xterm.js','assets/web-radio.js','assets/wireguard.js','asterisk.php','file-editor.php','index.php','node-control.php','system-firewall.php','system-login-history.php','system-manager.php','system-status.php'];
    // W5UOK edit 2026-12-29: shared centered authorization for protected form submissions.
    const AUTHORIZATION_FILES = ['announcement-manager.php','app/AccountService.php','app/Admin.php','app/AdminPanel.php','app/Announcements.php','app/Asl.php','app/AsteriskPanel.php','app/Auth.php','app/Connections.php','app/FileEditor.php','app/HelpData.php','app/HelpPanel.php','app/LsNodes.php','app/Manager.php','app/Network.php','app/NetworkPanel.php','app/NodeControlPanel.php','app/NodeControlService.php','app/NodeControls.php','app/Overview.php','app/Station.php','app/Terminal.php','app/VoiceRecorder.php','app/Weather.php','app/WireGuard.php','app/WireGuardPanel.php','app/core.php','app/layout.php','app/login.php','app/settings.php','assets/announcement-recorder.js','assets/asterisk.js','assets/authorization.js','assets/file-editor.js','assets/help.js','assets/lsnodes.js','assets/network.js','assets/node-control.js','assets/nodemin.css','assets/nodemin.js','assets/overview.js','assets/radio-audio-worklet.js','assets/recorder.js','assets/system-status.js','assets/terminal-style.js','assets/terminal.js','assets/vendor/xterm-LICENSE.txt','assets/vendor/xterm-addon-fit-LICENSE.txt','assets/vendor/xterm-addon-fit.js','assets/vendor/xterm.css','assets/vendor/xterm.js','assets/web-radio.js','assets/wireguard.js','asterisk.php','file-editor.php','index.php','node-control.php','system-firewall.php','system-login-history.php','system-manager.php','system-status.php'];
    // W5UOK edit 2026-12-29: optional SkywarnPlus-NG native setup.
    const FILES = ['announcement-manager.php','app/AccountService.php','app/Admin.php','app/AdminPanel.php','app/Announcements.php','app/Asl.php','app/AsteriskPanel.php','app/Auth.php','app/Connections.php','app/FileEditor.php','app/HelpData.php','app/HelpPanel.php','app/LsNodes.php','app/Manager.php','app/Network.php','app/NetworkPanel.php','app/NodeControlPanel.php','app/NodeControlService.php','app/NodeControls.php','app/Overview.php','app/Skywarn.php','app/SkywarnInstall.php','app/SkywarnPanel.php','app/Station.php','app/Terminal.php','app/VoiceRecorder.php','app/Weather.php','app/WireGuard.php','app/WireGuardPanel.php','app/core.php','app/layout.php','app/login.php','app/settings.php','app/skywarn-install.sh','app/skywarn-packages.json','assets/announcement-recorder.js','assets/asterisk.js','assets/authorization.js','assets/file-editor.js','assets/help.js','assets/lsnodes.js','assets/network.js','assets/node-control.js','assets/nodemin.css','assets/nodemin.js','assets/overview.js','assets/radio-audio-worklet.js','assets/recorder.js','assets/skywarn.js','assets/system-status.js','assets/terminal-style.js','assets/terminal.js','assets/vendor/xterm-LICENSE.txt','assets/vendor/xterm-addon-fit-LICENSE.txt','assets/vendor/xterm-addon-fit.js','assets/vendor/xterm.css','assets/vendor/xterm.js','assets/web-radio.js','assets/wireguard.js','asterisk.php','file-editor.php','index.php','node-control.php','system-firewall.php','system-login-history.php','system-manager.php','system-status.php'];
    public string $documentRoot; public string $target; public string $state; public string $record; public string $backups;
    public function __construct(public string $package, string $prefix = '') {
        $prefix = rtrim(str_replace('\\','/',$prefix), '/');
        $this->documentRoot = $prefix . '/var/www/html'; $this->target = $this->documentRoot . '/nodemin';
        $this->state = $prefix . '/var/lib/nodemin/install'; $this->record = $this->state . '/install.json';
        $this->backups = $prefix . '/var/backups/nodemin';
    }
    public static function need(bool $ok,string $message): void { if (!$ok) throw new \RuntimeException($message); }
    public static function read(string $path): string { $raw=file_get_contents($path);self::need($raw!==false,'Cannot read '.$path);return $raw; }
    public static function regularPath(string $path): void {
        self::need(!is_link($path),'Refusing symlink: '.$path);
        $parent=dirname($path);
        while($parent!==dirname($parent)){self::need(!is_link($parent),'Refusing symlink parent: '.$parent);$parent=dirname($parent);}
    }
    public static function directory(string $path,int $mode): void {
        self::regularPath($path);
        if (!is_dir($path)) self::need(mkdir($path,$mode,true),'Cannot create '.$path);
        self::need(chmod($path,$mode),'Cannot set directory mode.');
        if(PHP_OS_FAMILY!=='Windows')self::need(chown($path,0)&&chgrp($path,0),'Cannot protect directory ownership.');
    }
    public static function put(string $path,string $data,int $mode=0644,int $gid=0): void {
        self::regularPath($path);self::need(is_dir(dirname($path)),'Missing destination directory.');
        $temporary=tempnam(dirname($path),'.nodemin-');self::need($temporary!==false,'Cannot create temporary file.');
        try {
            $f=fopen($temporary,'wb');self::need($f!==false,'Cannot open temporary file.');
            try {self::need(fwrite($f,$data)===strlen($data),'Incomplete write.');fflush($f);if(function_exists('fsync'))fsync($f);}finally{fclose($f);}
            self::need(chmod($temporary,$mode),'Cannot set file mode.');
            if(PHP_OS_FAMILY!=='Windows')self::need(chown($temporary,0)&&chgrp($temporary,$gid),'Cannot protect file ownership.');
            if(PHP_OS_FAMILY==='Windows'&&is_file($path))chmod($path,0600);
            self::need(rename($temporary,$path),'Cannot replace '.$path);
        }finally{if(is_file($temporary))unlink($temporary);}
    }
    public static function remove(string $path): void { self::regularPath($path);if(file_exists($path)){if(PHP_OS_FAMILY==='Windows')chmod($path,0600);self::need(unlink($path),'Cannot remove '.$path);} }
    public static function encode(array $data): string {return json_encode($data,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR)."\n";}
    public function installed(): ?array {
        self::regularPath($this->record);if(!is_file($this->record))return null;
        $record=json_decode(self::read($this->record),true,64,JSON_THROW_ON_ERROR);
        self::need(is_array($record)&&($record['schema']??null)===1&&($record['target']??'')===$this->target,'Unexpected NodeMin installation record.');
        $keys=array_keys($record['files']??[]);sort($keys);self::need($keys===self::FILES||$keys===self::LEGACY_FILES||$keys===self::MANAGER_FILES||$keys===self::ANNOUNCEMENT_FILES||$keys===self::SETTINGS_FILES||$keys===self::CONTROL_FILES||$keys===self::WIREGUARD_FILES||$keys===self::STATION_FILES||$keys===self::RADIO_FILES||$keys===self::LSNODES_FILES||$keys===self::TERMINAL_FILES||$keys===self::SYSTEM_PAGES_FILES||$keys===self::VOICE_RECORDER_FILES||$keys===self::FILE_EDITOR_FILES||$keys===self::ASTERISK_FILES||$keys===self::HELP_FILES||$keys===self::NETWORK_FILES||$keys===self::AUTHORIZATION_FILES,'Unexpected managed file list.');
        foreach($record['files']as$hash)self::need(is_string($hash)&&preg_match('/^[a-f0-9]{64}$/D',$hash)===1,'Invalid installed checksum.');
        return $record;
    }
    public function checks(bool $uninstall=false): array {
        self::regularPath($this->documentRoot);self::need(is_dir($this->documentRoot),'The Debian web directory /var/www/html is required.');
        self::regularPath($this->target);self::need(!file_exists($this->target)||is_dir($this->target),'NodeMin destination must be a directory.');
        $record=$this->installed();
        if($uninstall){self::need($record!==null,'NodeMin has no installation record.');return $record;}
        if(!$record&&is_dir($this->target))self::need(count(array_diff(scandir($this->target),['.','..']))===0,'Unmanaged NodeMin folder exists; it will not be overwritten.');
        $manifest=json_decode(self::read($this->package.'/MANIFEST.json'),true,64,JSON_THROW_ON_ERROR);$keys=array_keys($manifest);sort($keys);
        self::need($keys===self::FILES,'Unexpected package manifest.');
        foreach(self::FILES as$name){$path=$this->package.'/web/'.$name;self::need(is_file($path)&&is_string($manifest[$name])&&hash_equals($manifest[$name],hash_file('sha256',$path)),'Package checksum failed: '.$name);if($record&&!array_key_exists($name,$record['files']))self::need(!file_exists($this->target.'/'.$name),'Unmanaged new destination exists: '.$name);}
        return $record??[];
    }
    public function validateInstalled(array $record,bool $replace=false): void {
        foreach($record['files']??[]as$name=>$hash){$path=$this->target.'/'.$name;self::regularPath($path);
            self::need(is_file($path),'Managed NodeMin file missing: '.$name);
            self::need($replace||hash_equals($hash,hash_file('sha256',$path)),'NodeMin file changed: '.$name.'. Back it up and review before using the replacement/force option.');
        }
    }
    public function locked(callable $body): mixed {
        self::directory($this->state,0700);self::regularPath($this->state.'/lock');
        $lock=fopen($this->state.'/lock','c');self::need($lock!==false&&flock($lock,LOCK_EX|LOCK_NB),'Another NodeMin operation is running.');
        try{return $body();}finally{flock($lock,LOCK_UN);fclose($lock);}
    }
    public function transaction(array $plan,?array $record): string {
        self::directory($this->backups,0700);$backup=$this->backups.'/'.gmdate('Ymd-His').'-'.bin2hex(random_bytes(4));self::directory($backup,0700);
        $before=[];$written=[];$oldRecord=is_file($this->record)?self::read($this->record):null;
        foreach($plan as$name=>$data){$path=$this->target.'/'.$name;self::regularPath($path);$before[$name]=is_file($path)?['data'=>self::read($path),'mode'=>fileperms($path)&0777]:null;if($before[$name]!==null)self::put($backup.'/'.str_replace('/','__',$name),$before[$name]['data'],0600);}
        if($oldRecord!==null)self::put($backup.'/install.json',$oldRecord,0600);
        try {
            foreach($plan as$name=>$data){$path=$this->target.'/'.$name;if($data===null)self::remove($path);else self::put($path,$data);$written[]=$name;}
            if($record===null)self::remove($this->record);else self::put($this->record,self::encode($record),0600);
        }catch(\Throwable $error){$failures=[];foreach(array_reverse($written)as$name)try{$old=$before[$name];if($old===null)self::remove($this->target.'/'.$name);else self::put($this->target.'/'.$name,$old['data'],$old['mode']);}catch(\Throwable $recovery){$failures[]=$recovery->getMessage();}
            try{if($oldRecord===null)self::remove($this->record);else self::put($this->record,$oldRecord,0600);}catch(\Throwable $recovery){$failures[]=$recovery->getMessage();}
            throw new \RuntimeException($error->getMessage().($failures?' Recovery needs attention: '.implode('; ',$failures):' Earlier files restored.').' Backup: '.$backup);
        }
        return $backup;
    }
    public function install(bool $check=false,bool $replace=false): void {
        $old=$this->checks();
        // Settings are the supported local customization and are kept on upgrades.
        $review=$old;if(isset($review['files']))unset($review['files']['app/settings.php']);
        $this->validateInstalled($review,$replace);
        if($check){echo "NodeMin package and target checks passed. No files changed. Supermon is not required.\n";return;}
        $this->locked(function()use($replace){
            $old=$this->checks();$review=$old;if(isset($review['files']))unset($review['files']['app/settings.php']);$this->validateInstalled($review,$replace);
            foreach([$this->target,$this->target.'/app',$this->target.'/assets',$this->target.'/assets/vendor']as$dir)self::directory($dir,0755);
            $plan=[];$hashes=[];foreach(self::FILES as$name){$data=$old&&$name==='app/settings.php'?self::read($this->target.'/'.$name):self::read($this->package.'/web/'.$name);$plan[$name]=$data;$hashes[$name]=hash('sha256',$data);}
            $record=['schema'=>1,'version'=>'0.1.0','target'=>$this->target,'installed_utc'=>gmdate('c'),'files'=>$hashes];
            $backup=$this->transaction($plan,$record);
            echo "NodeMin installed: /nodemin/\nOpen its trusted HTTPS address and sign in with your NodeMin account.\nASL3 monitoring needs a configured local AMI account. Live radio audio requires the optional IAX2 bridge.\nPrivate backup: $backup\nUninstall: sudo php install.php --uninstall\n";
        });
    }
    public function uninstall(bool $force=false): void {
        $record=$this->checks(true);$this->validateInstalled($record,$force);
        $this->locked(function()use($force){$record=$this->checks(true);$this->validateInstalled($record,$force);
            $plan=array_fill_keys(array_keys($record['files']),null);$backup=$this->transaction($plan,null);
            // Remove only the known, empty add-on directories. Unknown files stay put.
            foreach([$this->target.'/assets/vendor',$this->target.'/assets',$this->target.'/app',$this->target]as$dir)if(is_dir($dir)&&!is_link($dir))@rmdir($dir);
            echo "NodeMin website removed. Private accounts/configuration retained for recovery.\nPrivate backup: $backup\n";
        });
    }
}
