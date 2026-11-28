<?php
// FlashPoint - Genera sql/demo.sql con abonados ficticios y cédulas válidas.
// Uso: php tools/generar-demo.php > sql/demo.sql && mysql flashpoint < sql/demo.sql
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/../includes/validacion.php';

function cedula(string $base9): string
{
    for ($d = 0; $d <= 9; $d++) {
        if (validar_cedula($base9 . $d)) return $base9 . $d;
    }
    throw new RuntimeException('sin dígito');
}

$rows = [
    ['180412345', 'María Fernanda López Sánchez', '0987654321', 'mflopez@correo.ec', 'Av. Los Guaytambos y La Delicia', 'Ficoa', 2, 'NAP-AMB-001', 1, 'HWTC1A2B3C4D', '10.20.0.11', 'activo', '-40 days'],
    ['180523456', 'Carlos Andrés Villacís Mora', '0991234567', 'cvillacis@correo.ec', 'Calle Bolívar 05-12 y Quito', 'Centro', 1, 'NAP-AMB-001', 2, 'ZTEG00A1B2C3', '10.20.0.12', 'activo', '-25 days'],
    ['180634567', 'Gabriela Estefanía Núñez Paredes', '0998877665', 'gnunez@correo.ec', 'Av. Atahualpa y Pasaje Los Andes', 'Huachi Chico', 3, 'NAP-AMB-004', 1, 'HWTC5E6F7A8B', '10.20.0.21', 'activo', '-12 days'],
    ['180745678', 'Jorge Luis Toapanta Chicaiza', '032845123', 'jtoapanta@correo.ec', 'Barrio La Libertad, calle Los Pinos', 'Izamba', 1, 'NAP-AMB-007', 3, 'ZTEG11D4E5F6', null, 'instalado', '-2 days'],
    ['180256789', 'Panadería Dulce Hogar Cía. Ltda.', '0984561237', 'ventas@dulcehogar.ec', 'Av. Cevallos y Montalvo, local 3', 'Centro', 4, 'NAP-AMB-002', 5, 'HWTC9C0D1E2F', '10.20.1.5', 'activo', '-60 days'],
    ['180367890', 'Andrea Paola Guevara Ríos', '0976543210', 'apguevara@correo.ec', 'Urbanización Las Orquídeas casa 14', 'Atocha', 2, 'NAP-AMB-009', 2, null, null, 'pendiente', null],
];

echo "-- Datos de demostración FlashPoint (ficticios)\nSET NAMES utf8mb4;\n";
foreach ($rows as [$base, $nom, $tel, $mail, $dir, $sec, $plan, $nap, $pto, $ser, $ip, $est, $fecha]) {
    $ced = cedula($base) . (str_contains($nom, 'Ltda') ? '001' : ''); // negocio: RUC persona natural
    $f = $fecha ? "'" . date('Y-m-d', strtotime($fecha)) . "'" : 'NULL';
    $q = fn($v) => $v === null ? 'NULL' : "'" . addslashes($v) . "'";
    echo "INSERT IGNORE INTO abonados (identificacion, nombres, telefono, email, direccion, sector, plan_id, nap, puerto_nap, serial_ont, ip_asignada, estado, fecha_instalacion) VALUES "
        . "('$ced', {$q($nom)}, '$tel', '$mail', {$q($dir)}, '$sec', $plan, '$nap', $pto, {$q($ser)}, {$q($ip)}, '$est', $f);\n";
}
echo "UPDATE abonados SET codigo = CONCAT('FP-', LPAD(id, 6, '0')) WHERE codigo IS NULL;\n";
