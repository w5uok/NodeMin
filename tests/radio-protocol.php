<?php
// W5UOK edit 2026-12-29: protocol and independent watchdog fixtures; no live node commands.
declare(strict_types=1);require dirname(__DIR__).'/services/RadioProtocol.php';$checks=0;
function radioCheck(bool $ok):void{if(!$ok)throw new RuntimeException('Radio assertion failed.');}
function radioTest(string $name,callable $fn):void{global$checks;$fn();$checks++;echo 'PASS '.$name."\n";}
function radioReject(callable $fn):void{try{$fn();}catch(RuntimeException){return;}throw new RuntimeException('Expected rejection.');}
radioTest('masked microphone frames survive fragmented TCP delivery without changing audio',function(){$p=new NmRadioSocket(fopen('php://temp','r+'),true);$audio=random_bytes(160);$frame=NmRadioSocket::frame(2,$audio,true);$p->buffer=substr($frame,0,7);radioCheck($p->next()===null);$p->buffer.=substr($frame,7);radioCheck($p->next()===[2,$audio]);radioCheck($p->next()===null);$p->close();});
radioTest('unmasked browser frames, reserved bits and unbounded lengths are rejected',function(){foreach([NmRadioSocket::frame(2,'abc'),"\xc1\x80".str_repeat("\0",4),"\x82\xff"]as$frame){$p=new NmRadioSocket(fopen('php://temp','r+'),true);$p->buffer=$frame;radioReject(fn()=>$p->next());$p->close();}radioReject(fn()=>NmRadioSocket::frame(2,str_repeat('x',4097)));});
radioTest('backend media and control frames remain distinct',function(){$p=new NmRadioSocket(fopen('php://temp','r+'),false);$p->buffer=NmRadioSocket::frame(1,'{"event":"MEDIA_START"}').NmRadioSocket::frame(2,str_repeat("\xff",160));radioCheck($p->next()[0]===1);$f=$p->next();radioCheck($f[0]===2&&strlen($f[1])===160);$p->close();});
radioTest('server PTT stops after a lost heartbeat independently of the browser',function(){$s=new NmRadioSafety();$s->heartbeat(100);radioCheck($s->down(100));radioCheck(!$s->expired(101.9));radioCheck($s->expired(102.01));radioCheck(!$s->keyed&&$s->mustRelease);radioCheck(!$s->down(103));$s->up();$s->heartbeat(103);radioCheck($s->down(103));});
radioTest('continuous heartbeats cannot bypass the sixty-second PTT limit',function(){$s=new NmRadioSafety();$s->heartbeat(0);radioCheck($s->down(0));for($i=1;$i<60;$i++){$s->heartbeat($i);radioCheck(!$s->expired($i));}$s->heartbeat(60);radioCheck($s->expired(60)&&!$s->keyed);});
radioTest('repeated PTT-down cannot toggle an already-keyed IAX call',function(){$s=new NmRadioSafety();$s->heartbeat(1);radioCheck($s->down(1));radioCheck(!$s->down(2));radioCheck($s->up());radioCheck(!$s->up());});
echo "$checks radio protocol and watchdog checks passed.\n";
