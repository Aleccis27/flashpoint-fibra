<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';

$user = require_login();

const ESTADOS = [
    'pendiente' => ['Pendiente', 'planned'],
    'instalado' => ['Instalado', 'lab'],
    'activo' => ['Activo', 'online'],
    'suspendido' => ['Suspendido', 'offline'],
    'retirado' => ['Retirado', 'muted'],
];

/* ---------- Eliminación (solo administrador) ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'eliminar') {
    csrf_check();
    require_role($user, 'admin');
    $id = (int) ($_POST['id'] ?? 0);
    $stmt = db()->prepare('SELECT codigo, nombres FROM abonados WHERE id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if ($row) {
        db()->prepare('DELETE FROM abonados WHERE id = ?')->execute([$id]);
        flash('success', "Abonado {$row['codigo']} ({$row['nombres']}) eliminado.");
    } else {
        flash('error', 'El abonado no existe.');
    }
    redirect('abonados.php');
}

/* ---------- Filtros ---------- */
$q = trim((string) ($_GET['q'] ?? ''));
$estado = (string) ($_GET['estado'] ?? '');
$where = [];
$params = [];
if ($q !== '') {
    $where[] = '(a.nombres LIKE ? OR a.identificacion LIKE ? OR a.codigo LIKE ? OR a.nap LIKE ? OR a.sector LIKE ? OR a.serial_ont LIKE ?)';
    array_push($params, ...array_fill(0, 6, '%' . $q . '%'));
}
if (isset(ESTADOS[$estado])) {
    $where[] = 'a.estado = ?';
    $params[] = $estado;
}
$sql = "SELECT a.*, p.nombre AS plan, p.precio,
        (SELECT pr.resultado FROM presupuestos pr WHERE pr.abonado_id = a.id ORDER BY pr.fecha DESC, pr.id DESC LIMIT 1) AS ultimo_resultado,
        (SELECT pr.potencia_rx FROM presupuestos pr WHERE pr.abonado_id = a.id ORDER BY pr.fecha DESC, pr.id DESC LIMIT 1) AS ultima_rx
        FROM abonados a JOIN planes p ON p.id = a.plan_id"
    . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
    . ' ORDER BY a.creado DESC LIMIT 200';
$stmt = db()->prepare($sql);
$stmt->execute($params);
$abonados = $stmt->fetchAll();

$conteo = db()->query('SELECT estado, COUNT(*) AS n FROM abonados GROUP BY estado')->fetchAll(PDO::FETCH_KEY_PAIR);
$totalTodos = array_sum($conteo);
$ingreso = (float) db()->query("SELECT COALESCE(SUM(p.precio),0) FROM abonados a JOIN planes p ON p.id=a.plan_id WHERE a.estado='activo'")->fetchColumn();

render_header($user, 'Abonados FTTH', 'abonados', 'Aplicación empresarial · Gestión de abonados');
?>
<section class="kpi-row">
    <article class="kpi"><span>Total registrados</span><strong><?= $totalTodos ?></strong></article>
    <article class="kpi"><span>Activos</span><strong><?= (int) ($conteo['activo'] ?? 0) ?></strong></article>
    <article class="kpi"><span>Por instalar</span><strong><?= (int) (($conteo['pendiente'] ?? 0) + ($conteo['instalado'] ?? 0)) ?></strong></article>
    <article class="kpi"><span>Ingreso mensual</span><strong>$<?= number_format($ingreso, 2) ?></strong></article>
</section>

<section class="panel">
    <div class="section-title">
        <div><p class="eyebrow">Registro · consulta · modificación · eliminación</p><h2>Cartera de abonados</h2></div>
        <a class="btn btn-primary" href="abonado-form.php">+ Nuevo abonado</a>
    </div>

    <form class="filter-bar" method="get">
        <input type="search" name="q" value="<?= e($q) ?>" placeholder="Buscar por nombre, cédula/RUC, código, NAP, sector o serial ONT" aria-label="Buscar">
        <select name="estado" aria-label="Filtrar por estado">
            <option value="">Todos los estados</option>
            <?php foreach (ESTADOS as $k => [$label]): ?>
                <option value="<?= $k ?>" <?= $estado === $k ? 'selected' : '' ?>><?= $label ?> (<?= (int) ($conteo[$k] ?? 0) ?>)</option>
            <?php endforeach; ?>
        </select>
        <button class="btn" type="submit">Filtrar</button>
        <?php if ($q !== '' || $estado !== ''): ?><a class="btn btn-ghost" href="abonados.php">Limpiar</a><?php endif; ?>
    </form>

    <div class="table-wrap">
        <table class="data-table">
            <thead>
            <tr><th>Código</th><th>Abonado</th><th>Plan</th><th>NAP / puerto</th><th>Sector</th><th>Estado</th><th>Último enlace</th><th class="actions">Acciones</th></tr>
            </thead>
            <tbody>
            <?php if (!$abonados): ?>
                <tr><td colspan="8" class="empty">No hay abonados<?= $q !== '' || $estado !== '' ? ' que coincidan con el filtro' : ' registrados todavía' ?>.</td></tr>
            <?php endif; ?>
            <?php foreach ($abonados as $a): [$lbl, $cls] = ESTADOS[$a['estado']]; ?>
                <tr>
                    <td><a class="code-link" href="abonado.php?id=<?= (int) $a['id'] ?>"><?= e($a['codigo']) ?></a></td>
                    <td><strong><?= e($a['nombres']) ?></strong><small><?= e($a['identificacion']) ?> · <?= e($a['telefono']) ?></small></td>
                    <td><?= e($a['plan']) ?><small>$<?= e(number_format((float) $a['precio'], 2)) ?>/mes</small></td>
                    <td><?= e($a['nap']) ?><small>Puerto <?= (int) $a['puerto_nap'] ?></small></td>
                    <td><?= e($a['sector']) ?></td>
                    <td><span class="table-status <?= $cls ?>"><?= $lbl ?></span></td>
                    <td>
                        <?php if ($a['ultimo_resultado']): ?>
                            <span class="result-chip r-<?= e($a['ultimo_resultado']) ?>"><?= e(number_format((float) $a['ultima_rx'], 2)) ?> dBm</span>
                        <?php else: ?>
                            <a class="muted-link" href="presupuesto.php?abonado=<?= (int) $a['id'] ?>">Calcular</a>
                        <?php endif; ?>
                    </td>
                    <td class="actions">
                        <a class="icon-btn" href="abonado.php?id=<?= (int) $a['id'] ?>" title="Ver detalle">Ver</a>
                        <a class="icon-btn" href="abonado-form.php?id=<?= (int) $a['id'] ?>" title="Editar">Editar</a>
                        <?php if ($user['rol'] === 'admin'): ?>
                            <form method="post" class="inline" data-confirm="¿Eliminar definitivamente al abonado <?= e($a['codigo']) ?> (<?= e($a['nombres']) ?>)? Sus cálculos de enlace se conservarán sin asociar.">
                                <?= csrf_field() ?><input type="hidden" name="accion" value="eliminar"><input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
                                <button class="icon-btn danger" type="submit">Eliminar</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <p class="table-note"><?= count($abonados) ?> resultado(s). <?= $user['rol'] !== 'admin' ? 'La eliminación de abonados está reservada al rol administrador.' : '' ?></p>
</section>
<?php
render_footer();
