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
        $work='/mp3/.nodemin-tts-'.bin2hex(random_bytes(12));$temporary=$work.'/output.wav';$process=null;$pipes=[];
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
            if(!chmod($temporary,0640)||!@link($temporary,$destination))throw new RuntimeException('Cannot save that WAV filename. Choose a new name and try again.');
            return 'Success! Generated '.$r['filename'].'.wav in /mp3/ using '.$r['label'].'.';
        }finally{
            if(is_resource($process)){proc_terminate($process);usleep(100000);$status=proc_get_status($process);if($status['running'])proc_terminate($process,9);}
            foreach($pipes as$pipe)if(is_resource($pipe))fclose($pipe);
            if(is_resource($process))proc_close($process);
            if(is_file($temporary))unlink($temporary);if(is_dir($work))rmdir($work);
            flock($lock,LOCK_UN);fclose($lock);
        }
    }
    public static function panel(string $nonce): string {
        $path=self::DIRECTORY.'/announcement.inc';
        if(!is_file($path)||!is_readable($path)||filesize($path)>262144)throw new RuntimeException('Install Announcement Manager first.');
        ob_start();try{require $path;$html=ob_get_contents();}finally{ob_end_clean();}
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
