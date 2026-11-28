<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

if (current_user() !== null) {
    redirect('index.php');
}

const FP_MAX_FALLOS = 5;      // intentos fallidos permitidos
const FP_VENTANA_MIN = 10;    // ventana de bloqueo en minutos

$error = '';
$usuario = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $usuario = strtolower(trim((string) ($_POST['usuario'] ?? '')));
    $password = (string) ($_POST['password'] ?? '');

    try {
        $stmt = db()->prepare("SELECT COUNT(*) FROM accesos WHERE ip = ? AND evento = 'login_fail' AND fecha > NOW() - INTERVAL ? MINUTE");
        $stmt->execute([client_ip(), FP_VENTANA_MIN]);
        $fallos = (int) $stmt->fetchColumn();

        if ($fallos >= FP_MAX_FALLOS) {
            $error = 'Demasiados intentos fallidos. Espere ' . FP_VENTANA_MIN . ' minutos e intente nuevamente.';
        } elseif ($usuario === '' || $password === '') {
            $error = 'Ingrese usuario y contraseña.';
        } else {
            $stmt = db()->prepare('SELECT id, usuario, nombre, rol, password_hash FROM usuarios WHERE usuario = ? AND activo = 1');
            $stmt->execute([$usuario]);
            $row = $stmt->fetch();

            if ($row && password_verify($password, $row['password_hash'])) {
                session_regenerate_id(true);
                $_SESSION['uid'] = (int) $row['id'];
                $_SESSION['usuario'] = $row['usuario'];
                $_SESSION['nombre'] = $row['nombre'];
                $_SESSION['rol'] = $row['rol'];
                $_SESSION['last_seen'] = time();
                unset($_SESSION['csrf']);
                db()->prepare('UPDATE usuarios SET ultimo_acceso = NOW() WHERE id = ?')->execute([$row['id']]);
                log_access((int) $row['id'], $row['usuario'], 'login_ok');
                flash('success', 'Bienvenido, ' . $row['nombre'] . '.');
                redirect('index.php');
            }
            log_access(null, $usuario, 'login_fail');
            $error = 'Usuario o contraseña incorrectos.';
        }
    } catch (Throwable $e) {
        $error = 'No fue posible conectar con la base de datos.';
    }
}
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Iniciar sesión | FlashPoint Fibra</title>
    <link rel="icon" href="img/flashpoint-mark.svg" type="image/svg+xml">
    <link rel="stylesheet" href="css/estilos.css?v=3.0.0">
    <link rel="stylesheet" href="css/flashpoint.css?v=3.0.0">
</head>
<body class="login-page">
<main class="login-wrap">
    <section class="login-brand" aria-hidden="true">
        <img src="img/flashpoint-mark.svg" alt="" width="72" height="72">
        <h1>FlashPoint <span>Fibra</span></h1>
        <p>Centro de Operaciones de Red. Monitoreo de infraestructura, gestión de abonados FTTH y telefonía IP corporativa.</p>
        <ul>
            <li>Monitoreo en tiempo real de flashpoint-srv</li>
            <li>Gestión de abonados y presupuesto óptico GPON</li>
            <li>Directorio y centrales Issabel</li>
        </ul>
    </section>
    <section class="login-card">
        <p class="eyebrow">Portal PICE · Acceso restringido</p>
        <h2>Iniciar sesión</h2>
        <?php if (isset($_GET['expirado'])): ?>
            <div class="alert alert-info">Inicie sesión para continuar.</div>
        <?php elseif (isset($_GET['salida'])): ?>
            <div class="alert alert-success">Sesión cerrada correctamente.</div>
        <?php endif; ?>
        <?php if ($error !== ''): ?>
            <div class="alert alert-error" role="alert"><?= e($error) ?></div>
        <?php endif; ?>
        <form method="post" autocomplete="on" novalidate>
            <?= csrf_field() ?>
            <label for="usuario">Usuario</label>
            <input id="usuario" name="usuario" type="text" maxlength="30" required autofocus value="<?= e($usuario) ?>" autocomplete="username">
            <label for="password">Contraseña</label>
            <input id="password" name="password" type="password" maxlength="128" required autocomplete="current-password">
            <button type="submit" class="btn btn-primary btn-block">Ingresar</button>
        </form>
        <a class="login-back" href="../wordpress/">← Volver al sitio de FlashPoint</a>
    </section>
</main>
</body>
</html>
