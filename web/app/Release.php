<?php
// W5UOK edit 2026-12-30: shared beta version for website, installer and station backups.
declare(strict_types=1);
if(!defined('NODEMIN')&&PHP_SAPI!=='cli'){http_response_code(404);exit;}
final class NmRelease {
    public const VERSION='0.2.0-beta.4';
    public const CHANNEL='beta';
}
