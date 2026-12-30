<?php
// W5UOK edit 2026-12-30: consistent alert-name display in the header and to the left of the Overview heading.
if(!defined('NODEMIN')){http_response_code(404);exit;}
final class NmAlertDisplay {
    public static function compact():void{?><a class="skywarn-chip" data-skywarn-type="compact" href="/skywarnplus-ng/" target="_blank" rel="noopener noreferrer" aria-live="polite"><span data-skywarn-summary>Skywarn: Checking alerts...</span></a><?php }
    public static function panel():void{?><section class="panel skywarn-overview-panel" data-skywarn-type="panel" aria-label="SkywarnPlus-NG active alerts"><p class="eyebrow">SKYWARNPLUS-NG</p><h2>Active alerts</h2><p data-skywarn-summary aria-live="polite">Checking county weather alerts...</p><ul data-skywarn-list></ul><p class="caption" data-skywarn-updated></p><a class="text-link" data-skywarn-open href="/skywarnplus-ng/" target="_blank" rel="noopener noreferrer">Open SkywarnPlus-NG</a></section><?php }
}
