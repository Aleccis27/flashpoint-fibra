<?php
declare(strict_types=1);
date_default_timezone_set('America/Guayaquil');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('X-Content-Type-Options: nosniff');
function memory_percent(): int {
    if (!is_readable('/proc/meminfo')) return 0;
    $total=0;$available=0;
    foreach (file('/proc/meminfo', FILE_IGNORE_NEW_LINES|FILE_SKIP_EMPTY_LINES)?:array() as $line){
        if(preg_match('/^MemTotal:\s+(\d+)/',$line,$match))$total=(int)$match[1];
        if(preg_match('/^MemAvailable:\s+(\d+)/',$line,$match))$available=(int)$match[1];
    }
    return $total>0?(int)round((1-($available/$total))*100):0;
}
$root=dirname(__DIR__);$diskTotal=(float)(@disk_total_space($root)?:0);$diskFree=(float)(@disk_free_space($root)?:0);$loadValues=function_exists('sys_getloadavg')?sys_getloadavg():array(0);
echo json_encode(array('ok'=>true,'timestamp'=>date(DATE_ATOM),'metrics'=>array('load'=>round((float)($loadValues[0]??0),2),'memory'=>memory_percent(),'disk'=>$diskTotal>0?(int)round((1-($diskFree/$diskTotal))*100):0)),JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
