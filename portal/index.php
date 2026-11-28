<?php
declare(strict_types=1);

date_default_timezone_set('America/Guayaquil');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');

function novatech_memory_metrics(): array {
    $values = array('total' => 0, 'available' => 0, 'percent' => 0);
    if (!is_readable('/proc/meminfo')) return $values;
    foreach (file('/proc/meminfo', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: array() as $line) {
        if (preg_match('/^(MemTotal|MemAvailable):\s+(\d+)/', $line, $matches)) {
            $values[$matches[1] === 'MemTotal' ? 'total' : 'available'] = (int) $matches[2] * 1024;
        }
    }
    if ($values['total'] > 0) $values['percent'] = (int) round((1 - ($values['available'] / $values['total'])) * 100);
    return $values;
}

function novatech_git_meta(string $directory): array {
    $result = array('branch' => 'main', 'commit' => 'sin commit');
    $head = $directory . '/.git/HEAD';
    if (!is_readable($head)) return $result;
    $content = trim((string) file_get_contents($head));
    if (strpos($content, 'ref: ') === 0) {
        $reference = substr($content, 5);
        $result['branch'] = basename($reference);
        $referenceFile = $directory . '/.git/' . $reference;
        if (is_readable($referenceFile)) $result['commit'] = substr(trim((string) file_get_contents($referenceFile)), 0, 7);
    } elseif ($content !== '') {
        $result['commit'] = substr($content, 0, 7);
    }
    return $result;
}

function e(string $value): string { return htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); }

$memory = novatech_memory_metrics();
$diskTotal = (float) (@disk_total_space(__DIR__) ?: 0);
$diskFree = (float) (@disk_free_space(__DIR__) ?: 0);
$diskPercent = $diskTotal > 0 ? (int) round((1 - ($diskFree / $diskTotal)) * 100) : 0;
$loadValues = function_exists('sys_getloadavg') ? sys_getloadavg() : array(0);
$load = round((float) ($loadValues[0] ?? 0), 2);
$hostname = gethostname() ?: 'rocky-linux';
$serverIp = $_SERVER['SERVER_ADDR'] ?? gethostbyname($hostname);
$git = novatech_git_meta(__DIR__);
$responseTime = round((microtime(true) - ($_SERVER['REQUEST_TIME_FLOAT'] ?? microtime(true))) * 1000);
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Centro de operaciones de NOVATECH Solutions">
    <title>Centro de Operaciones | NOVATECH</title>
    <link rel="stylesheet" href="css/estilos.css?v=2.1.0">
</head>
<body>
<a class="skip-link" href="#contenido">Saltar al contenido</a>
<div class="app-shell">
    <aside class="sidebar">
        <a class="brand" href="./" aria-label="NOVATECH Centro de Operaciones">
            <span class="brand-mark">N</span><span><strong>NOVATECH</strong><small>OPERATIONS</small></span>
        </a>
        <nav aria-label="Navegación del portal">
            <a class="active" href="#resumen"><span>01</span>Resumen</a>
            <a href="#servicios"><span>02</span>Servicios</a>
            <a href="#telefonia"><span>03</span>Telefonía IP</a>
            <a href="#infraestructura"><span>04</span>Infraestructura</a>
            <a href="#actividad"><span>05</span>Actividad</a>
        </nav>
        <div class="sidebar-footer"><span class="live-dot"></span><div><strong>Sistema disponible</strong><small>Actualización automática</small></div></div>
    </aside>

    <div class="workspace">
        <header class="topbar">
            <div><p class="eyebrow">Infraestructura y Servicios de Telecomunicaciones</p><h1>Centro de Operaciones</h1></div>
            <div class="topbar-actions">
                <div class="clock"><strong id="hora">--:--:--</strong><span id="fecha">Ambato, Ecuador</span></div>
                <a class="site-link" href="../wordpress/">Volver a WordPress</a>
            </div>
        </header>

        <main id="contenido">
            <section id="resumen" class="hero-panel">
                <div><span class="status-pill"><i></i> Plataforma operativa</span><h2>Visibilidad técnica en un solo lugar</h2><p>Supervisión de infraestructura, servicios web, control de versiones y futuras integraciones de comunicaciones.</p></div>
                <dl class="hero-meta">
                    <div><dt>Servidor</dt><dd><?= e($hostname) ?></dd></div>
                    <div><dt>Dirección IP</dt><dd><?= e((string) $serverIp) ?></dd></div>
                    <div><dt>Rama Git</dt><dd><?= e($git['branch']) ?></dd></div>
                    <div><dt>Commit</dt><dd><?= e($git['commit']) ?></dd></div>
                </dl>
            </section>

            <section class="metrics" aria-label="Métricas del servidor">
                <button type="button" class="metric-card" data-metric="cpu" aria-haspopup="dialog"><div class="metric-head"><span>Carga</span><b>LIVE</b></div><strong id="cpu-value"><?= e((string) $load) ?></strong><small>Promedio del último minuto</small><div class="spark-bars" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i></div><span class="metric-action">Ver detalles →</span></button>
                <button type="button" class="metric-card" data-metric="memory" aria-haspopup="dialog"><div class="metric-head"><span>Memoria</span><b>RAM</b></div><strong id="memory-value"><?= $memory['percent'] ?>%</strong><small>Memoria utilizada</small><div class="progress"><span id="memory-bar" style="width: <?= $memory['percent'] ?>%"></span></div><span class="metric-action">Ver detalles →</span></button>
                <button type="button" class="metric-card" data-metric="disk" aria-haspopup="dialog"><div class="metric-head"><span>Almacenamiento</span><b>DISK</b></div><strong id="disk-value"><?= $diskPercent ?>%</strong><small>Espacio utilizado</small><div class="progress cyan"><span id="disk-bar" style="width: <?= $diskPercent ?>%"></span></div><span class="metric-action">Ver detalles →</span></button>
                <button type="button" class="metric-card" data-metric="response" aria-haspopup="dialog"><div class="metric-head"><span>Respuesta</span><b>HTTP</b></div><strong id="response-value"><?= $responseTime ?> ms</strong><small>Latencia de la API</small><div class="response-line" aria-hidden="true"></div><span class="metric-action">Ver detalles →</span></button>
                <button type="button" class="metric-card network-metric" data-metric="network" aria-haspopup="dialog"><div class="metric-head"><span>Red</span><b>NET</b></div><strong id="network-value">Conectada</strong><small id="network-interface">Detectando interfaz…</small><div class="network-pulse" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i><i></i></div><span class="metric-action">Ver detalles →</span></button>
            </section>

            <div class="metric-modal" id="metric-modal" hidden>
                <div class="metric-modal-backdrop" data-close-modal></div>
                <section class="metric-dialog" role="dialog" aria-modal="true" aria-labelledby="metric-dialog-title">
                    <button type="button" class="modal-close" data-close-modal aria-label="Cerrar detalles">×</button>
                    <p class="eyebrow">MONITOREO DETALLADO</p>
                    <h2 id="metric-dialog-title">Detalle de métrica</h2>
                    <p class="metric-dialog-summary" id="metric-dialog-summary"></p>
                    <dl class="metric-detail-grid" id="metric-detail-grid"></dl>
                    <p class="metric-dialog-update" id="metric-dialog-update">Esperando actualización…</p>
                </section>
            </div>

            <section id="servicios" class="panel">
                <div class="section-title"><div><p class="eyebrow">Estado consolidado</p><h2>Servicios de la plataforma</h2></div><span id="last-update">Actualizado ahora</span></div>
                <div class="service-grid">
                    <article class="service-card"><span class="service-icon">WEB</span><div><h3>Servidor Apache</h3><p>Publicación del portal y WordPress</p></div><b class="badge online">Activo</b></article>
                    <article class="service-card"><span class="service-icon">WP</span><div><h3>WordPress</h3><p>Sitio corporativo NOVATECH</p></div><b class="badge online">Disponible</b></article>
                    <article class="service-card"><span class="service-icon">DB</span><div><h3>MariaDB</h3><p>Persistencia de la plataforma</p></div><b class="badge online">Configurado</b></article>
                    <article class="service-card"><span class="service-icon">GIT</span><div><h3>Control de versiones</h3><p>Rama <?= e($git['branch']) ?> · <?= e($git['commit']) ?></p></div><b class="badge online">Activo</b></article>
                    <article class="service-card"><span class="service-icon">IoT</span><div><h3>Telemetría IoT</h3><p>Sensores y adquisición de datos</p></div><b class="badge lab">Laboratorio</b></article>
                    <article class="service-card"><span class="service-icon">SIP</span><div><h3>Telefonía IP</h3><p>Asterisk y extensiones SIP</p></div><b class="badge planned">En integración</b></article>
                </div>
            </section>

            <section id="telefonia" class="panel telephony-panel">
                <div class="section-title">
                    <div><p class="eyebrow">Comunicaciones unificadas</p><h2>Monitoreo de Telefonía IP</h2></div>
                    <b class="badge lab">Escenario de laboratorio</b>
                </div>
                <p class="lab-notice"><strong>Datos demostrativos:</strong> estos valores representan la configuración planificada. Cuando Asterisk sea instalado, la API podrá sustituirlos por información real.</p>
                <div class="phone-kpis">
                    <article><span>PBX</span><strong>Asterisk 20</strong><small>Motor planificado</small></article>
                    <article><span>Señalización</span><strong>PJSIP</strong><small>SIP 2.0</small></article>
                    <article><span>Puerto SIP</span><strong>5060 UDP</strong><small>5061 TLS preparado</small></article>
                    <article><span>Rango RTP</span><strong>10000-20000</strong><small>Transporte de audio UDP</small></article>
                </div>
                <div class="telephony-grid">
                    <article class="chart-card">
                        <div class="chart-title"><div><strong>Llamadas por hora</strong><span>Tráfico de prueba</span></div><span class="chart-total">42 llamadas</span></div>
                        <canvas id="calls-chart" width="680" height="250" aria-label="Gráfica demostrativa de llamadas por hora"></canvas>
                        <div class="chart-legend"><span><i></i>Entrantes</span><span><i></i>Salientes</span></div>
                    </article>
                    <article class="phone-status-card">
                        <div class="chart-title"><div><strong>Estado de extensiones</strong><span>Plan de numeración 100-199</span></div><b>8 total</b></div>
                        <div class="extension-summary"><div><strong>6</strong><span>Registradas</span></div><div><strong>2</strong><span>En llamada</span></div><div><strong>2</strong><span>Sin registro</span></div></div>
                        <table>
                            <thead><tr><th>Extensión</th><th>Área</th><th>Estado</th></tr></thead>
                            <tbody>
                                <tr><td>101</td><td>Gerencia</td><td><span class="table-status online">Disponible</span></td></tr>
                                <tr><td>110</td><td>Ventas</td><td><span class="table-status busy">En llamada</span></td></tr>
                                <tr><td>120</td><td>Soporte</td><td><span class="table-status online">Disponible</span></td></tr>
                                <tr><td>130</td><td>TI</td><td><span class="table-status offline">Sin registro</span></td></tr>
                            </tbody>
                        </table>
                    </article>
                </div>
                <div class="voice-quality">
                    <div><span>Latencia</span><strong>28 ms</strong><small>Objetivo menor a 150 ms</small></div>
                    <div><span>Jitter</span><strong>7 ms</strong><small>Objetivo menor a 30 ms</small></div>
                    <div><span>Pérdida</span><strong>0.3%</strong><small>Objetivo menor a 1%</small></div>
                    <div class="codecs"><span>Códecs permitidos</span><p><b>G.711 u-law</b><b>G.711 A-law</b><b>Opus</b></p></div>
                </div>
            </section>

            <section id="infraestructura" class="two-column">
                <article class="panel network-panel">
                    <div class="section-title"><div><p class="eyebrow">Conectividad</p><h2>Infraestructura</h2></div><b class="badge online">En línea</b></div>
                    <div class="network-map" aria-label="Diagrama de infraestructura"><div class="network-node cloud">CLIENTE<br><small>Windows</small></div><span></span><div class="network-node server">ROCKY<br><small><?= e((string) $serverIp) ?></small></div><span></span><div class="network-node apps">APPS<br><small>WP + Portal</small></div></div>
                    <dl class="detail-list"><div><dt>Sistema</dt><dd>Rocky Linux 8.10</dd></div><div><dt>PHP</dt><dd><?= e(PHP_VERSION) ?></dd></div><div><dt>Protocolo</dt><dd><?= (!empty($_SERVER['HTTPS']) ? 'HTTPS' : 'HTTP') ?></dd></div><div><dt>Puerto web</dt><dd><?= e((string) ($_SERVER['SERVER_PORT'] ?? '80')) ?></dd></div></dl>
                </article>

                <article id="actividad" class="panel activity-panel">
                    <div class="section-title"><div><p class="eyebrow">Trazabilidad</p><h2>Actividad reciente</h2></div><span>Git + sistema</span></div>
                    <ol class="timeline">
                        <li><i class="success"></i><div><strong>Dashboard consultado</strong><span>Respuesta generada en <?= $responseTime ?> ms</span></div><time>Ahora</time></li>
                        <li><i class="success"></i><div><strong>Repositorio disponible</strong><span>Rama <?= e($git['branch']) ?> · commit <?= e($git['commit']) ?></span></div><time>Git</time></li>
                        <li><i class="info"></i><div><strong>Módulo IoT preparado</strong><span>Esperando integración de sensores</span></div><time>Lab</time></li>
                        <li><i class="warning"></i><div><strong>Telefonía IP planificada</strong><span>Próxima integración con Asterisk</span></div><time>SIP</time></li>
                    </ol>
                </article>
            </section>
        </main>

        <footer><span>NOVATECH Solutions · Alexis Campos y Andrés Cisneros</span><span>Portal administrado mediante Git</span></footer>
    </div>
</div>
<script src="js/app.js?v=2.1.0"></script>
</body>
</html>
