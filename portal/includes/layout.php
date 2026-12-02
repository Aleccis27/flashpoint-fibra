<?php
declare(strict_types=1);

/** Cabecera compartida del portal: barra lateral, barra superior y mensajes. */
function render_header(array $user, string $title, string $active, string $eyebrow = 'FlashPoint Fibra · Centro de Operaciones'): void
{
    $nav = [
        'dashboard' => ['index.php', '01', 'Dashboard'],
        'servicios' => ['index.php#servicios', '02', 'Servicios'],
        'telefonia' => ['index.php#telefonia', '03', 'Telefonía IP'],
        'directorio' => ['directorio.php', '04', 'Directorio'],
        'abonados' => ['abonados.php', '05', 'Abonados FTTH'],
        'presupuesto' => ['presupuesto.php', '06', 'Presupuesto óptico'],
        'mensajes' => ['mensajes.php', '07', 'Solicitudes web'],
        'usuarios' => ['usuarios.php', '08', 'Usuarios y accesos'],
    ];
    // Secciones reservadas al administrador: el técnico no las ve en el menú
    if ($user['rol'] !== 'admin') {
        unset($nav['mensajes'], $nav['usuarios']);
    }
    $pending = 0;
    if ($user['rol'] === 'admin') {
        try {
            $pending = (int) db()->query("SELECT COUNT(*) FROM contactos WHERE estado = 'nuevo'")->fetchColumn();
        } catch (Throwable $e) {
        }
    }
    ?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Portal empresarial de FlashPoint Fibra">
    <title><?= e($title) ?> | FlashPoint Fibra</title>
    <link rel="icon" href="img/flashpoint-mark.svg" type="image/svg+xml">
    <link rel="stylesheet" href="css/estilos.css?v=3.0.0">
    <link rel="stylesheet" href="css/flashpoint.css?v=3.0.0">
    <link rel="stylesheet" href="css/telefonia.css?v=1.0.0">
</head>
<body>
<a class="skip-link" href="#contenido">Saltar al contenido</a>
<div class="app-shell">
    <aside class="sidebar">
        <a class="brand" href="index.php" aria-label="FlashPoint Fibra - Centro de Operaciones">
            <img class="brand-logo" src="img/flashpoint-mark.svg" alt="" width="46" height="46">
            <span><strong>FLASHPOINT</strong><small>FIBRA · NOC</small></span>
        </a>
        <nav aria-label="Navegación del portal">
            <?php foreach ($nav as $key => [$href, $num, $label]): ?>
                <a class="<?= $key === $active ? 'active' : '' ?>" href="<?= e($href) ?>"><span><?= $num ?></span><?= e($label) ?>
                    <?php if ($key === 'mensajes' && $pending > 0): ?><em class="nav-count"><?= $pending ?></em><?php endif; ?>
                </a>
            <?php endforeach; ?>
        </nav>
        <div class="sidebar-user">
            <div class="avatar"><?= e(mb_strtoupper(mb_substr($user['nombre'], 0, 1))) ?></div>
            <div><strong><?= e($user['nombre']) ?></strong><small><?= e($user['usuario']) ?> · <?= $user['rol'] === 'admin' ? 'Administrador' : 'Técnico' ?></small></div>
            <form method="post" action="logout.php"><?= csrf_field() ?><button type="submit" class="logout-btn" title="Cerrar sesión" aria-label="Cerrar sesión">⏻</button></form>
        </div>
    </aside>

    <div class="workspace">
        <header class="topbar">
            <div><p class="eyebrow"><?= e($eyebrow) ?></p><h1><?= e($title) ?></h1></div>
            <div class="topbar-actions">
                <div class="clock"><strong id="hora">--:--:--</strong><span id="fecha">Ambato, Ecuador</span></div>
                <a class="site-link" href="../wordpress/">Sitio web</a>
            </div>
        </header>
        <main id="contenido">
            <?php foreach (take_flashes() as $f): ?>
                <div class="alert alert-<?= e($f['type']) ?>" role="status"><?= e($f['message']) ?></div>
            <?php endforeach; ?>
    <?php
}

function render_footer(array $scripts = []): void
{
    ?>
        </main>
        <footer><span>FlashPoint Fibra · Alexis Campos y Andrés Cisneros</span><span>Portal PICE · Rocky Linux · Apache · PHP · MariaDB</span></footer>
    </div>
</div>
<script src="js/common.js?v=3.0.0"></script>
<?php foreach ($scripts as $src): ?>
<script src="<?= e($src) ?>"></script>
<?php endforeach; ?>
</body>
</html>
    <?php
}
