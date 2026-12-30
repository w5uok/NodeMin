<?php
// W5UOK edit 2026-12-29: detect NG and launch only the fixed optional installer; NG owns configuration.
declare(strict_types=1);if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
final class NmSkywarn {
 const CONFIG='/etc/skywarnplus-ng/config.yaml';private mixed $runner;
 public function __construct(mixed $runner=null,private string $prefix=''){$this->runner=$runner;if($runner===null){require_once '/usr/local/lib/nodemin/system/runtime.php';$this->runner=new \NodeMin\System\Runner();}}
 private static function need(bool $ok,string $s):void{if(!$ok)throw new RuntimeException($s);}
 private function at(string $s):string{return$this->prefix.$s;}
 public static function regular(string $p):void{for($q=$p;$q!==dirname($q);$q=dirname($q))self::need(!is_link($q),'Linked Skywarn storage is not allowed.');}
 public static function decode(string $s):array{self::need(function_exists('yaml_parse'),'php-yaml is required.');self::need(strlen($s)<=262144&&!preg_match('/!php|!!python|!</m',$s),'Unsupported Skywarn YAML.');ini_set('yaml.decode_php','0');$docs=0;$d=@yaml_parse($s,0,$docs);self::need(is_array($d)&&$docs===1,'Skywarn configuration is not valid YAML.');return$d;}
 public static function encodeInitial(array $config):string{
  // The pinned NG schema requires these empty dictionaries; PHP/libyaml otherwise emits lists.
  return preg_replace('/^(\s*)(hosts|tones|targets|tail_message_targets): \[\]$/m','$1$2: {}',yaml_emit($config,YAML_UTF8_ENCODING));
 }
 private function run(array $args):string{try{return$this->runner->run($args,'',10,65536)['text'];}catch(Throwable){throw new RuntimeException('SkywarnPlus-NG operation failed. Check its installation log.');}}
 private function unit(string $unit):array{$s=$this->run(['/usr/bin/systemctl','show',$unit,'--property=LoadState,ActiveState,SubState,Result']);$p=[];foreach(explode("\n",trim($s))as$l)if(str_contains($l,'=')){[$k,$v]=explode('=',$l,2);$p[$k]=$v;}return$p;}
 public function execute(string $op):array{
  self::need(in_array($op,['skywarn-status','skywarn-install'],true),'Unknown Skywarn operation.');$p=$this->at(self::CONFIG);self::regular($p);$u=$this->unit('skywarnplus-ng.service');$installed=is_file($p)&&($u['LoadState']??'')==='loaded';$job=$this->unit('nodemin-skywarn-install.service');$working=in_array($job['ActiveState']??'',['active','activating'],true);
  if($op==='skywarn-install'){
   if($installed)return ['ok'=>true,'message'=>'SkywarnPlus-NG is already installed. Open its dashboard to configure it.'];
   if($working)return ['ok'=>true,'message'=>'SkywarnPlus-NG installation is already running. Refresh status shortly.'];
   self::need($this->prefix==='','Live Skywarn installation is disabled in test fixtures.');$script='/var/www/html/nodemin/app/skywarn-install.sh';self::regular($script);self::need(is_file($script)&&fileowner($script)===0&&(fileperms($script)&0022)===0,'Trusted NG installer missing. Update NodeMin.');$this->run(['/usr/bin/systemd-run','--unit=nodemin-skywarn-install','--collect','--property=Type=exec','/bin/sh',$script]);return ['ok'=>true,'message'=>'Installation started. Refresh in a minute. Progress: sudo journalctl -u nodemin-skywarn-install'];
  }
  $r=['ok'=>true,'installed'=>$installed,'installing'=>$working,'install_failed'=>($job['Result']??'success')!=='success','service'=>($u['ActiveState']??'not-found').' / '.($u['SubState']??'unknown'),'version'=>null,'dashboard_ready'=>false,'legacy_installed'=>is_file($this->at('/usr/local/bin/SkywarnPlus/SkywarnPlus.py')),'legacy_scheduled'=>is_file($this->at('/etc/cron.d/SkywarnPlus'))];
  if($installed){try{$r['version']=trim($this->run(['/usr/bin/dpkg-query','-W','-f','${Version}','skywarnplus-ng']));}catch(Throwable){}try{$raw=$this->run(['/usr/bin/curl','--fail','--silent','--max-time','3','--max-filesize','65536','http://127.0.0.1:8100/skywarnplus-ng/api/status']);$d=json_decode($raw,true,16,JSON_THROW_ON_ERROR);$r['dashboard_ready']=is_array($d)&&!empty($d['initialized']);}catch(Throwable){}}
  return$r;
 }
}
