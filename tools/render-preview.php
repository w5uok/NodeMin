<?php
// W5UOK edit 2026-12-29: explicit offline preview export; not installed on the node.
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
define('NODEMIN', true);
require dirname(__DIR__) . '/web/app/core.php';
$target = dirname(__DIR__) . '/preview';
if (!is_dir($target . '/assets')) mkdir($target . '/assets', 0755, true);
$model = [
    'settings' => ['station_name'=>'The station workspace','callsign'=>'N0CALL','location'=>'Example station / demo','maintainer'=>'W5UOK'],
    'nodes' => [['number'=>'1999','name'=>'Example AllStar node']],
    'selected' => ['number'=>'1999','name'=>'Example AllStar node'],
    'health' => ['hostname'=>'example-node','uptime_seconds'=>184680,'memory_percent'=>14.8,'temperature_f'=>118.4,'load'=>[0.05,0.04,0.03]],
    'applications' => nm_applications('/nonexistent-preview'), 'preview'=>true, 'user'=>'preview','csrf'=>'',
];
foreach ($model['applications'] as &$application) $application['available'] = in_array($application['name'], ['NodeMin System Manager','NodeMin Voice Announcements','NodeMin File Loader & Editor','NodeMin Asterisk Service View','NodeMin Help','SkywarnPlus-NG'], true);
unset($application);
foreach (['overview','links','diagnostics','lsnodes','radio','terminal','asterisk','applications','settings','help'] as $view) {
    ob_start(); nm_render($model, $view); $html = ob_get_clean();
    $name = ($view === 'overview' ? 'index' : $view) . '.html';
    if (file_put_contents($target . '/' . $name, $html) === false) throw new RuntimeException('Cannot export preview.');
}
foreach (['nodemin.css','nodemin.js','node-control.js','help.js','skywarn-alerts.js'] as $asset) copy(dirname(__DIR__) . '/web/assets/' . $asset, $target . '/assets/' . $asset);
echo "Ten offline layout previews exported. All node data is illustrative.\n";
