<?php
// W5UOK edit 2026-12-29: optional CLI entry point for the packaged NG installer.
declare(strict_types=1);if(PHP_SAPI!=='cli'){http_response_code(404);exit;}require __DIR__.'/web/app/SkywarnInstall.php';
