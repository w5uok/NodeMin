<?php
// W5UOK edit 2026-12-29: NodeMin authorization/CSRF bridge to installed Announcement Manager.
declare(strict_types=1);
if (!defined('NODEMIN')) { http_response_code(404); exit; }
require_once __DIR__.'/core.php';
require_once __DIR__.'/Auth.php';

final class NmAnnouncements {
    const DIRECTORY='/usr/local/share/announcement-manager';
    const READERS=['list_mp3','list_ul','list_nodes','list_cron','list_announcements','download_wav','saved_wavs'];
    const WAV_LIMIT=33554432;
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
    // W5UOK edit 2026-12-30: stream only an authenticated, bounded WAV basename; never run playback.
    public static function wavName(mixed $filename):string {
        if(!is_string($filename)||!preg_match('/^[A-Za-z0-9_-][A-Za-z0-9_.-]{0,123}\.wav$/iD',$filename)||str_contains($filename,'..'))throw new InvalidArgumentException('Choose a saved WAV filename.');return $filename;
    }
    public static function downloadWav(mixed $filename,string $directory='/mp3'):array {
        $filename=self::wavName($filename);
        $path=$directory.'/'.$filename;$before=@lstat($path);
        if(!$before||is_link($path)||($before['mode']&0170000)!==0100000||$before['size']<44||$before['size']>self::WAV_LIMIT)throw new InvalidArgumentException('That WAV file is unavailable or too large to download.');
        $stream=@fopen($path,'rb');if(!$stream)throw new InvalidArgumentException('That WAV file is not readable.');
        try{$now=fstat($stream);if(!$now||$now['ino']!==$before['ino']||$now['dev']!==$before['dev']||$now['size']!==$before['size'])throw new InvalidArgumentException('The WAV file changed. Try the download again.');$head=fread($stream,12);if(strlen($head)!==12||substr($head,0,4)!=='RIFF'||substr($head,8,4)!=='WAVE')throw new InvalidArgumentException('That file is not a WAV recording.');rewind($stream);return ['stream'=>$stream,'name'=>$filename,'size'=>$now['size']];}catch(Throwable $e){fclose($stream);throw $e;}
    }
    // W5UOK edit 2026-12-30: bounded on-demand library inventory; read headers only, never generate or play audio.
    public static function wavLibrary(string $directory='/mp3'):array {
        if(!is_dir($directory)||!is_readable($directory))throw new RuntimeException('The WAV storage directory is unavailable.');$files=[];$scanned=0;$limited=false;
        foreach(new DirectoryIterator($directory)as$entry){if(++$scanned>2048){$limited=true;break;}if($entry->isDot()||$entry->isLink()||!$entry->isFile())continue;$name=$entry->getFilename();try{$wav=self::downloadWav($name,$directory);}catch(InvalidArgumentException){continue;}
            fclose($wav['stream']);if(count($files)>=256){$limited=true;break;}$files[]=['name'=>$name,'bytes'=>$wav['size']];
        }usort($files,fn($a,$b)=>strnatcasecmp($a['name'],$b['name']));return ['ok'=>true,'files'=>$files,'limited'=>$limited];
    }
    // W5UOK edit 2026-12-29: use installed voices and Piper's WAV output; never invoke radio playback.
    public static function voices(): array {
        $labels=['en_US-amy-low.onnx'=>'Amy (Low, American female)','en_US-lessac-low.onnx'=>'Lessac (Low, American female)','en_US-joe-medium.onnx'=>'Joe (Medium, American male)','en_US-kristin-medium.onnx'=>'Kristin (Medium, American female)','en_US-libritts_r-medium.onnx'=>'LibriTTS (Medium, multi-speaker)','en_US-ryan-low.onnx'=>'Ryan (Low, American male)','en-US-norman-medium.onnx'=>'Norman (Medium, American male)'];
        $voices=[];
        foreach(array_slice(glob('/var/lib/piper-tts/*.onnx')?:[],0,32)as$path){$name=basename($path);if(preg_match('/^[A-Za-z0-9_-]{1,100}\.onnx$/D',$name)&&is_file($path)&&is_readable($path)&&is_readable($path.'.json'))$voices[$name]=['path'=>$path,'label'=>$labels[$name]??substr($name,0,-5)];}
        ksort($voices);return $voices;
    }
    public static function speechRequest(array $request,array $voices): array {
        foreach(['text','filename','voice']as$key)if(isset($request[$key])&&!is_string($request[$key]))throw new InvalidArgumentException('Invalid speech form.');
        $text=trim($request['text']??'');$filename=trim($request['filename']??'');$rawVoice=$request['voice']??'';
        if(strlen($rawVoice)>256)throw new InvalidArgumentException('Invalid voice model.');$voice=basename($rawVoice);
        if($text===''||strlen($text)>2000||str_contains($text,"\0")||preg_match('//u',$text)!==1)throw new InvalidArgumentException('Enter announcement text using at most 2,000 UTF-8 bytes.');
        if(!preg_match('/^[A-Za-z0-9_-]{1,64}$/D',$filename))throw new InvalidArgumentException('Use a filename of 1-64 letters, numbers, hyphens or underscores, without an extension.');
        if(!$voices)throw new InvalidArgumentException('No speech voices are installed on this Pi.');
        if($voice==='')$voice=isset($voices['en_US-amy-low.onnx'])?'en_US-amy-low.onnx':array_key_first($voices);
        if(!isset($voices[$voice])||($rawVoice!==''&&!in_array($rawVoice,[$voice,$voices[$voice]['path']],true)))throw new InvalidArgumentException('That voice is not installed. Refresh the page and select an available voice.');
        return ['text'=>preg_replace('/\s+/u',' ',$text),'filename'=>$filename,'voice'=>$voices[$voice]['path'],'label'=>$voices[$voice]['label']];
    }
    public static function generate(array $request,string $state): string {
        $r=self::speechRequest($request,self::voices());
        if(!is_executable('/usr/bin/piper')||!is_dir('/mp3')||!is_writable('/mp3'))throw new RuntimeException('Piper or its writable /mp3 output directory is unavailable.');
        $destination='/mp3/'.$r['filename'].'.wav';
        if(file_exists($destination)||is_link($destination))throw new InvalidArgumentException('That WAV filename already exists. Choose another name to keep the existing recording.');
        $lock=@fopen($state.'/cache/tts.lock','c');
        if(!$lock)throw new RuntimeException('Speech generation storage is unavailable.');
        chmod($state.'/cache/tts.lock',0600);
        if(!flock($lock,LOCK_EX|LOCK_NB)){fclose($lock);throw new RuntimeException('Another announcement is being generated. Try again when it finishes.');}
        $work='/mp3/.nodemin-tts-'.bin2hex(random_bytes(12));$temporary=$work.'/output.wav';$ready=$work.'/radio.wav';$process=null;$pipes=[];
        try{
            if(!mkdir($work,0700))throw new RuntimeException('Cannot create a private speech workspace.');
            set_time_limit(75);
            $process=proc_open(['/usr/bin/piper','--model',$r['voice'],'--output_file',$temporary],[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes,$work);
            if(!is_resource($process))throw new RuntimeException('Cannot start Piper.');
            $input=$r['text']."\n";if(fwrite($pipes[0],$input)!==strlen($input))throw new RuntimeException('Cannot send the speech text.');fclose($pipes[0]);
            stream_set_blocking($pipes[1],false);stream_set_blocking($pipes[2],false);
            $deadline=microtime(true)+60;$logged=0;$code=-1;
            while(true){
                $logged+=strlen((string)stream_get_contents($pipes[1],65536))+strlen((string)stream_get_contents($pipes[2],65536));
                clearstatcache(true,$temporary);$size=is_file($temporary)?filesize($temporary):0;
                if($logged>131072||$size>8388608)throw new RuntimeException('Speech generation exceeded its output limit. Use shorter text.');
                $status=proc_get_status($process);if(!$status['running']){$code=$status['exitcode'];break;}
                if(microtime(true)>$deadline)throw new RuntimeException('Speech generation timed out. Use shorter text or a smaller voice model.');
                usleep(50000);
            }
            fclose($pipes[1]);fclose($pipes[2]);$closed=proc_close($process);$process=null;
            if(($code>=0?$code:$closed)!==0)throw new RuntimeException('Piper could not generate speech. Check the installed voice model.');
            clearstatcache(true,$temporary);$size=is_file($temporary)?filesize($temporary):0;
            $header=$size>=44?file_get_contents($temporary,false,null,0,12):'';
            if($size<44||$size>8388608||substr($header,0,4)!=='RIFF'||substr($header,8,4)!=='WAVE')throw new RuntimeException('Piper did not produce a valid WAV file.');
            self::convertAudio($temporary,$ready,false);
            if(!chmod($ready,0644)||!@link($ready,$destination))throw new RuntimeException('Cannot save that WAV filename. Choose a new name and try again.');
            return 'Success! Generated '.$r['filename'].'.wav in /mp3/ using '.$r['label'].'.';
        }finally{
            if(is_resource($process)){proc_terminate($process);usleep(100000);$status=proc_get_status($process);if($status['running'])proc_terminate($process,9);}
            foreach($pipes as$pipe)if(is_resource($pipe))fclose($pipe);
            if(is_resource($process))proc_close($process);
            if(is_file($temporary))unlink($temporary);if(is_file($ready))unlink($ready);if(is_dir($work))rmdir($work);
            flock($lock,LOCK_UN);fclose($lock);
        }
    }
    // W5UOK edit 2026-12-29: prepare 8 kHz radio audio and check the node before any playback helper runs.
    public static function playbackRequest(array $request,array $nodes,bool $global=false): array {
        foreach(['file','node','source','scope']as$key)if(isset($request[$key])&&!is_string($request[$key]))throw new InvalidArgumentException('Invalid playback form.');
        $file=trim($request['file']??'');$node=trim($request['node']??'');$source=strtolower(trim($request['source']??($global?'mp3':'ul')));$scope=$global?'global':strtolower(trim($request['scope']??'local'));
        if(!preg_match('/^[A-Za-z0-9_-][A-Za-z0-9_.-]{0,127}$/D',$file)||str_contains($file,'..'))throw new InvalidArgumentException('Select an existing audio file.');
        if(!preg_match('/^[0-9]{1,10}$/D',$node)||!in_array($node,$nodes,true))throw new InvalidArgumentException('Select a configured numeric node for playback.');
        if(!in_array($source,['mp3','ul'],true)||!in_array($scope,['local','global'],true))throw new InvalidArgumentException('Invalid playback mode.');
        $extension=strtolower(pathinfo($file,PATHINFO_EXTENSION));
        if(($source==='mp3'&&!in_array($extension,['wav','mp3'],true))||($source==='ul'&&!in_array($extension,['','ul'],true)))throw new InvalidArgumentException('Select a WAV/MP3 file or an installed UL announcement.');
        return ['file'=>$file,'base'=>pathinfo($file,PATHINFO_FILENAME),'node'=>$node,'source'=>$source,'scope'=>$scope];
    }
    private static function convertAudio(string $input,string $output,bool $raw): void {
        if(!is_executable('/usr/bin/sox'))throw new RuntimeException('SoX is required to prepare radio audio.');
        $args=['/usr/bin/sox',$input,'-r','8000','-c','1'];
        $args=[...$args,...($raw?['-e','mu-law','-t','raw']:['-b','16','-e','signed-integer','-t','wav']),$output];
        $p=proc_open($args,[0=>['file','/dev/null','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes);
        if(!is_resource($p))throw new RuntimeException('Cannot start audio conversion.');
        $code=-1;$done=false;$bytes=0;$closed=-1;
        try{
            stream_set_blocking($pipes[1],false);stream_set_blocking($pipes[2],false);$deadline=microtime(true)+20;
            while(true){$bytes+=strlen((string)stream_get_contents($pipes[1],65536))+strlen((string)stream_get_contents($pipes[2],65536));clearstatcache(true,$output);if($bytes>131072||(is_file($output)&&filesize($output)>8388608))throw new RuntimeException('Converted audio exceeded its size limit.');$status=proc_get_status($p);if(!$status['running']){$code=$status['exitcode'];$done=true;break;}if(microtime(true)>$deadline)throw new RuntimeException('Audio conversion timed out.');usleep(25000);}
        }finally{
            if(!$done){proc_terminate($p);usleep(100000);$status=proc_get_status($p);if($status['running'])proc_terminate($p,9);}
            foreach($pipes as$pipe)if(is_resource($pipe))fclose($pipe);$closed=proc_close($p);
        }
        clearstatcache(true,$output);$size=is_file($output)?filesize($output):0;
        if(($code>=0?$code:$closed)!==0||$size<=0||$size>8388608)throw new RuntimeException('Cannot convert this recording into the radio audio format.');
        if(!$raw){$head=file_get_contents($output,false,null,0,44);$format=strlen($head)>=44?unpack('vformat/vchannels/Vrate/Vbyterate/vblock/vbits',substr($head,20,16)):[];if(substr($head,0,4)!=='RIFF'||substr($head,8,4)!=='WAVE'||($format['format']??0)!==1||($format['channels']??0)!==1||($format['rate']??0)!==8000||($format['bits']??0)!==16)throw new RuntimeException('Converted WAV is not mono 8 kHz PCM.');}
    }
    public static function preparePlayback(array $request,string $state,bool $global=false): string {
        $nodes=[];foreach(array_slice(preg_split('/\r?\n/',nm_read('/etc/asterisk/local/announcement-nodes.conf',16384)),0,128)as$line){$line=trim($line);if(preg_match('/^[0-9]{1,10}$/D',$line))$nodes[]=$line;}
        $r=self::playbackRequest($request,$nodes,$global);
        if($r['source']==='ul'){$path='/usr/local/share/asterisk/sounds/announcements/'.$r['base'].'.ul';if(is_link($path)||!is_file($path)||!is_readable($path)||filesize($path)===0)throw new InvalidArgumentException('That installed announcement file is missing or unreadable.');return $path;}
        // A dedicated basename prevents Asterisk preferring an incompatible WAV beside the UL file.
        $input='/mp3/'.$r['file'];$output='/mp3/.nodemin-radio-'.hash('sha256',$input).'.ul';
        if(is_link($input)||!is_file($input)||!is_readable($input)||filesize($input)<=0||filesize($input)>33554432)throw new InvalidArgumentException('That audio file is missing, unreadable or too large.');
        if(is_link($output))throw new RuntimeException('Refusing a linked radio audio file.');
        $record=$state.'/cache/radio-'.hash('sha256',$input).'.json';$lock=@fopen($state.'/cache/radio-conversion.lock','c');if(!$lock)throw new RuntimeException('Radio conversion storage is unavailable.');chmod($state.'/cache/radio-conversion.lock',0600);
        if(!flock($lock,LOCK_EX|LOCK_NB)){fclose($lock);throw new RuntimeException('Another recording is being prepared. Try again shortly.');}
        $temporary=null;
        try{
            $hash=hash_file('sha256',$input);$old=json_decode(nm_read($record,4096),true);
            if(is_array($old)&&($old['input']??'')===$hash&&is_file($output)&&($old['output']??'')===hash_file('sha256',$output)){if(!chmod($output,0644))throw new RuntimeException('Asterisk cannot read the radio audio file.');return $output;}
            $temporary=tempnam('/mp3','.nodemin-radio-');if($temporary===false)throw new RuntimeException('Cannot create radio audio workspace.');
            self::convertAudio($input,$temporary,true);
            if(!hash_equals($hash,hash_file('sha256',$input)))throw new RuntimeException('The source recording changed. Retry playback.');
            $converted=hash_file('sha256',$temporary);
            if(is_file($output)){
                $existing=hash_file('sha256',$output);
                if(!hash_equals($existing,$converted)&&(!is_array($old)||($old['output']??'')!==$existing))throw new RuntimeException('A different UL file already uses this name. Choose another source filename to preserve it.');
                if(!chmod($temporary,0644)||!rename($temporary,$output))throw new RuntimeException('Cannot update the prepared radio audio.');$temporary=null;
            }else{if(!chmod($temporary,0644)||!link($temporary,$output))throw new RuntimeException('Cannot save prepared radio audio.');}
            $data=json_encode(['input'=>$hash,'output'=>$converted,'rate'=>8000,'encoding'=>'mu-law'],JSON_THROW_ON_ERROR);$meta=tempnam($state.'/cache','.radio-');if($meta===false)throw new RuntimeException('Cannot save radio audio metadata.');try{chmod($meta,0600);if(file_put_contents($meta,$data)!==strlen($data)||!rename($meta,$record))throw new RuntimeException('Cannot save radio audio metadata.');}finally{if(is_file($meta))unlink($meta);}
            return $output;
        }finally{if($temporary!==null&&is_file($temporary))unlink($temporary);flock($lock,LOCK_UN);fclose($lock);}
    }
    public static function requestPlayback(array $request,string $state,bool $forceGlobal=false): string {
        $prepared=self::preparePlayback($request,$state,$forceGlobal);
        $node=trim($request['node']);$global=$forceGlobal||strtolower(trim($request['scope']??'local'))==='global';
        $helper=$global?'/etc/asterisk/local/playglobal.sh':'/etc/asterisk/local/playaudio.sh';
        if(!is_executable($helper))throw new RuntimeException('The announcement playback helper is unavailable.');
        $p=proc_open(['/usr/bin/sudo','-n',$helper,$node,substr($prepared,0,-3)],[0=>['file','/dev/null','r'],1=>['pipe','w'],2=>['redirect',1]],$pipes);
        if(!is_resource($p))throw new RuntimeException('Cannot send the playback request.');
        $code=-1;$out='';$done=false;
        try{stream_set_blocking($pipes[1],false);$deadline=microtime(true)+15;while(true){$out.=(string)stream_get_contents($pipes[1],16384);if(strlen($out)>32768)throw new RuntimeException('Playback helper response exceeded its limit.');$status=proc_get_status($p);if(!$status['running']){if($status['exitcode']>=0)$code=$status['exitcode'];if(feof($pipes[1])){$done=true;break;}}if(microtime(true)>$deadline)throw new RuntimeException('Playback request timed out. Check the node before retrying.');usleep(25000);}}
        finally{if(!$done)proc_terminate($p);fclose($pipes[1]);$closed=proc_close($p);}
        if(($code>=0?$code:$closed)!==0||preg_match('/no such command|usage:|not listed|not found|unable|failed|error/i',$out))throw new RuntimeException('Playback request failed. '.nm_limit(trim($out),400));
        return $global?'Global playback requested on node '.$node.' and its connected nodes.':'Local radio playback requested on node '.$node.'.';
    }
    public static function panel(string $nonce): string {
        $path=self::DIRECTORY.'/announcement.inc';
        if(!is_file($path)||!is_readable($path)||filesize($path)>262144)throw new RuntimeException('Install Announcement Manager first.');
        ob_start();try{require $path;$html=ob_get_contents();}finally{ob_end_clean();}
        // W5UOK edit 2026-12-29: clearer speech-section heading; backend action IDs remain unchanged.
        $html=str_replace('Generate Announcement with ASL-TTS','Generate Text to Speech with ASL-TTS',$html);
        // W5UOK edit 2026-12-30: keep the download visible beside Generate, disabled until a WAV is ready.
        $html=preg_replace('/(<button\b[^>]*\bid="generate_tts"[^>]*>.*?<\/button>)/is','<div class="tts-generation-actions">$1<a id="tts-download" class="button primary" role="button" aria-disabled="true" tabindex="-1" style="opacity:.55">Download file</a></div>',$html,1,$downloads);
        if($downloads!==1)throw new RuntimeException('The speech status layout has changed. Review this Announcement Manager version.');
        $html=preg_replace('/(<div\b[^>]*\bid="tts_status"[^>]*>.*?<\/div>)/is','$1<p id="tts-download-note" class="caption">Generate a WAV file first. Download file copies the WAV from the Pi to your PC; it does not play or transmit audio.</p>',$html,1);
        $html=preg_replace('/(<p\b[^>]*\bid="tts-download-note"[^>]*>.*?<\/p>)/is','$1<div class="tts-saved-library"><h4>Saved WAV files on the Pi — generated speech and uploads</h4><label for="tts-saved-wavs">WAV files in /mp3</label><select id="tts-saved-wavs"><option value="">Reading saved files...</option></select><div class="button-row"><button id="tts-saved-refresh" type="button" class="button secondary">Refresh files</button><a id="tts-saved-download" class="button primary" role="button" aria-disabled="true" tabindex="-1" style="opacity:.55">Download file</a><button id="tts-saved-use" type="button" class="button secondary" disabled>Use for announcement</button></div><p id="tts-saved-note" class="caption" role="status">Download file copies the selected WAV from the Pi to your PC. Use for announcement only selects it in the Pi scheduler; no audio plays automatically.</p></div>',$html,1);
        $options='';foreach(self::voices()as$name=>$voice)$options.='<option value="'.nm_h($voice['path']).'"'.($name==='en_US-amy-low.onnx'?' selected':'').'>'.nm_h($voice['label']).'</option>';
        if($options==='')$options='<option value="">No installed voice models</option>';
        $html=preg_replace_callback('/(<select\b[^>]*\bid="tts_voice"[^>]*>).*?(<\/select>)/is',fn($m)=>$m[1].$options.$m[2],$html,1,$count);
        if($count!==1)throw new RuntimeException('The installed voice selector has changed. Review this Announcement Manager version.');
        foreach(array_merge(self::READERS,self::WRITERS)as$name)$html=str_replace('/announcement-manager/'.$name.'.php','announcement-manager.php?action='.$name,$html);
        // Unknown backend URLs are refused rather than falling back to another application's session.
        if(str_contains($html,'/announcement-manager/'))throw new RuntimeException('Announcement Manager has an unrecognized operation; review this version before connecting it.');
        return preg_replace('/<script\s*>/i','<script nonce="'.nm_h($nonce).'">',$html);
    }
}
