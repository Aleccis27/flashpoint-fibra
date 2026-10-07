<?php
declare(strict_types=1);

date_default_timezone_set('America/Guayaquil');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('X-Content-Type-Options: nosniff');

function memory_metrics(): array {
    $total = 0;
    $available = 0;
    if (is_readable('/proc/meminfo')) {
        foreach (file('/proc/meminfo', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: array() as $line) {
            if (preg_match('/^MemTotal:\s+(\d+)/', $line, $match)) $total = (int) $match[1] * 1024;
            if (preg_match('/^MemAvailable:\s+(\d+)/', $line, $match)) $available = (int) $match[1] * 1024;
        }
    }
    $used = max(0, $total - $available);
    return array(
        'percent' => $total > 0 ? (int) round(($used / $total) * 100) : 0,
        'total_bytes' => $total,
        'used_bytes' => $used,
        'available_bytes' => $available,
    );
}

function network_metrics(): array {
    $best = array('interface' => 'sin datos', 'rx_bytes' => 0, 'tx_bytes' => 0);
    $bestTraffic = -1;
    if (!is_readable('/proc/net/dev')) return $best;
    foreach (file('/proc/net/dev', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: array() as $line) {
        if (strpos($line, ':') === false) continue;
        [$name, $values] = array_map('trim', explode(':', $line, 2));
        if ($name === 'lo') continue;
        $fields = preg_split('/\s+/', trim($values));
        if (!is_array($fields) || count($fields) < 9) continue;
        $rx = (int) $fields[0];
        $tx = (int) $fields[8];
        if (($rx + $tx) > $bestTraffic) {
            $bestTraffic = $rx + $tx;
            $best = array('interface' => $name, 'rx_bytes' => $rx, 'tx_bytes' => $tx);
        }
    }
    return $best;
}

$started = microtime(true);
$root = dirname(__DIR__);
$diskTotal = (float) (@disk_total_space($root) ?: 0);
$diskFree = (float) (@disk_free_space($root) ?: 0);
$diskUsed = max(0, $diskTotal - $diskFree);
$loads = function_exists('sys_getloadavg') ? sys_getloadavg() : array(0, 0, 0);
$uptime = 0;
if (is_readable('/proc/uptime')) $uptime = (int) floor((float) explode(' ', trim((string) file_get_contents('/proc/uptime')))[0]);
$memory = memory_metrics();
$network = network_metrics();
$network['server_ip'] = (string) ($_SERVER['SERVER_ADDR'] ?? gethostbyname(gethostname() ?: 'localhost'));
$cpuInfo = is_readable('/proc/cpuinfo') ? (string) file_get_contents('/proc/cpuinfo') : '';
$cores = $cpuInfo !== '' ? max(1, preg_match_all('/^processor\s*:/m', $cpuInfo)) : 0;

echo json_encode(array(
    'ok' => true,
    'timestamp' => date(DATE_ATOM),
    'metrics' => array(
        'cpu' => array('load_1' => round((float) ($loads[0] ?? 0), 2), 'load_5' => round((float) ($loads[1] ?? 0), 2), 'load_15' => round((float) ($loads[2] ?? 0), 2), 'cores' => $cores, 'uptime_seconds' => $uptime),
        'memory' => $memory,
        'disk' => array('percent' => $diskTotal > 0 ? (int) round(($diskUsed / $diskTotal) * 100) : 0, 'total_bytes' => (int) $diskTotal, 'used_bytes' => (int) $diskUsed, 'free_bytes' => (int) $diskFree),
        'network' => $network,
        'api' => array('processing_ms' => round((microtime(true) - $started) * 1000, 2)),
    ),
), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
