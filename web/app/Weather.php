<?php
// W5UOK edit 2026-12-29: ZIP-based current weather estimates, shared fifteen-minute cache.
declare(strict_types=1);if(!defined('NODEMIN')){http_response_code(404);exit;}
require_once __DIR__.'/Station.php';
final class NmWeather {
    public static function describe(int $code):string{return match($code){0=>'Clear',1=>'Mainly clear',2=>'Partly cloudy',3=>'Overcast',45,48=>'Fog',51,53,55=>'Drizzle',56,57=>'Freezing drizzle',61,63,65=>'Rain',66,67=>'Freezing rain',71,73,75,77=>'Snow',80,81,82=>'Rain showers',85,86=>'Snow showers',95=>'Thunderstorm',96,99=>'Thunderstorm with hail',default=>'Unknown conditions'};}
    public static function format(array $c):array{
        foreach(['temperature_2m','relative_humidity_2m','weather_code','wind_speed_10m','wind_direction_10m','wind_gusts_10m']as$key)if(!is_numeric($c[$key]??null))throw new RuntimeException('Weather data is incomplete.');
        $f=(float)$c['temperature_2m'];$directions=['N','NNE','NE','ENE','E','ESE','SE','SSE','S','SSW','SW','WSW','W','WNW','NW','NNW'];$direction=$directions[((int)round((float)$c['wind_direction_10m']/22.5)%16+16)%16];
        return ['temperature_f'=>round($f,1),'temperature_c'=>round(($f-32)*5/9,1),'humidity'=>(int)$c['relative_humidity_2m'],'conditions'=>self::describe((int)$c['weather_code']),'wind_mph'=>round((float)$c['wind_speed_10m'],1),'direction'=>$direction,'gust_mph'=>round((float)$c['wind_gusts_10m'],1),'time'=>is_string($c['time']??null)?$c['time']:null];
    }
    public static function report(array $config,string $state):array{
        $zip=$config['station']['weather_zip']??'';$label=$config['station']['weather_label']??'';if(!is_string($zip)||preg_match('/^[0-9]{5}$/D',$zip)!==1)return ['configured'=>false,'message'=>'Set a weather ZIP code in Settings.'];
        $path=$state.'/cache/weather-'.$zip.'.json';$old=json_decode(nm_read($path,16384),true);if(is_array($old)&&time()-max($old['checked']??0,$old['attempted']??0)<900)return [...$old,'label'=>$label?:($old['label']??$zip)];
        $lock=fopen($path.'.lock','c');if(!$lock)return ['configured'=>true,'message'=>'Weather cache unavailable.'];if(!flock($lock,LOCK_EX|LOCK_NB)){fclose($lock);return is_array($old)?[...$old,'stale'=>true]:['configured'=>true,'message'=>'Weather update is in progress.'];}
        try{
            $geoPath=$state.'/cache/weather-location-'.$zip.'.json';$geo=json_decode(nm_read($geoPath,4096),true);
            if(!is_array($geo)||!isset($geo['latitude'],$geo['longitude'])){$data=NmStation::json('https://geocoding-api.open-meteo.com/v1/search?name='.$zip.'&count=5&language=en&format=json&countryCode=US');$geo=null;foreach($data['results']??[]as$place)if(($place['country_code']??'')==='US'&&is_numeric($place['latitude']??null)&&is_numeric($place['longitude']??null)){$geo=['latitude'=>(float)$place['latitude'],'longitude'=>(float)$place['longitude'],'name'=>(string)($place['name']??$zip)];break;}if(!$geo)throw new RuntimeException('Weather location was not found.');NmStation::cache($geoPath,$geo);}
            $url='https://api.open-meteo.com/v1/forecast?'.http_build_query(['latitude'=>$geo['latitude'],'longitude'=>$geo['longitude'],'current'=>'temperature_2m,relative_humidity_2m,weather_code,wind_speed_10m,wind_direction_10m,wind_gusts_10m','temperature_unit'=>'fahrenheit','wind_speed_unit'=>'mph','timezone'=>'auto','forecast_days'=>1]);
            $data=NmStation::json($url);$result=['configured'=>true,'checked'=>time(),'zip'=>$zip,'label'=>$label?:$geo['name'],'weather'=>self::format($data['current']??[]),'source'=>'Open-Meteo'];NmStation::cache($path,$result);return$result;
        }catch(Throwable){if(is_array($old)&&isset($old['weather'])&&time()-($old['checked']??0)<3600){$result=[...$old,'attempted'=>time(),'stale'=>true,'message'=>'Weather update unavailable; showing the last reading.'];NmStation::cache($path,$result);return$result;}$result=['configured'=>true,'checked'=>time(),'zip'=>$zip,'label'=>$label?:$zip,'message'=>'Weather is temporarily unavailable.'];NmStation::cache($path,$result);return$result;}
        finally{flock($lock,LOCK_UN);fclose($lock);}
    }
}
