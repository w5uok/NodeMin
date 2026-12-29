<?php
// W5UOK edit 2026-12-29: regenerate checksums after intentional web source edits.
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
$root = dirname(__DIR__); $files = [];
foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/web', FilesystemIterator::SKIP_DOTS)) as $file) {
    if ($file->isFile()) $files[str_replace('\\', '/', substr($file->getPathname(), strlen($root . '/web/')))] = hash_file('sha256', $file->getPathname());
}
ksort($files);
file_put_contents($root . '/MANIFEST.json', json_encode($files, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . "\n");
echo count($files) . " web asset checksums written.\n";
