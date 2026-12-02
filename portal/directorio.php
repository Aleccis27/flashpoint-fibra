<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';

$user = require_login();

$q = trim((string) ($_GET['q'] ?? ''));
$sede = (string) ($_GET['sede'] ?? '');
$where = [];
$params = [];
if ($q !== '') {
    $where[] = '(extension LIKE ? OR nombre LIKE ? OR departamento LIKE ? OR responsable LIKE ?)';
    array_push($params, ...array_fill(0, 4, '%' . $q . '%'));
}
if (in_array($sede, ['ambato', 'quito'], true)) {
    $where[] = 'sede = ?';
    $params[] = $sede;
}
$stmt = db()->prepare('SELECT * FROM directorio' . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY sede, extension');
$stmt->execute($params);
$filas = $stmt->fetchAll();

$sedes = [
    'ambato' => ['Matriz Ambato', 'PBX 1 · 10.10.10.130 · VPN 100.82.11.33 · SIP 5060', '031234', '1XXX'],
    'quito' => ['Sucursal Quito', 'PBX 2 · 10.10.10.131 · VPN 100.127.54.124 · SIP 5066', '021234', '2XXX'],
];

render_header($user, 'Directorio corporativo', 'directorio', 'Telefonía IP · Issabel / Asterisk');
?>
<section class="kpi-row">
    <?php foreach ($sedes as $k => [$nombre, $detalle, $ivr, $plan]): ?>
        <article class="kpi"><span><?= e($nombre) ?></span><strong>IVR <?= e($ivr) ?></strong><small class="kpi-sub"><?= e($detalle) ?> · extensiones <?= e($plan) ?></small></article>
    <?php endforeach; ?>
    <article class="kpi"><span>Interconexión</span><strong>Troncal SIP</strong><small class="kpi-sub">PJSIP sobre VPN Tailscale</small></article>
    <article class="kpi"><span>Marcación</span><strong>4 dígitos</strong><small class="kpi-sub">Directa a cualquier sede</small></article>
</section>

<section class="panel">
    <div class="section-title">
        <div><p class="eyebrow">Extensiones de FlashPoint Fibra · estado en vivo vía AMI</p><h2>¿A quién llamar?</h2></div>
        <span id="tel-update" class="badge lab">Consultando centrales…</span>
    </div>
    <form class="filter-bar" method="get">
        <input type="search" name="q" value="<?= e($q) ?>" placeholder="Buscar por extensión, nombre, departamento o responsable" aria-label="Buscar">
        <select name="sede" aria-label="Sede">
            <option value="">Todas las sedes</option>
            <option value="ambato" <?= $sede === 'ambato' ? 'selected' : '' ?>>Matriz Ambato</option>
            <option value="quito" <?= $sede === 'quito' ? 'selected' : '' ?>>Sucursal Quito</option>
        </select>
        <button class="btn" type="submit">Buscar</button>
        <?php if ($q !== '' || $sede !== ''): ?><a class="btn btn-ghost" href="directorio.php">Limpiar</a><?php endif; ?>
    </form>
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>Extensión</th><th>Nombre</th><th>Departamento</th><th>Responsable</th><th>Sede / central</th><th>Dispositivo</th><th>Estado</th></tr></thead>
            <tbody>
            <?php if (!$filas): ?><tr><td colspan="7" class="empty">No hay extensiones que coincidan.</td></tr><?php endif; ?>
            <?php foreach ($filas as $f): ?>
                <tr>
                    <td><strong class="ext-num"><?= e($f['extension']) ?></strong></td>
                    <td><?= e($f['nombre']) ?></td>
                    <td><?= e($f['departamento']) ?></td>
                    <td><?= e($f['responsable'] ?? '—') ?></td>
                    <td><?= e($sedes[$f['sede']][0]) ?><small><?= $f['sede'] === 'ambato' ? 'PBX 1' : 'PBX 2' ?></small></td>
                    <td><?= e($f['dispositivo'] ?? '—') ?></td>
                    <td data-estado-ext="<?= e($f['extension']) ?>"><span class="table-status muted">Consultando…</span></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <p class="table-note">Para llamar entre sedes marque directamente la extensión de 4 dígitos: las rutas salientes envían 1XXX a la matriz y 2XXX a la sucursal por la troncal SIP.</p>
</section>
<?php
render_footer(['js/telefonia.js?v=1.0.1']);
