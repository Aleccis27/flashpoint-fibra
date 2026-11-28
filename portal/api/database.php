<?php
declare(strict_types=1);

/** FlashPoint - Indicadores de negocio consultados en MariaDB. */
require dirname(__DIR__) . '/includes/bootstrap.php';
require_login(true);
session_write_close();

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

try {
    $pdo = db();
    $abonados = $pdo->query("SELECT
            COUNT(*) AS total,
            SUM(estado = 'activo') AS activos,
            SUM(estado IN ('pendiente','instalado')) AS en_proceso,
            SUM(estado = 'suspendido') AS suspendidos
        FROM abonados WHERE estado <> 'retirado'")->fetch();
    $ingresos = (float) $pdo->query("SELECT COALESCE(SUM(p.precio),0) FROM abonados a JOIN planes p ON p.id = a.plan_id WHERE a.estado = 'activo'")->fetchColumn();
    $mensajes = (int) $pdo->query("SELECT COUNT(*) FROM contactos WHERE estado = 'nuevo'")->fetchColumn();

    echo json_encode([
        'ok' => true,
        'abonados' => array_map('intval', $abonados),
        'ingreso_mensual' => round($ingresos, 2),
        'mensajes_nuevos' => $mensajes,
    ]);
} catch (Throwable $e) {
    http_response_code(503);
    echo json_encode(['ok' => false, 'error' => 'Base de datos no disponible']);
}
