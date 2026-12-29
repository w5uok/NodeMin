<?php
// W5UOK edit 2026-12-29: local display settings; never put radio secrets here.
if (!defined('NODEMIN')) { http_response_code(404); exit; }
return [
    'private_dir' => '/etc/nodemin',
    'state_dir' => '/var/lib/nodemin/web',
    'station_name' => 'My radio station',
    'callsign' => 'YOUR CALL',
    'location' => 'Station dashboard',
    'maintainer' => 'W5UOK',
];
