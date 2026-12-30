<?php
// W5UOK edit 2026-12-30: shared two-hour login inactivity policy for PHP pages and native service authentication.
declare(strict_types=1);if(PHP_SAPI!=='cli'&&!defined('NODEMIN')){http_response_code(404);exit;}
final class NmSessionPolicy {public const IDLE_SECONDS=7200;}
