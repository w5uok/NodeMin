<?php
// W5UOK edit 2026-12-30: one-shot expiration of NodeMin's staging directory only, never /mp3.
declare(strict_types=1);if(PHP_SAPI!=='cli'){http_response_code(404);exit;}if(!function_exists('posix_geteuid')||!in_array(posix_geteuid(),[0,posix_getpwnam('www-data')['uid']],true))exit(1);require __DIR__.'/Recordings.php';
try{echo json_encode((new NmRecordings('/var/lib/nodemin/web/recordings'))->cleanup(),JSON_THROW_ON_ERROR)."\n";}catch(Throwable $e){fwrite(STDERR,$e->getMessage()."\n");exit(1);}
