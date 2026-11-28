<?php
declare(strict_types=1);

/**
 * FlashPoint - API de monitoreo del servidor (datos reales de /proc y systemd).
 */
require dirname(__DIR__) . '/includes/bootstrap.php';
require_login(true);
session_write_close();

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

function cpu_sample(): array
{
    $line = '';
    if (is_readable('/proc/stat')) {
        $handle = fopen('/proc/stat', 'r');
        $line = $handle ? (string) fgets($handle) : '';
        if ($handle) fclose($handle);
    }
    $parts = preg_split('/\s+/', trim($line));
    array_shift($parts);
    $values = array_map('intval', $parts);
    $idle = ($values[3] ?? 0) + ($values[4] ?? 0); // idle + iowait
    return ['total' => array_sum($values), 'idle' => $idle];
}

/** Porcentaje real de CPU medido en un intervalo de 300 ms. */
function cpu_percent(): float
{
    $a = cpu_sample();
    usleep(300000);
    $b = cpu_sample();
    $total = $b['total'] - $a['total'];
    $idle = $b['idle'] - $a['idle'];
    return $total > 0 ? round((1 - $idle / $total) * 100, 1) : 0.0;
}

function memory_metrics(): array
{
    $total = 0;
    $available = 0;
    if (is_readable('/proc/meminfo')) {
        foreach (file('/proc/meminfo', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
            if (preg_match('/^MemTotal:\s+(\d+)/', $line, $m)) $total = (int) $m[1] * 1024;
            if (preg_match('/^MemAvailable:\s+(\d+)/', $line, $m)) $available = (int) $m[1] * 1024;
        }
    }
    $used = max(0, $total - $available);
    return [
        'percent' => $total > 0 ? (int) round(($used / $total) * 100) : 0,
        'total_bytes' => $total,
        'used_bytes' => $used,
        'available_bytes' => $available,
    ];
}

function network_metrics(): array
{
    $best = ['interface' => 'sin datos', 'rx_bytes' => 0, 'tx_bytes' => 0];
    $bestTraffic = -1;
    if (!is_readable('/proc/net/dev')) return $best;
    foreach (file('/proc/net/dev', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
        if (strpos($line, ':') === false) continue;
        [$name, $values] = array_map('trim', explode(':', $line, 2));
        if ($name === 'lo' || str_starts_with($name, 'veth') || str_starts_with($name, 'docker') || str_starts_with($name, 'br-')) continue;
        $fields = preg_split('/\s+/', trim($values));
        if (!is_array($fields) || count($fields) < 9) continue;
        $rx = (int) $fields[0];
        $tx = (int) $fields[8];
        if (($rx + $tx) > $bestTraffic) {
            $bestTraffic = $rx + $tx;
            $best = ['interface' => $name, 'rx_bytes' => $rx, 'tx_bytes' => $tx];
        }
    }
    return $best;
}

/** Estado de servicios escrito cada 5 s por flashpoint-servicios.service (systemd). */
function services_status(): array
{
    $file = dirname(__DIR__) . '/data/services.json';
    $labels = [
        'httpd' => ['Apache HTTP Server', 'Sitio web y Portal PICE', 'WEB', true],
        'mariadb' => ['MariaDB', 'Base de datos de abonados', 'DB', true],
        'php-fpm' => ['PHP-FPM', 'Procesamiento de la aplicación', 'PHP', true],
        'sshd' => ['OpenSSH', 'Administración remota y SFTP', 'SSH', true],
        'docker' => ['Docker Engine', 'Servicios en contenedores', 'DKR', false],
        'firewalld' => ['Firewalld', 'Filtrado de tráfico del servidor', 'FW', false],
    ];
    $raw = is_readable($file) ? json_decode((string) file_get_contents($file), true) : null;
    $age = is_array($raw) ? time() - (int) strtotime((string) ($raw['timestamp'] ?? '')) : PHP_INT_MAX;
    $stale = $age > 20;

    $services = [];
    foreach ($labels as $unit => [$name, $description, $icon, $critical]) {
        $state = $stale ? 'unknown' : (string) ($raw['services'][$unit] ?? 'unknown');
        $services[] = compact('unit', 'name', 'description', 'icon', 'critical', 'state');
    }
    $containers = [];
    foreach (($stale ? [] : ($raw['containers'] ?? [])) as $c) {
        $containers[] = [
            'name' => (string) ($c['name'] ?? ''),
            'image' => (string) ($c['image'] ?? ''),
            'state' => (string) ($c['state'] ?? ''),
            'status' => (string) ($c['status'] ?? ''),
        ];
    }
    return [
        'collector_ok' => !$stale,
        'collector_age_s' => $stale ? null : $age,
        'services' => $services,
        'containers' => $containers,
    ];
}

$started = microtime(true);
$root = dirname(__DIR__);
$diskTotal = (float) (@disk_total_space($root) ?: 0);
$diskFree = (float) (@disk_free_space($root) ?: 0);
$diskUsed = max(0, $diskTotal - $diskFree);
$loads = function_exists('sys_getloadavg') ? sys_getloadavg() : [0, 0, 0];
$uptime = 0;
if (is_readable('/proc/uptime')) {
    $uptime = (int) floor((float) explode(' ', trim((string) file_get_contents('/proc/uptime')))[0]);
}
$cpuInfo = is_readable('/proc/cpuinfo') ? (string) file_get_contents('/proc/cpuinfo') : '';
$cores = $cpuInfo !== '' ? max(1, preg_match_all('/^processor\s*:/m', $cpuInfo)) : 0;
$network = network_metrics();
$network['server_ip'] = (string) ($_SERVER['SERVER_ADDR'] ?? '');

echo json_encode([
    'ok' => true,
    'timestamp' => date(DATE_ATOM),
    'hostname' => gethostname() ?: 'desconocido',
    'metrics' => [
        'cpu' => [
            'percent' => cpu_percent(),
            'load_1' => round((float) ($loads[0] ?? 0), 2),
            'load_5' => round((float) ($loads[1] ?? 0), 2),
            'load_15' => round((float) ($loads[2] ?? 0), 2),
            'cores' => $cores,
            'uptime_seconds' => $uptime,
        ],
        'memory' => memory_metrics(),
        'disk' => [
            'percent' => $diskTotal > 0 ? (int) round(($diskUsed / $diskTotal) * 100) : 0,
            'total_bytes' => (int) $diskTotal,
            'used_bytes' => (int) $diskUsed,
            'free_bytes' => (int) $diskFree,
        ],
        'network' => $network,
        'api' => ['processing_ms' => round((microtime(true) - $started) * 1000, 2)],
    ],
    'services' => services_status(),
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
