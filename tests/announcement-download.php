<?php
// W5UOK edit 2026-12-30: bounded WAV download fixtures; no TTS, playback, or live node access.
declare(strict_types=1);define('NODEMIN',true);require dirname(__DIR__).'/web/app/Announcements.php';
function wavYes(bool $v):void{if(!$v)throw new RuntimeException('Download check failed.');}function wavNo(callable $f):void{try{$f();}catch(InvalidArgumentException){return;}throw new RuntimeException('Expected refusal.');}
$dir=sys_get_temp_dir().'/nm-wav-'.bin2hex(random_bytes(6));mkdir($dir,0700);$bytes='RIFF'.pack('V',38).'WAVEfmt '.pack('VvvVVvv',16,1,1,8000,16000,2,16).'data'.pack('V',2)."\0\0";file_put_contents($dir.'/Test_1.wav',$bytes);
try{$d=NmAnnouncements::downloadWav('Test_1.wav',$dir);wavYes($d['name']==='Test_1.wav'&&$d['size']===strlen($bytes)&&stream_get_contents($d['stream'])===$bytes);fclose($d['stream']);echo "PASS WAV bytes and safe download name are preserved without conversion\n";
foreach(['../Test_1.wav','/etc/passwd','test.php',"test.wav\r\nHeader: bad",[],null]as$n)wavNo(fn()=>NmAnnouncements::downloadWav($n,$dir));echo "PASS traversal, header injection, non-generated basenames and invalid input are rejected\n";
file_put_contents($dir.'/wrong.wav',str_repeat('x',44));wavNo(fn()=>NmAnnouncements::downloadWav('wrong.wav',$dir));wavNo(fn()=>NmAnnouncements::downloadWav('missing.wav',$dir));echo "PASS missing files and disguised non-WAV content are refused\n";
$f=fopen($dir.'/large.wav','wb');ftruncate($f,NmAnnouncements::WAV_LIMIT+1);fclose($f);wavNo(fn()=>NmAnnouncements::downloadWav('large.wav',$dir));echo "PASS oversized files are refused before streaming\n";
if(@symlink($dir.'/Test_1.wav',$dir.'/linked.wav')){wavNo(fn()=>NmAnnouncements::downloadWav('linked.wav',$dir));echo "PASS symlink downloads are refused\n";}
file_put_contents($dir.'/Uploaded.note.WAV',$bytes);$library=NmAnnouncements::wavLibrary($dir);wavYes(array_column($library['files'],'name')===['Test_1.wav','Uploaded.note.WAV']);wavYes(!str_contains(json_encode($library),$dir));echo "PASS library includes generated and uploaded WAVs while excluding invalid, linked and oversized files\n";
wavYes(NmAnnouncements::action('download_wav','GET')==='download_wav');try{NmAnnouncements::action('download_wav','POST');throw new RuntimeException('Wrong method allowed');}catch(LogicException){}echo "PASS download is a read-only GET operation\n";
}finally{foreach(['Test_1.wav','Uploaded.note.WAV','wrong.wav','large.wav','linked.wav']as$n)if(file_exists($dir.'/'.$n)||is_link($dir.'/'.$n))unlink($dir.'/'.$n);rmdir($dir);}
