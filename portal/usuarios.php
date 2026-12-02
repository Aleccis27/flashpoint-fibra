<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';

$user = require_login();
require_role($user, 'admin'); // Auditoría de accesos: solo administrador

/* Activar o desactivar una cuenta (nunca la propia) */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'activo') {
    csrf_check();
    $id = (int) ($_POST['id'] ?? 0);
    if ($id === $user['id']) {
        flash('error', 'No puede desactivar su propia cuenta.');
    } else {
        $stmt = db()->prepare('UPDATE usuarios SET activo = 1 - activo WHERE id = ?');
        $stmt->execute([$id]);
        flash('success', 'Estado de la cuenta actualizado.');
    }
    redirect('usuarios.php');
}

$usuarios = db()->query("SELECT u.id, u.usuario, u.nombre, u.rol, u.activo, u.ultimo_acceso, u.creado,
        (SELECT COUNT(*) FROM accesos a WHERE a.usuario = u.usuario AND a.evento = 'login_ok') AS ingresos,
        (SELECT COUNT(*) FROM accesos a WHERE a.usuario = u.usuario AND a.evento = 'login_fail' AND a.fecha > NOW() - INTERVAL 7 DAY) AS fallos
    FROM usuarios u ORDER BY u.rol, u.usuario")->fetchAll();

$filtro = (string) ($_GET['evento'] ?? '');
$eventos = ['login_ok' => ['Inicio de sesión', 'online'], 'logout' => ['Cierre de sesión', 'lab'], 'login_fail' => ['Intento fallido', 'offline']];
if (isset($eventos[$filtro])) {
    $stmt = db()->prepare('SELECT fecha, usuario, evento, ip FROM accesos WHERE evento = ? ORDER BY id DESC LIMIT 40');
    $stmt->execute([$filtro]);
} else {
    $filtro = '';
    $stmt = db()->query('SELECT fecha, usuario, evento, ip FROM accesos ORDER BY id DESC LIMIT 40');
}
$accesos = $stmt->fetchAll();
$resumen = db()->query("SELECT
        SUM(evento = 'login_ok' AND fecha > NOW() - INTERVAL 1 DAY) AS hoy,
        SUM(evento = 'login_fail' AND fecha > NOW() - INTERVAL 1 DAY) AS fallos,
        COUNT(DISTINCT CASE WHEN fecha > NOW() - INTERVAL 7 DAY THEN ip END) AS ips
    FROM accesos")->fetch();

render_header($user, 'Usuarios y accesos', 'usuarios', 'Seguridad · Solo administrador');
?>
<section class="kpi-row">
    <article class="kpi"><span>Cuentas del portal</span><strong><?= count($usuarios) ?></strong></article>
    <article class="kpi"><span>Inicios de sesión (24 h)</span><strong><?= (int) $resumen['hoy'] ?></strong></article>
    <article class="kpi"><span>Intentos fallidos (24 h)</span><strong><?= (int) $resumen['fallos'] ?></strong></article>
    <article class="kpi"><span>IP distintas (7 días)</span><strong><?= (int) $resumen['ips'] ?></strong></article>
</section>

<section class="panel">
    <div class="section-title">
        <div><p class="eyebrow">Roles y permisos</p><h2>Cuentas del portal</h2></div>
        <span class="table-note">Alta y cambio de contraseña: <code>tools/fp-usuario.sh</code> en el servidor</span>
    </div>
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>Usuario</th><th>Nombre</th><th>Rol</th><th>Estado</th><th>Último acceso</th><th>Ingresos</th><th>Fallos (7 d)</th><th class="actions">Acción</th></tr></thead>
            <tbody>
            <?php foreach ($usuarios as $u): ?>
                <tr>
                    <td><strong><?= e($u['usuario']) ?></strong></td>
                    <td><?= e($u['nombre']) ?></td>
                    <td><span class="table-status <?= $u['rol'] === 'admin' ? 'busy' : 'lab' ?>"><?= $u['rol'] === 'admin' ? 'Administrador' : 'Técnico' ?></span></td>
                    <td><span class="table-status <?= $u['activo'] ? 'online' : 'offline' ?>"><?= $u['activo'] ? 'Activa' : 'Desactivada' ?></span></td>
                    <td><?= $u['ultimo_acceso'] ? e(date('d/m/Y H:i', strtotime($u['ultimo_acceso']))) : '—' ?></td>
                    <td><?= (int) $u['ingresos'] ?></td>
                    <td><?= (int) $u['fallos'] ?></td>
                    <td class="actions">
                        <?php if ((int) $u['id'] !== $user['id']): ?>
                            <form method="post" class="inline" data-confirm="¿<?= $u['activo'] ? 'Desactivar' : 'Activar' ?> la cuenta de <?= e($u['usuario']) ?>?">
                                <?= csrf_field() ?><input type="hidden" name="accion" value="activo"><input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                                <button class="icon-btn <?= $u['activo'] ? 'danger' : '' ?>" type="submit"><?= $u['activo'] ? 'Desactivar' : 'Activar' ?></button>
                            </form>
                        <?php else: ?><small>Su cuenta</small><?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="table-wrap" style="margin-top:16px">
        <table class="data-table compact">
            <thead><tr><th>Permiso</th><th>Administrador</th><th>Técnico</th></tr></thead>
            <tbody>
                <tr><td>Dashboard, servicios, telefonía y directorio</td><td>Sí</td><td>Sí</td></tr>
                <tr><td>Registrar y editar abonados · presupuesto óptico</td><td>Sí</td><td>Sí</td></tr>
                <tr><td>Suspender, retirar o reactivar abonados</td><td>Sí</td><td>No</td></tr>
                <tr><td>Eliminar abonados y cálculos</td><td>Sí</td><td>No</td></tr>
                <tr><td>Solicitudes web (área comercial)</td><td>Sí</td><td>No</td></tr>
                <tr><td>Usuarios y registro de accesos</td><td>Sí</td><td>No</td></tr>
            </tbody>
        </table>
    </div>
</section>

<section class="panel">
    <div class="section-title">
        <div><p class="eyebrow">Auditoría · tabla accesos</p><h2>Registro de accesos</h2></div>
        <div class="chip-row">
            <a class="chip <?= $filtro === '' ? 'on' : '' ?>" href="usuarios.php">Todos</a>
            <?php foreach ($eventos as $k => [$l]): ?><a class="chip <?= $filtro === $k ? 'on' : '' ?>" href="?evento=<?= $k ?>"><?= $l ?></a><?php endforeach; ?>
        </div>
    </div>
    <div class="table-wrap">
        <table class="data-table compact">
            <thead><tr><th>Fecha</th><th>Usuario</th><th>Evento</th><th>Dirección IP</th></tr></thead>
            <tbody>
            <?php if (!$accesos): ?><tr><td colspan="4" class="empty">Sin registros.</td></tr><?php endif; ?>
            <?php foreach ($accesos as $a): [$l, $c] = $eventos[$a['evento']]; ?>
                <tr>
                    <td><?= e(date('d/m/Y H:i:s', strtotime($a['fecha']))) ?></td>
                    <td><?= e($a['usuario']) ?></td>
                    <td><span class="table-status <?= $c ?>"><?= $l ?></span></td>
                    <td><?= e($a['ip']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <p class="table-note">Las últimas 40 entradas. Cinco intentos fallidos desde una misma IP bloquean el acceso durante 10 minutos.</p>
</section>
<?php
render_footer();
