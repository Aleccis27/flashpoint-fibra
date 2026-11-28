<?php
declare(strict_types=1);

/**
 * FlashPoint Fibra - Núcleo del Portal PICE
 * Sesión segura, conexión MariaDB, CSRF, autenticación y utilidades.
 */

date_default_timezone_set('America/Guayaquil');

const FP_EMPRESA = 'FlashPoint Fibra';
const FP_CONFIG = '/etc/flashpoint/db.php';

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_name('FPSESSID');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/portal/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => !empty($_SERVER['HTTPS']),
    ]);
    session_start();
}

/** Tiempo máximo de inactividad de la sesión (segundos). */
const FP_SESSION_IDLE = 1800;

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    $config = require FP_CONFIG;
    $pdo = new PDO(
        sprintf('mysql:host=%s;dbname=%s;charset=utf8mb4', $config['host'], $config['name']),
        $config['user'],
        $config['pass'],
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
    $pdo->exec("SET time_zone = '-05:00'");
    return $pdo;
}

function client_ip(): string
{
    return substr((string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'), 0, 45);
}

/* ---------- CSRF ---------- */

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void
{
    $sent = (string) ($_POST['csrf'] ?? '');
    if ($sent === '' || !hash_equals(csrf_token(), $sent)) {
        http_response_code(400);
        exit('Solicitud no válida (token CSRF). Recargue la página e intente de nuevo.');
    }
}

/* ---------- Autenticación ---------- */

function current_user(): ?array
{
    if (empty($_SESSION['uid'])) {
        return null;
    }
    if (time() - (int) ($_SESSION['last_seen'] ?? 0) > FP_SESSION_IDLE) {
        session_unset();
        return null;
    }
    $_SESSION['last_seen'] = time();
    return [
        'id' => (int) $_SESSION['uid'],
        'usuario' => (string) $_SESSION['usuario'],
        'nombre' => (string) $_SESSION['nombre'],
        'rol' => (string) $_SESSION['rol'],
    ];
}

function require_login(bool $api = false): array
{
    $user = current_user();
    if ($user !== null) {
        return $user;
    }
    if ($api) {
        http_response_code(401);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => false, 'error' => 'Sesión no iniciada']);
        exit;
    }
    header('Location: login.php?expirado=1');
    exit;
}

function require_role(array $user, string $rol): void
{
    if ($user['rol'] !== $rol) {
        http_response_code(403);
        exit('Acción permitida solo para el rol ' . e($rol) . '.');
    }
}

function log_access(?int $userId, string $usuario, string $evento): void
{
    try {
        $stmt = db()->prepare('INSERT INTO accesos (usuario_id, usuario, evento, ip) VALUES (?, ?, ?, ?)');
        $stmt->execute([$userId, substr($usuario, 0, 30), $evento, client_ip()]);
    } catch (Throwable $e) {
        // El registro de accesos no debe impedir el uso del portal.
    }
}

/* ---------- Mensajes flash ---------- */

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function take_flashes(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}
