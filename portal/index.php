<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';

$user = require_login();

function git_meta(string $directory): array
{
    $result = ['branch' => 'main', 'commit' => 'sin commit'];
    // version.json lo escribe servidor/fp-deploy.sh con el commit publicado desde el repositorio
    $version = $directory . '/version.json';
    if (is_readable($version)) {
        $v = json_decode((string) file_get_contents($version), true);
        if (is_array($v) && !empty($v['commit'])) {
            return ['branch' => (string) ($v['branch'] ?? 'main'), 'commit' => substr((string) $v['commit'], 0, 7)];
        }
    }
    $head = $directory . '/.git/HEAD';
    if (!is_readable($head)) return $result;
    $content = trim((string) file_get_contents($head));
    if (str_starts_with($content, 'ref: ')) {
        $reference = substr($content, 5);
        $result['branch'] = basename($reference);
        $referenceFile = $directory . '/.git/' . $reference;
        if (is_readable($referenceFile)) {
            $result['commit'] = substr(trim((string) file_get_contents($referenceFile)), 0, 7);
        } elseif (is_readable($directory . '/.git/packed-refs')) {
            foreach (file($directory . '/.git/packed-refs', FILE_IGNORE_NEW_LINES) ?: [] as $line) {
                if (str_ends_with($line, ' ' . $reference)) $result['commit'] = substr($line, 0, 7);
            }
        }
    } elseif ($content !== '') {
        $result['commit'] = substr($content, 0, 7);
    }
    return $result;
}

$hostname = gethostname() ?: 'flashpoint-srv';
$serverIp = (string) ($_SERVER['SERVER_ADDR'] ?? gethostbyname($hostname));
$git = git_meta(__DIR__);

/* Actividad real: accesos, abonados y solicitudes web desde MariaDB */
$activity = [];
try {
    $activity = db()->query("
        (SELECT fecha, 'acceso' AS tipo, CONCAT(usuario, ' · ', CASE evento WHEN 'login_ok' THEN 'inició sesión' WHEN 'logout' THEN 'cerró sesión' ELSE 'intento fallido' END) AS titulo, ip AS detalle, evento AS extra FROM accesos ORDER BY id DESC LIMIT 5)
        UNION ALL
        (SELECT actualizado, 'abonado', CONCAT('Abonado ', codigo, ' · ', estado), nombres, estado FROM abonados ORDER BY actualizado DESC LIMIT 5)
" . ($user['rol'] === 'admin' ? "
        UNION ALL
        (SELECT creado, 'contacto', CONCAT('Solicitud web · ', servicio), nombre, estado FROM contactos ORDER BY creado DESC LIMIT 5)" : "") . "
        ORDER BY fecha DESC LIMIT 8")->fetchAll();
} catch (Throwable $e) {
}

render_header($user, 'Centro de Operaciones', 'dashboard');
?>
<section id="resumen" class="hero-panel">
    <div>
        <span class="status-pill"><i></i> <span id="hero-status">Consultando servidor…</span></span>
        <h2>La red de fibra, visible en tiempo real</h2>
        <p>Monitoreo del servidor <?= e($hostname) ?>, estado de servicios, abonados FTTH y telefonía IP de FlashPoint Fibra.</p>
    </div>
    <dl class="hero-meta">
        <div><dt>Servidor</dt><dd><?= e($hostname) ?></dd></div>
        <div><dt>Dirección IP</dt><dd><?= e($serverIp) ?></dd></div>
        <div><dt>Rama Git</dt><dd><?= e($git['branch']) ?> · <?= e($git['commit']) ?></dd></div>
        <div><dt>Tiempo activo</dt><dd id="hero-uptime">--</dd></div>
    </dl>
</section>

<section class="metrics pice-six-metrics" aria-label="Métricas del servidor">
    <button type="button" class="metric-card" data-metric="cpu" aria-haspopup="dialog"><div class="metric-head"><span>Procesador</span><b>CPU</b></div><strong id="cpu-value">--</strong><small id="cpu-sub">Uso real medido en /proc/stat</small><div class="progress"><span id="cpu-bar" style="width:0%"></span></div><span class="metric-action">Ver detalles →</span></button>
    <button type="button" class="metric-card" data-metric="memory" aria-haspopup="dialog"><div class="metric-head"><span>Memoria</span><b>RAM</b></div><strong id="memory-value">--</strong><small id="memory-sub">Memoria utilizada</small><div class="progress"><span id="memory-bar" style="width:0%"></span></div><span class="metric-action">Ver detalles →</span></button>
    <button type="button" class="metric-card" data-metric="disk" aria-haspopup="dialog"><div class="metric-head"><span>Almacenamiento</span><b>DISK</b></div><strong id="disk-value">--</strong><small id="disk-sub">Espacio utilizado</small><div class="progress cyan"><span id="disk-bar" style="width:0%"></span></div><span class="metric-action">Ver detalles →</span></button>
    <button type="button" class="metric-card" data-metric="uptime" aria-haspopup="dialog"><div class="metric-head"><span>Disponibilidad</span><b>UPTIME</b></div><strong id="uptime-value">--</strong><small>Tiempo desde el último arranque</small><div class="spark-bars" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i></div><span class="metric-action">Ver detalles →</span></button>
    <button type="button" class="metric-card network-metric" data-metric="network" aria-haspopup="dialog"><div class="metric-head"><span>Red</span><b>NET</b></div><strong id="network-value">--</strong><small id="network-interface">Detectando interfaz…</small><div class="network-pulse" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i><i></i></div><span class="metric-action">Ver detalles →</span></button>
    <a class="metric-card" href="abonados.php"><div class="metric-head"><span>Abonados FTTH</span><b>DB</b></div><strong id="subs-value">--</strong><small id="subs-sub">Consultando MariaDB…</small><div class="progress cyan"><span id="subs-bar" style="width:0%"></span></div><span class="metric-action">Gestionar abonados →</span></a>
</section>

<section class="panel">
    <div class="section-title"><div><p class="eyebrow">Tiempo real · cada 3 s</p><h2>Utilización de recursos</h2></div><span id="last-update">Esperando datos…</span></div>
    <canvas id="usage-chart" height="200" aria-label="Gráfica en tiempo real de CPU y RAM"></canvas>
    <div class="chart-legend"><span><i class="lg-cpu"></i>CPU %</span><span><i class="lg-ram"></i>RAM %</span><span id="chart-peak"></span></div>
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
    <div class="section-title">
        <div><p class="eyebrow">systemd · flashpoint-servicios</p><h2>Estado de servicios</h2></div>
        <span id="services-summary" class="badge lab">Consultando…</span>
    </div>
    <div class="service-grid" id="service-grid" aria-live="polite"></div>
    <h3 class="subhead">Contenedores Docker</h3>
    <div class="table-wrap">
        <table class="data-table compact">
            <thead><tr><th>Contenedor</th><th>Imagen</th><th>Estado</th><th>Detalle</th></tr></thead>
            <tbody id="container-rows"><tr><td colspan="4">Consultando Docker…</td></tr></tbody>
        </table>
    </div>
</section>

<section id="telefonia" class="panel telephony-panel">
    <div class="section-title">
        <div><p class="eyebrow">Issabel / Asterisk · AMI en tiempo real</p><h2>Telefonía IP</h2></div>
        <div class="btn-row"><span id="tel-update" class="badge lab">Consultando centrales…</span><a class="btn btn-ghost" href="directorio.php">Directorio →</a></div>
    </div>
    <div class="pbx-grid" id="pbx-grid" aria-live="polite"></div>
    <div class="telephony-grid">
        <article class="phone-status-card">
            <div class="chart-title"><div><strong>Extensiones</strong><span>Estado de registro de los softphones</span></div><b id="ext-summary">—</b></div>
            <table>
                <thead><tr><th>Ext.</th><th>Nombre</th><th>Sede</th><th>Estado</th></tr></thead>
                <tbody id="ext-rows"><tr><td colspan="4">Consultando…</td></tr></tbody>
            </table>
        </article>
        <article class="phone-status-card">
            <div class="chart-title"><div><strong>Llamadas activas</strong><span>Canales SIP en curso en ambas centrales</span></div><b id="call-summary">0</b></div>
            <table>
                <thead><tr><th>Central</th><th>Origen → destino</th><th>Tipo</th><th>Duración</th></tr></thead>
                <tbody id="call-rows"><tr><td colspan="4">Sin llamadas en curso</td></tr></tbody>
            </table>
        </article>
    </div>
    <div class="voice-quality">
        <div><span>Señalización</span><strong>SIP</strong><small>UDP 5060 (Ambato) · 5066 (Quito)</small></div>
        <div><span>Medios</span><strong>RTP</strong><small>UDP 10000-20000 · G.711</small></div>
        <div><span>Troncal</span><strong>PJSIP</strong><small>Sobre VPN Tailscale (WireGuard)</small></div>
        <div class="codecs"><span>Números de prueba</span><p><b>IVR Ambato 031234</b><b>IVR Quito 021234</b><b>1XXX → Ambato</b><b>2XXX → Quito</b></p></div>
    </div>
</section>

<section id="infraestructura" class="two-column">
    <article class="panel network-panel">
        <div class="section-title"><div><p class="eyebrow">Topología</p><h2>Infraestructura</h2></div><b class="badge online">LAN 10.10.10.0/24</b></div>
        <div class="network-map" aria-label="Diagrama de infraestructura">
            <div class="network-node cloud">CLIENTE<br><small>Navegador / SSH</small></div><span></span>
            <div class="network-node server">SERVIDOR<br><small><?= e($hostname) ?><br><?= e($serverIp) ?></small></div><span></span>
            <div class="network-node apps">PBX ×2<br><small>Ambato 100.82.11.33<br>Quito 10.10.10.131</small></div>
        </div>
        <dl class="detail-list">
            <div><dt>Sistema</dt><dd>Rocky Linux 8.10</dd></div>
            <div><dt>PHP</dt><dd><?= e(PHP_VERSION) ?></dd></div>
            <div><dt>Protocolo</dt><dd><?= !empty($_SERVER['HTTPS']) ? 'HTTPS' : 'HTTP' ?></dd></div>
            <div><dt>Puerto web</dt><dd><?= e((string) ($_SERVER['SERVER_PORT'] ?? '80')) ?></dd></div>
        </dl>
    </article>

    <article id="actividad" class="panel activity-panel">
        <div class="section-title"><div><p class="eyebrow">Trazabilidad · MariaDB</p><h2>Actividad reciente</h2></div><span>Accesos, abonados y web</span></div>
        <ol class="timeline">
            <?php if (!$activity): ?>
                <li><i class="info"></i><div><strong>Sin actividad registrada</strong><span>Los eventos aparecerán aquí</span></div><time>—</time></li>
            <?php endif; ?>
            <?php foreach ($activity as $item):
                $class = match ($item['tipo']) { 'acceso' => $item['extra'] === 'login_fail' ? 'warning' : 'success', 'contacto' => 'warning', default => 'info' };
                ?>
                <li><i class="<?= $class ?>"></i><div><strong><?= e($item['titulo']) ?></strong><span><?= e($item['detalle']) ?></span></div><time><?= e(date('d/m H:i', strtotime((string) $item['fecha']))) ?></time></li>
            <?php endforeach; ?>
        </ol>
    </article>
</section>
<?php
render_footer(['js/app.js?v=3.1.0', 'js/telefonia.js?v=1.0.0']);
