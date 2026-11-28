<?php
declare(strict_types=1);

/**
 * FlashPoint - Cliente AMI (Asterisk Manager Interface) de solo consulta.
 * Las credenciales están en includes/ami.local.php (fuera de Git).
 */

function ami_config(): array
{
    $file = __DIR__ . '/ami.local.php';
    return is_readable($file) ? (array) require $file : [];
}

/** Lee un mensaje AMI completo (bloque terminado en línea vacía). */
function ami_read_message($fp): ?array
{
    $msg = [];
    while (($line = fgets($fp)) !== false) {
        $line = rtrim($line, "\r\n");
        if ($line === '') {
            if ($msg) return $msg;
            continue;
        }
        $pos = strpos($line, ':');
        if ($pos !== false) {
            $msg[substr($line, 0, $pos)] = ltrim(substr($line, $pos + 1));
        }
    }
    return $msg ?: null;
}

function ami_send($fp, array $fields): void
{
    $out = '';
    foreach ($fields as $k => $v) $out .= "$k: $v\r\n";
    fwrite($fp, $out . "\r\n");
}

/**
 * Consulta una central: estado, versión, hints (extensiones y troncal) y canales activos.
 * Devuelve siempre un arreglo; 'online' indica si respondió.
 */
function ami_snapshot(array $pbx, float $timeout = 3.0): array
{
    $result = ['online' => false, 'error' => null, 'latency_ms' => null, 'version' => null,
        'uptime_s' => null, 'hints' => [], 'channels' => []];
    $t0 = microtime(true);
    $fp = @fsockopen($pbx['host'], (int) $pbx['port'], $errno, $errstr, $timeout);
    if (!$fp) {
        $result['error'] = 'Sin conexión AMI (' . ($errstr ?: 'error ' . $errno) . ')';
        return $result;
    }
    stream_set_timeout($fp, (int) ceil($timeout));
    fgets($fp); // Banner "Asterisk Call Manager/x.y"

    ami_send($fp, ['Action' => 'Login', 'Username' => $pbx['user'], 'Secret' => $pbx['secret'], 'Events' => 'off', 'ActionID' => 'login']);
    $login = ami_read_message($fp);
    if (($login['Response'] ?? '') !== 'Success') {
        $result['error'] = 'Autenticación AMI rechazada';
        fclose($fp);
        return $result;
    }
    $result['latency_ms'] = round((microtime(true) - $t0) * 1000);

    // Estado general
    ami_send($fp, ['Action' => 'CoreSettings', 'ActionID' => 'settings']);
    $settings = ami_read_message($fp);
    $result['version'] = $settings['AsteriskVersion'] ?? null;
    ami_send($fp, ['Action' => 'CoreStatus', 'ActionID' => 'status']);
    $status = ami_read_message($fp);
    if (!empty($status['CoreStartupDate'])) {
        $start = strtotime($status['CoreStartupDate'] . ' ' . ($status['CoreStartupTime'] ?? '00:00:00'));
        $now = strtotime(($status['CoreCurrentDate'] ?? date('Y-m-d')) . ' ' . ($status['CoreCurrentTime'] ?? date('H:i:s')));
        $result['uptime_s'] = $start ? max(0, $now - $start) : null;
    }

    // Listas: hints y canales
    foreach (['ExtensionStateList' => 'ExtensionStatus', 'CoreShowChannels' => 'CoreShowChannel'] as $action => $event) {
        ami_send($fp, ['Action' => $action, 'ActionID' => $action]);
        while (($m = ami_read_message($fp)) !== null) {
            if (($m['Event'] ?? '') === $event) {
                if ($event === 'ExtensionStatus') {
                    $result['hints'][] = ['exten' => $m['Exten'] ?? '', 'context' => $m['Context'] ?? '', 'hint' => $m['Hint'] ?? '',
                        'status' => (int) ($m['Status'] ?? -1), 'status_text' => $m['StatusText'] ?? ''];
                } else {
                    $result['channels'][] = ['channel' => $m['Channel'] ?? '', 'caller' => $m['CallerIDNum'] ?? '',
                        'connected' => $m['ConnectedLineNum'] ?? '', 'exten' => $m['Exten'] ?? '', 'app' => $m['Application'] ?? '',
                        'state' => $m['ChannelStateDesc'] ?? '', 'duration' => $m['Duration'] ?? '', 'linkedid' => $m['Linkedid'] ?? ''];
                }
            }
            if (($m['EventList'] ?? '') === 'Complete' || ($m['Response'] ?? '') === 'Error') break;
        }
    }
    ami_send($fp, ['Action' => 'Logoff']);
    fclose($fp);
    $result['online'] = true;
    return $result;
}

/** Traduce el estado numérico de un hint de Asterisk. */
function ami_state_label(int $status): array
{
    return match (true) {
        $status === 0 => ['Disponible', 'online'],
        $status === 4 => ['Desconectada', 'offline'],
        $status === 8, $status === 9 => ['Timbrando', 'lab'],
        $status === 1, $status === 2, $status === 17 => ['En llamada', 'busy'],
        $status === 16 => ['En espera', 'busy'],
        default => ['Sin datos', 'muted'],
    };
}
