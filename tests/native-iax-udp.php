<?php
// W5UOK edit 2026-12-30: loopback fake PBX only; never connect to ASL or a radio.
declare(strict_types=1);require dirname(__DIR__).'/services/NativeIax.php';
$server=stream_socket_server('udp://127.0.0.1:0',$errno,$error,STREAM_SERVER_BIND);if(!$server)throw new RuntimeException('Cannot bind isolated fake PBX.');stream_set_blocking($server,false);$port=(int)substr(strrchr(stream_socket_get_name($server,false),':'),1);$client=null;$calls=[];$remote='';$call=0;$serverSeq=0;$count=0;
function udpCheck(bool $ok,string $name):void{global $count;if(!$ok)throw new RuntimeException($name);echo 'PASS '.$name."\n";$count++;}
try{
    $client=new NmNativeIaxTransport(['iax_port'=>$port,'iax_secret'=>'fixture-secret-123456'],'1999','0NM-owner-1234abcd');
    $step=static function()use($server,&$client,&$calls,&$remote,&$call,&$serverSeq):void{
        for($i=0;$i<32;$i++){$p=stream_socket_recvfrom($server,8192,0,$from);if($p===false||$p==='')break;$h=unpack('nsource/ndest/Nts/Cout/Cin/Ctype/Csub',substr($p,0,12));$call=$h['source']&32767;$remote=$from;$calls[]=$h;
            $reply=null;if($h['type']===6&&$h['sub']===1)$reply=NmNativeIaxProtocol::frame(456,$call,0,$serverSeq++,1,6,8,NmNativeIaxProtocol::ies([14=>pack('n',2),15=>'fixture challenge']));
            elseif($h['type']===6&&$h['sub']===9){$ie=NmNativeIaxProtocol::parseIes(substr($p,12));if(($ie[16]??'')!==md5('fixture challengefixture-secret-123456'))throw new RuntimeException('Fixture authentication mismatch.');
                stream_socket_sendto($server,NmNativeIaxProtocol::frame(456,$call,10,$serverSeq++,2,6,7,NmNativeIaxProtocol::ies([9=>pack('N',4)])),0,$from);$reply=NmNativeIaxProtocol::frame(456,$call,20,$serverSeq++,2,4,4);}
            elseif(!($h['type']===6&&$h['sub']===4))$reply=NmNativeIaxProtocol::frame(456,$call,$h['ts'],$serverSeq,($h['out']+1)&255,6,4);
            if($reply!==null)stream_socket_sendto($server,$reply,0,$from);
        }
        $r=[$client->stream];$w=$e=[];if(stream_select($r,$w,$e,0,20000)>0)$client->read(hrtime(true)/1e9);$client->tick(hrtime(true)/1e9);
    };
    for($i=0;$i<20&&!$client->protocol->ready;$i++)$step();udpCheck($client->protocol->ready&&!$client->protocol->keyed,'real UDP adapter authenticates to isolated fake PBX and stays unkeyed');
    udpCheck(count(array_filter($calls,fn($h)=>$h['type']===4&&$h['sub']===12))===0,'setup never sends RADIO_KEY');
    $client->ptt(true,hrtime(true)/1e9);$step();udpCheck(count(array_filter($calls,fn($h)=>$h['type']===4&&$h['sub']===12))===1,'explicit simulated PTT emits native key control');
    $client->microphone(str_repeat("\xff",160),hrtime(true)/1e9);$step();udpCheck(count(array_filter($calls,fn($h)=>$h['type']===2))===1,'keyed simulated microphone travels through adapter');
    $client->ptt(false,hrtime(true)/1e9);$step();udpCheck(count(array_filter($calls,fn($h)=>$h['type']===4&&$h['sub']===13))===1,'release emits native unkey control');
    stream_socket_sendto($server,NmNativeIaxProtocol::frame(456,$call,100,$serverSeq++,5,2,4,str_repeat("\xfe",160)),0,$remote);$step();udpCheck($client->protocol->drainMedia()===[str_repeat("\xfe",160)],'returned server audio passes through after release');
    $client->close();$client=null;udpCheck(is_resource($server),'client close does not affect the fake server');
    echo "$count isolated UDP checks passed. No ASL connection, sound playback or RF transmission.\n";
}finally{if($client)try{$client->close();}catch(Throwable){}fclose($server);}
