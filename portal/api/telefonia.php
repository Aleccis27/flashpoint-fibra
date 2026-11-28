<?php
declare(strict_types=1);

/**
 * FlashPoint - API de telefonía IP: estado en vivo de las dos centrales Issabel vía AMI.
 */
require dirname(__DIR__) . '/includes/bootstrap.php';
require dirname(__DIR__) . '/includes/ami.php';
require_login(true);
session_write_close();

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$directorio = [];
try {
    foreach (db()->query('SELECT extension, nombre, departamento, responsable, sede, dispositivo FROM directorio ORDER BY extension') as $row) {
        $directorio[$row['extension']] = $row;
    }
} catch (Throwable $e) {
}

$centrales = [];
$extensiones = [];
$llamadas = [];

foreach (ami_config() as $key => $pbx) {
    $snap = ami_snapshot($pbx);
    $troncal = ['nombre' => $pbx['troncal'], 'estado' => 'Sin datos', 'clase' => 'muted'];
    $registradas = 0;
    $total = 0;

    foreach ($snap['hints'] as $h) {
        if ($h['context'] === 'fp-hints' && $h['exten'] === 'troncal') {
            $troncal['estado'] = $h['status'] === 4 ? 'Sin respuesta' : ($h['status'] === 0 ? 'Disponible' : 'En uso');
            $troncal['clase'] = $h['status'] === 4 ? 'offline' : 'online';
            continue;
        }
        if (!preg_match('/^\d{4}$/', $h['exten']) || $h['context'] !== 'ext-local') continue;
        [$label, $class] = ami_state_label($h['status']);
        $total++;
        if ($h['status'] !== 4 && $h['status'] >= 0) $registradas++;
        $d = $directorio[$h['exten']] ?? null;
        $extensiones[] = [
            'extension' => $h['exten'],
            'nombre' => $d['nombre'] ?? $h['exten'],
            'departamento' => $d['departamento'] ?? '—',
            'responsable' => $d['responsable'] ?? '',
            'dispositivo' => $d['dispositivo'] ?? '',
            'sede' => $pbx['nombre'],
            'sede_key' => $key,
            'estado' => $label,
            'clase' => $class,
        ];
    }

    // Llamadas activas: se agrupan los canales por Linkedid (una llamada = un Linkedid)
    $porLlamada = [];
    foreach ($snap['channels'] as $c) {
        if (!str_starts_with($c['channel'], 'PJSIP/') && !str_starts_with($c['channel'], 'SIP/')) continue;
        $porLlamada[$c['linkedid'] ?: $c['channel']][] = $c;
    }
    foreach ($porLlamada as $canales) {
        $c = $canales[0];
        $viaTroncal = (bool) array_filter($canales, fn($x) => str_contains($x['channel'], 'TRONCAL'));
        $llamadas[] = [
            'central' => $pbx['nombre'],
            'origen' => $c['caller'] ?: '—',
            'destino' => $c['connected'] ?: $c['exten'],
            'estado' => $c['state'],
            'aplicacion' => $c['app'],
            'duracion' => $c['duration'],
            'tipo' => $viaTroncal ? 'Entre centrales (troncal SIP)' : (in_array($c['app'], ['BackGround', 'Playback'], true) ? 'IVR' : 'Local'),
            'canales' => array_column($canales, 'channel'),
        ];
    }

    $centrales[] = [
        'clave' => $key,
        'nombre' => $pbx['nombre'],
        'ip_tailscale' => $pbx['host'],
        'ip_lan' => $pbx['lan'],
        'sip_port' => $pbx['sip_port'],
        'ivr' => $pbx['ivr'],
        'online' => $snap['online'],
        'error' => $snap['error'],
        'latencia_ms' => $snap['latency_ms'],
        'version' => $snap['version'],
        'uptime_s' => $snap['uptime_s'],
        'troncal' => $troncal,
        'registradas' => $registradas,
        'total' => $total,
        'canales' => count($snap['channels']),
    ];
}

echo json_encode([
    'ok' => true,
    'timestamp' => date(DATE_ATOM),
    'centrales' => $centrales,
    'extensiones' => $extensiones,
    'llamadas' => $llamadas,
    'rtp' => '10000-20000/UDP',
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
