<?php
// W5UOK edit 2026-12-29: NodeMin authorization/CSRF bridge to installed Announcement Manager.
declare(strict_types=1);
if (!defined('NODEMIN')) { http_response_code(404); exit; }
require_once __DIR__.'/core.php';
require_once __DIR__.'/Auth.php';

final class NmAnnouncements {
    const DIRECTORY='/usr/local/share/announcement-manager';
    const READERS=['list_mp3','list_ul','list_nodes','list_cron','list_announcements'];
    const WRITERS=['piper_generate','upload_mp3','announcement','run_announcement','globalplay','delete_announcement','toggle_cron','delete_file','update_announcement'];
    public static function allowed(array $config,string $username): bool {
        $users=$config['announcement_manager_users']??[];
        return is_array($users)&&in_array($username,$users,true);
    }
    public static function action(mixed $value,string $method): string {
        if(!is_string($value)||!in_array($value,array_merge(['','jquery'],self::READERS,self::WRITERS),true))throw new InvalidArgumentException('Unknown announcement operation.');
        $expected=in_array($value,self::WRITERS,true)?'POST':'GET';
        if($method!==$expected)throw new LogicException('Use '.$expected.' for this operation.');
        return $value;
    }
    public static function jquery(): ?string {
        $path='/usr/share/javascript/jquery/jquery.min.js';
        return is_file($path)&&is_readable($path)&&filesize($path)<=262144?$path:null;
    }
    public static function panel(string $nonce): string {
        $path=self::DIRECTORY.'/announcement.inc';
        if(!is_file($path)||!is_readable($path)||filesize($path)>262144)throw new RuntimeException('Install Announcement Manager first.');
        ob_start();try{require $path;$html=ob_get_contents();}finally{ob_end_clean();}
        foreach(array_merge(self::READERS,self::WRITERS)as$name)$html=str_replace('/announcement-manager/'.$name.'.php','announcement-manager.php?action='.$name,$html);
        // Unknown backend URLs are refused rather than falling back to another application's session.
        if(str_contains($html,'/announcement-manager/'))throw new RuntimeException('Announcement Manager has an unrecognized operation; review this version before connecting it.');
        return preg_replace('/<script\s*>/i','<script nonce="'.nm_h($nonce).'">',$html);
    }
}
