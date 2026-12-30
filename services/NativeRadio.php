<?php
// W5UOK edit 2026-12-30: opt-in native IAX bridge; existing Web Radio UI/session and PTT limits.
// SPDX-License-Identifier: GPL-3.0-or-later
declare(strict_types=1);if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require_once __DIR__.'/NativeIax.php';
function radioNativeRun(NmRadioSocket $front,mixed $client,mixed $listener,array $config,array $hello,array $session,string $sid):?array {
    $actor=$session['user'];$node=$hello['node'];$scope=NmRadioAnnouncements::scope($hello['telemetry_scope']??'local');$announceConnect=!NmRadioAnnouncements::handoff($hello['handoff']??false);
    $announceDisconnect=true;$safety=new NmRadioSafety();$ami=$native=null;$channel='';$ready=$hadConnected=$seenReady=$replaced=false;$next=null;$waiting=[];
    try{
        $ami=new NmRadioAmi($config);$tag=NmRadioAnnouncements::tag($actor,bin2hex(random_bytes(4)));$native=new NmNativeIaxTransport($config,$node,$tag);$now=hrtime(true)/1e9;$safety->heartbeat($now);$liveness=new NmRadioLiveness($now);$lastAuth=$window=$now;$setupDeadline=$now+10;$incoming=0;
        while(true){$now=hrtime(true)/1e9;
            if($liveness->expired($now))throw new RuntimeException('Browser radio connection stopped responding.');
            if($liveness->pingDue($now))$front->send(9,'nodemin-radio');
            if(!$ready&&$now>$setupDeadline)throw new RuntimeException('Native IAX setup did not finish.');
            if($now-$lastAuth>=($safety->keyed?1:5)){$current=radioSession($sid);if(($current['user']??'')!==$actor||!hash_equals($session['version'],$current['version']))throw new RuntimeException('NodeMin login changed.');$lastAuth=$now;}
            if($safety->expired($now)){$native->ptt(false,$now);$front->json(['type'=>'ptt','down'=>false,'message'=>'PTT released by the server timeout. Release and press again.']);radioAudit($actor,$node,'ptt-timeout');}
            $ami->pump();foreach($ami->events as $event){
                if(($event['event']??'')==='UserEvent'&&($event['userevent']??'')==='NodeMinRadioReady'&&($event['token']??'')===$tag){$candidate=$event['channel']??'';if(!is_string($candidate)||!preg_match('/^IAX2\/nodemin-radio-native-[A-Za-z0-9_-]+$/D',$candidate))throw new RuntimeException('Unexpected native IAX channel.');$channel=$candidate;$seenReady=true;}
                if($channel!==''&&($event['event']??'')==='Hangup'&&($event['channel']??'')===$channel)throw new RuntimeException('ASL3 ended the native IAX call.');
            }$ami->events=[];
            if(!$ready&&$seenReady&&$native->protocol->ready){$ready=$hadConnected=true;$front->json(['type'=>'ready','node'=>$node,'telemetry_scope'=>$scope]);radioAudit($actor,$node,'native-iax-connected');
                if($announceConnect)try{NmRadioAnnouncements::emit($node,$scope,'connected',$config['nodes']);}catch(Throwable){$front->json(['type'=>'notice','message'=>'Radio connected, but its connection announcement could not be queued.']);}}
            while(($f=$front->next())!==null){[$op,$payload]=$f;if($op===8)throw new RuntimeException('Radio disconnected.');if($op===9){$front->send(10,$payload);continue;}if($op===10){$liveness->alive($now);continue;}
                if($now-$window>=1){$incoming=0;$window=$now;}if(++$incoming>100)throw new RuntimeException('Radio message rate exceeded.');
                if($op===2){if(strlen($payload)!==160)throw new RuntimeException('Invalid microphone frame.');if($ready&&$safety->keyed)$native->microphone($payload,$now);continue;}
                $d=json_decode($payload,true,8,JSON_THROW_ON_ERROR);if(!is_array($d))throw new RuntimeException('Invalid radio request.');
                if(($d['type']??'')==='heartbeat'){$safety->heartbeat($now);if(($d['held']??false)!==true&&$safety->keyed&&$safety->up()){$native->ptt(false,$now);$front->json(['type'=>'ptt','down'=>false]);radioAudit($actor,$node,'ptt-heartbeat-release');}continue;}
                if(($d['type']??'')==='handoff'){$announceDisconnect=false;throw new RuntimeException('Audio moved to another Web Radio tab.');}
                if(($d['type']??'')==='telemetry'){if(!$ready||$safety->keyed)throw new RuntimeException('Release PTT before changing announcement scope.');$scope=NmRadioAnnouncements::scope($d['scope']??null);$front->json(['type'=>'telemetry','scope'=>$scope]);continue;}
                if(($d['type']??'')!=='ptt'||!is_bool($d['down']??null))throw new RuntimeException('Unsupported radio operation.');
                if($d['down']){if(!$ready)throw new RuntimeException('Native IAX audio is not ready.');$seconds=NmRadioSafety::validLimit($d['seconds']??60);if($safety->down($now,$seconds)){$native->ptt(true,$now);$front->json(['type'=>'ptt','down'=>true,'seconds'=>$seconds]);radioAudit($actor,$node,'ptt-down');}}
                else{if($safety->up()){$native->ptt(false,$now);radioAudit($actor,$node,'ptt-up');}$front->json(['type'=>'ptt','down'=>false]);}
            }
            $native->tick($now);foreach($native->protocol->drainMedia() as $bytes)$front->send(2,$bytes);
            foreach($waiting as $key=>$candidate){$admitted=$candidate->step($now,fn($id)=>radioSession($id),fn($h,$s)=>radioValidateHello($h,$s,$config));if($admitted){$next=$admitted;$replaced=true;unset($waiting[$key]);throw new RuntimeException('Web Radio was disconnected because another device took over.');}if($candidate->done)unset($waiting[$key]);}
            $read=[$client,$native->stream,$ami->stream,$listener];$write=$front->out!==''?[$client]:[];$except=[];
            if(@stream_select($read,$write,$except,0,20000)===false)throw new RuntimeException('Native IAX transport interrupted.');if($write)$front->flush();
            foreach($read as $stream){if($stream===$client)$front->read();elseif($stream===$native->stream)$native->read(hrtime(true)/1e9);elseif($stream===$ami->stream)$ami->read();else for($i=0;$i<4&&($busy=@stream_socket_accept($listener,0))!==false;$i++){if(count($waiting)>=4){fclose($busy);continue;}$waiting[]=new NmRadioAdmission($busy,hrtime(true)/1e9);}}
        }
    }catch(Throwable $e){try{$front->json(['type'=>'error','code'=>$replaced?'radio_replaced':'radio_error','message'=>$e instanceof RuntimeException?$e->getMessage():'Native IAX transport failed.']);$front->flush();}catch(Throwable){}radioAudit($actor,$node,'native-iax-disconnected');}
    finally{
        foreach($waiting as $candidate)$candidate->close();$released=true;
        try{$native?->close();}catch(Throwable){$released=false;}
        // AMI hangup is an independent failsafe if UDP acknowledgement/release could not complete.
        if($ami&&$channel!=='')try{$ami->request(['Action'=>'Hangup','Channel'=>$channel]);$released=true;}catch(Throwable){$released=false;}
        $ami?->close();
        if($hadConnected&&$announceDisconnect)try{NmRadioAnnouncements::emit($node,$scope,'disconnected',$config['nodes']);}catch(Throwable){}
        if($next&&!$released){try{$next['front']->json(['type'=>'error','message'=>'Could not confirm release of the previous radio. Try again shortly.']);$next['front']->flush();}catch(Throwable){}$next['front']->close();$next=null;}
        if(is_resource($client))fclose($client);
    }
    return $next;
}
