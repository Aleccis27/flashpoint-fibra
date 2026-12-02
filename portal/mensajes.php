<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';

$user = require_login();
require_role($user, 'admin'); // Solicitudes comerciales: solo administrador
$estados = ['nuevo' => ['Nuevo', 'planned'], 'en_gestion' => ['En gestión', 'lab'], 'atendido' => ['Atendido', 'online']];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = (int) ($_POST['id'] ?? 0);
    $accion = (string) ($_POST['accion'] ?? '');
    if ($accion === 'estado' && isset($estados[$_POST['estado'] ?? ''])) {
        db()->prepare('UPDATE contactos SET estado = ? WHERE id = ?')->execute([$_POST['estado'], $id]);
        flash('success', 'Solicitud actualizada a "' . $estados[$_POST['estado']][0] . '".');
    } elseif ($accion === 'eliminar') {
        require_role($user, 'admin');
        db()->prepare('DELETE FROM contactos WHERE id = ?')->execute([$id]);
        flash('success', 'Solicitud eliminada.');
    }
    redirect('mensajes.php' . (isset($_GET['estado']) ? '?estado=' . urlencode((string) $_GET['estado']) : ''));
}

$filtro = (string) ($_GET['estado'] ?? '');
if (isset($estados[$filtro])) {
    $stmt = db()->prepare('SELECT * FROM contactos WHERE estado = ? ORDER BY creado DESC LIMIT 200');
    $stmt->execute([$filtro]);
} else {
    $filtro = '';
    $stmt = db()->query('SELECT * FROM contactos ORDER BY creado DESC LIMIT 200');
}
$mensajes = $stmt->fetchAll();
$conteo = db()->query('SELECT estado, COUNT(*) FROM contactos GROUP BY estado')->fetchAll(PDO::FETCH_KEY_PAIR);

render_header($user, 'Solicitudes web', 'mensajes', 'Sitio corporativo · Formulario de contacto');
?>
<section class="panel">
    <div class="section-title">
        <div><p class="eyebrow">Recibidas desde el WordPress de FlashPoint</p><h2>Bandeja de solicitudes</h2></div>
        <div class="chip-row">
            <a class="chip <?= $filtro === '' ? 'on' : '' ?>" href="mensajes.php">Todas (<?= array_sum($conteo) ?>)</a>
            <?php foreach ($estados as $k => [$l]): ?>
                <a class="chip <?= $filtro === $k ? 'on' : '' ?>" href="?estado=<?= $k ?>"><?= $l ?> (<?= (int) ($conteo[$k] ?? 0) ?>)</a>
            <?php endforeach; ?>
        </div>
    </div>
    <?php if (!$mensajes): ?>
        <p class="empty">No hay solicitudes<?= $filtro ? ' en este estado' : '' ?>. Pruebe el formulario en <a href="../wordpress/?page_id=22">Contacto</a>.</p>
    <?php endif; ?>
    <div class="message-list">
        <?php foreach ($mensajes as $m): [$l, $c] = $estados[$m['estado']]; ?>
            <article class="message-card">
                <header>
                    <div><strong><?= e($m['nombre']) ?></strong><small><a href="mailto:<?= e($m['email']) ?>"><?= e($m['email']) ?></a><?= $m['telefono'] ? ' · ' . e($m['telefono']) : '' ?><?= $m['sector'] ? ' · ' . e($m['sector']) : '' ?></small></div>
                    <div class="msg-meta"><span class="table-status <?= $c ?>"><?= $l ?></span><time><?= e(date('d/m/Y H:i', strtotime($m['creado']))) ?></time></div>
                </header>
                <p class="msg-service">Interés: <b><?= e($m['servicio']) ?></b></p>
                <p><?= nl2br(e($m['mensaje'])) ?></p>
                <footer>
                    <form method="post" class="inline">
                        <?= csrf_field() ?><input type="hidden" name="accion" value="estado"><input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
                        <select name="estado" aria-label="Cambiar estado"><?php foreach ($estados as $k => [$el]): ?><option value="<?= $k ?>" <?= $m['estado'] === $k ? 'selected' : '' ?>><?= $el ?></option><?php endforeach; ?></select>
                        <button class="icon-btn" type="submit">Actualizar</button>
                    </form>
                    <a class="icon-btn" href="abonado-form.php" title="Registrar como abonado">Convertir en abonado</a>
                    <?php if ($user['rol'] === 'admin'): ?>
                        <form method="post" class="inline" data-confirm="¿Eliminar la solicitud de <?= e($m['nombre']) ?>?"><?= csrf_field() ?><input type="hidden" name="accion" value="eliminar"><input type="hidden" name="id" value="<?= (int) $m['id'] ?>"><button class="icon-btn danger" type="submit">Eliminar</button></form>
                    <?php endif; ?>
                </footer>
            </article>
        <?php endforeach; ?>
    </div>
</section>
<?php
render_footer();
