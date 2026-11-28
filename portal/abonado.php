<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';
require __DIR__ . '/includes/optica.php';

$user = require_login();
$id = (int) ($_GET['id'] ?? 0);

$stmt = db()->prepare('SELECT a.*, p.nombre AS plan, p.bajada_mbps, p.subida_mbps, p.precio, u.nombre AS registrado_por
    FROM abonados a JOIN planes p ON p.id = a.plan_id LEFT JOIN usuarios u ON u.id = a.creado_por WHERE a.id = ?');
$stmt->execute([$id]);
$a = $stmt->fetch();
if (!$a) {
    flash('error', 'El abonado solicitado no existe.');
    redirect('abonados.php');
}

$stmt = db()->prepare('SELECT pr.*, u.nombre AS tecnico FROM presupuestos pr LEFT JOIN usuarios u ON u.id = pr.usuario_id WHERE pr.abonado_id = ? ORDER BY pr.fecha DESC, pr.id DESC');
$stmt->execute([$id]);
$calculos = $stmt->fetchAll();

$estadoLbl = ['pendiente' => ['Pendiente', 'planned'], 'instalado' => ['Instalado', 'lab'], 'activo' => ['Activo', 'online'], 'suspendido' => ['Suspendido', 'offline'], 'retirado' => ['Retirado', 'muted']];
[$lbl, $cls] = $estadoLbl[$a['estado']];

render_header($user, $a['codigo'] . ' · ' . $a['nombres'], 'abonados', 'Aplicación empresarial · Ficha del abonado');
?>
<section class="panel">
    <div class="section-title">
        <div><p class="eyebrow">Ficha del abonado</p><h2><?= e($a['nombres']) ?> <span class="table-status <?= $cls ?>"><?= $lbl ?></span></h2></div>
        <div class="btn-row">
            <a class="btn btn-ghost" href="abonados.php">← Volver</a>
            <a class="btn" href="abonado-form.php?id=<?= $id ?>">Editar</a>
            <a class="btn btn-primary" href="presupuesto.php?abonado=<?= $id ?>">Calcular enlace óptico</a>
        </div>
    </div>
    <div class="detail-columns">
        <dl class="kv">
            <div><dt>Código</dt><dd><?= e($a['codigo']) ?></dd></div>
            <div><dt>Cédula / RUC</dt><dd><?= e($a['identificacion']) ?></dd></div>
            <div><dt>Teléfono</dt><dd><?= e($a['telefono']) ?></dd></div>
            <div><dt>Correo</dt><dd><?= e($a['email']) ?></dd></div>
            <div><dt>Dirección</dt><dd><?= e($a['direccion']) ?></dd></div>
            <div><dt>Sector</dt><dd><?= e($a['sector']) ?></dd></div>
        </dl>
        <dl class="kv">
            <div><dt>Plan</dt><dd><?= e($a['plan']) ?> · <?= (int) $a['bajada_mbps'] ?>/<?= (int) $a['subida_mbps'] ?> Mbps · $<?= e($a['precio']) ?></dd></div>
            <div><dt>NAP / puerto</dt><dd><?= e($a['nap']) ?> · puerto <?= (int) $a['puerto_nap'] ?></dd></div>
            <div><dt>Serial ONT</dt><dd><?= e($a['serial_ont'] ?: '—') ?></dd></div>
            <div><dt>IP asignada</dt><dd><?= e($a['ip_asignada'] ?: '—') ?></dd></div>
            <div><dt>Instalación</dt><dd><?= $a['fecha_instalacion'] ? e(date('d/m/Y', strtotime($a['fecha_instalacion']))) : '—' ?></dd></div>
            <div><dt>Registro</dt><dd><?= e(date('d/m/Y H:i', strtotime($a['creado']))) ?><?= $a['registrado_por'] ? ' · ' . e($a['registrado_por']) : '' ?></dd></div>
        </dl>
    </div>
    <?php if ($a['observaciones']): ?><p class="notes"><strong>Observaciones:</strong> <?= nl2br(e($a['observaciones'])) ?></p><?php endif; ?>
</section>

<section class="panel">
    <div class="section-title"><div><p class="eyebrow">Historial técnico</p><h2>Presupuestos ópticos del enlace</h2></div><span><?= count($calculos) ?> cálculo(s)</span></div>
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>Fecha</th><th>Descripción</th><th>Distancia</th><th>Splitters</th><th>Pérdida total</th><th>Potencia Rx</th><th>Margen</th><th>Resultado</th><th>Técnico</th></tr></thead>
            <tbody>
            <?php if (!$calculos): ?><tr><td colspan="9" class="empty">Aún no se ha calculado el enlace de este abonado.</td></tr><?php endif; ?>
            <?php foreach ($calculos as $c): ?>
                <tr>
                    <td><?= e(date('d/m/Y H:i', strtotime($c['fecha']))) ?></td>
                    <td><?= e($c['descripcion']) ?></td>
                    <td><?= e($c['distancia_km']) ?> km</td>
                    <td><?= e($c['splitter_1']) ?> + <?= e($c['splitter_2']) ?></td>
                    <td><?= e($c['perdida_total']) ?> dB</td>
                    <td><strong><?= e($c['potencia_rx']) ?> dBm</strong></td>
                    <td><?= e($c['margen_resultante']) ?> dB</td>
                    <td><span class="result-chip r-<?= e($c['resultado']) ?>"><?= e(OPT_RESULTADOS[$c['resultado']][0]) ?></span></td>
                    <td><?= e($c['tecnico'] ?? '—') ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php
render_footer();
