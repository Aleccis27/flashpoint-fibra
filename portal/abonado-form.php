<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';
require __DIR__ . '/includes/validacion.php';

$user = require_login();

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$planes = db()->query('SELECT id, nombre, bajada_mbps, subida_mbps, precio FROM planes WHERE activo = 1 ORDER BY precio')->fetchAll();
$planIds = array_column($planes, 'id');
$estados = ['pendiente' => 'Pendiente de instalación', 'instalado' => 'Instalado (sin activar)', 'activo' => 'Activo', 'suspendido' => 'Suspendido', 'retirado' => 'Retirado'];
// Suspender o dar de baja a un abonado es una decisión administrativa
const ESTADOS_ADMIN = ['suspendido', 'retirado'];
$esAdmin = $user['rol'] === 'admin';

$data = [
    'identificacion' => '', 'nombres' => '', 'telefono' => '', 'email' => '', 'direccion' => '', 'sector' => '',
    'plan_id' => '', 'nap' => '', 'puerto_nap' => '', 'serial_ont' => '', 'ip_asignada' => '',
    'estado' => 'pendiente', 'fecha_instalacion' => '', 'observaciones' => '',
];
$errors = [];

if ($id > 0) {
    $stmt = db()->prepare('SELECT * FROM abonados WHERE id = ?');
    $stmt->execute([$id]);
    $existing = $stmt->fetch();
    if (!$existing) {
        flash('error', 'El abonado solicitado no existe.');
        redirect('abonados.php');
    }
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        $data = array_merge($data, array_map(fn($v) => (string) $v, array_intersect_key($existing, $data)));
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach ($data as $k => $_) {
        $data[$k] = (string) ($_POST[$k] ?? '');
    }
    $data['identificacion'] = preg_replace('/\D/', '', $data['identificacion']) ?? '';
    $data['nombres'] = limpiar_texto($data['nombres'], 100);
    $data['telefono'] = preg_replace('/\D/', '', $data['telefono']) ?? '';
    $data['email'] = strtolower(trim($data['email']));
    $data['direccion'] = limpiar_texto($data['direccion'], 160);
    $data['sector'] = limpiar_texto($data['sector'], 60);
    $data['nap'] = strtoupper(trim($data['nap']));
    $data['serial_ont'] = strtoupper(trim($data['serial_ont']));
    $data['ip_asignada'] = trim($data['ip_asignada']);
    $data['observaciones'] = trim(mb_substr($data['observaciones'], 0, 1000));

    /* ---- Validación ---- */
    $len = strlen($data['identificacion']);
    if ($len === 10 ? !validar_cedula($data['identificacion']) : ($len === 13 ? !validar_ruc($data['identificacion']) : true)) {
        $errors['identificacion'] = 'Cédula (10 dígitos) o RUC (13 dígitos) no válido: el dígito verificador no coincide.';
    }
    if (!preg_match('/^[\p{L} .\'-]{5,100}$/u', $data['nombres'])) {
        $errors['nombres'] = 'Ingrese nombres y apellidos o razón social (solo letras, 5 a 100 caracteres).';
    }
    if (!validar_telefono($data['telefono'])) {
        $errors['telefono'] = 'Teléfono no válido. Celular 09XXXXXXXX o convencional 0[2-7]XXXXXXX.';
    }
    if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Correo electrónico no válido.';
    }
    if (mb_strlen($data['direccion']) < 8) {
        $errors['direccion'] = 'La dirección debe tener al menos 8 caracteres.';
    }
    if (mb_strlen($data['sector']) < 3) {
        $errors['sector'] = 'Indique el sector o barrio.';
    }
    if (!in_array((int) $data['plan_id'], array_map('intval', $planIds), true)) {
        $errors['plan_id'] = 'Seleccione un plan.';
    }
    if (!validar_nap($data['nap'])) {
        $errors['nap'] = 'Formato de NAP: NAP-XXX-000 (por ejemplo NAP-AMB-012).';
    }
    $puerto = filter_var($data['puerto_nap'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 16]]);
    if ($puerto === false) {
        $errors['puerto_nap'] = 'El puerto de la NAP debe estar entre 1 y 16.';
    }
    $estadoAnterior = $id > 0 ? (string) $existing['estado'] : '';
    if (!isset($estados[$data['estado']])) {
        $errors['estado'] = 'Estado no válido.';
    } elseif (!$esAdmin && $data['estado'] !== $estadoAnterior
        && (in_array($data['estado'], ESTADOS_ADMIN, true) || in_array($estadoAnterior, ESTADOS_ADMIN, true))) {
        $errors['estado'] = 'Solo un administrador puede suspender, retirar o reactivar a un abonado.';
    }
    $requiereEquipo = in_array($data['estado'], ['instalado', 'activo', 'suspendido'], true);
    if ($data['serial_ont'] !== '' && !validar_serial_ont($data['serial_ont'])) {
        $errors['serial_ont'] = 'Serial GPON: 4 letras + 8 hexadecimales (ej. HWTC1A2B3C4D).';
    } elseif ($requiereEquipo && $data['serial_ont'] === '') {
        $errors['serial_ont'] = 'Un abonado instalado o activo debe tener ONT asignada.';
    }
    if ($data['ip_asignada'] !== '' && !validar_ipv4_privada($data['ip_asignada'])) {
        $errors['ip_asignada'] = 'Debe ser una IPv4 privada (10.x, 172.16-31.x o 192.168.x).';
    } elseif ($data['estado'] === 'activo' && $data['ip_asignada'] === '') {
        $errors['ip_asignada'] = 'Un abonado activo necesita una IP asignada.';
    }
    if ($data['fecha_instalacion'] !== '') {
        $f = DateTime::createFromFormat('Y-m-d', $data['fecha_instalacion']);
        if (!$f || $f->format('Y-m-d') !== $data['fecha_instalacion'] || $f > new DateTime('today')) {
            $errors['fecha_instalacion'] = 'Fecha no válida o futura.';
        }
    } elseif ($requiereEquipo) {
        $errors['fecha_instalacion'] = 'Indique la fecha de instalación.';
    }

    /* ---- Unicidad ---- */
    $unique = [
        'identificacion' => 'Ya existe un abonado con esta cédula/RUC.',
        'serial_ont' => 'Esta ONT ya está asignada a otro abonado.',
        'ip_asignada' => 'Esta IP ya está asignada a otro abonado.',
    ];
    foreach ($unique as $field => $msg) {
        if (!isset($errors[$field]) && $data[$field] !== '') {
            $stmt = db()->prepare("SELECT COUNT(*) FROM abonados WHERE $field = ? AND id <> ?");
            $stmt->execute([$data[$field], $id]);
            if ((int) $stmt->fetchColumn() > 0) $errors[$field] = $msg;
        }
    }
    if (!isset($errors['nap']) && !isset($errors['puerto_nap']) && $data['estado'] !== 'retirado') {
        $stmt = db()->prepare("SELECT codigo FROM abonados WHERE nap = ? AND puerto_nap = ? AND estado <> 'retirado' AND id <> ?");
        $stmt->execute([$data['nap'], $puerto, $id]);
        if ($ocupado = $stmt->fetchColumn()) {
            $errors['puerto_nap'] = "El puerto $puerto de {$data['nap']} ya está ocupado por $ocupado.";
        }
    }

    /* ---- Guardar ---- */
    if (!$errors) {
        $values = [
            $data['identificacion'], $data['nombres'], $data['telefono'], $data['email'], $data['direccion'], $data['sector'],
            (int) $data['plan_id'], $data['nap'], $puerto, $data['serial_ont'] ?: null, $data['ip_asignada'] ?: null,
            $data['estado'], $data['fecha_instalacion'] ?: null, $data['observaciones'] ?: null,
        ];
        $cols = 'identificacion=?, nombres=?, telefono=?, email=?, direccion=?, sector=?, plan_id=?, nap=?, puerto_nap=?, serial_ont=?, ip_asignada=?, estado=?, fecha_instalacion=?, observaciones=?';
        if ($id > 0) {
            $values[] = $id;
            db()->prepare("UPDATE abonados SET $cols WHERE id = ?")->execute($values);
            flash('success', 'Datos del abonado actualizados.');
        } else {
            $pdo = db();
            $pdo->beginTransaction();
            $values[] = $user['id'];
            $pdo->prepare("INSERT INTO abonados SET $cols, creado_por=?")->execute($values);
            $id = (int) $pdo->lastInsertId();
            $codigo = sprintf('FP-%06d', $id);
            $pdo->prepare('UPDATE abonados SET codigo = ? WHERE id = ?')->execute([$codigo, $id]);
            $pdo->commit();
            flash('success', "Abonado $codigo registrado correctamente.");
        }
        redirect('abonado.php?id=' . $id);
    }
}

function field_error(array $errors, string $f): string
{
    return isset($errors[$f]) ? '<span class="field-error">' . e($errors[$f]) . '</span>' : '';
}
function inv(array $errors, string $f): string
{
    return isset($errors[$f]) ? ' aria-invalid="true" class="is-invalid"' : '';
}

$titulo = $id > 0 ? 'Editar abonado' : 'Nuevo abonado';
render_header($user, $titulo, 'abonados', 'Aplicación empresarial · Gestión de abonados');
?>
<section class="panel">
    <div class="section-title">
        <div><p class="eyebrow"><?= $id > 0 ? 'Modificación' : 'Registro' ?></p><h2><?= $id > 0 ? e($existing['codigo'] . ' · ' . $existing['nombres']) : 'Datos del nuevo abonado' ?></h2></div>
        <a class="btn btn-ghost" href="<?= $id > 0 ? 'abonado.php?id=' . $id : 'abonados.php' ?>">Cancelar</a>
    </div>
    <?php if ($errors): ?>
        <div class="alert alert-error" role="alert">Revise los <?= count($errors) ?> campo(s) marcados.</div>
    <?php endif; ?>
    <form method="post" class="form-grid" novalidate>
        <?= csrf_field() ?>
        <?php if ($id > 0): ?><input type="hidden" name="id" value="<?= $id ?>"><?php endif; ?>

        <fieldset>
            <legend>Cliente</legend>
            <label>Cédula o RUC<input name="identificacion" inputmode="numeric" maxlength="13" required value="<?= e($data['identificacion']) ?>"<?= inv($errors, 'identificacion') ?>><?= field_error($errors, 'identificacion') ?></label>
            <label>Nombres / razón social<input name="nombres" maxlength="100" required value="<?= e($data['nombres']) ?>"<?= inv($errors, 'nombres') ?>><?= field_error($errors, 'nombres') ?></label>
            <label>Teléfono<input name="telefono" inputmode="tel" maxlength="10" required value="<?= e($data['telefono']) ?>"<?= inv($errors, 'telefono') ?>><?= field_error($errors, 'telefono') ?></label>
            <label>Correo electrónico<input name="email" type="email" maxlength="120" required value="<?= e($data['email']) ?>"<?= inv($errors, 'email') ?>><?= field_error($errors, 'email') ?></label>
            <label class="span-2">Dirección de instalación<input name="direccion" maxlength="160" required value="<?= e($data['direccion']) ?>"<?= inv($errors, 'direccion') ?>><?= field_error($errors, 'direccion') ?></label>
            <label>Sector / barrio<input name="sector" maxlength="60" required value="<?= e($data['sector']) ?>"<?= inv($errors, 'sector') ?> list="sectores"><?= field_error($errors, 'sector') ?></label>
            <datalist id="sectores"><option>Ficoa</option><option>Atocha</option><option>Huachi Chico</option><option>Izamba</option><option>Centro</option><option>La Merced</option><option>Ingahurco</option></datalist>
            <label>Plan contratado
                <select name="plan_id" required<?= inv($errors, 'plan_id') ?>>
                    <option value="">Seleccione…</option>
                    <?php foreach ($planes as $p): ?>
                        <option value="<?= (int) $p['id'] ?>" <?= (int) $data['plan_id'] === (int) $p['id'] ? 'selected' : '' ?>><?= e($p['nombre']) ?> · <?= (int) $p['bajada_mbps'] ?>/<?= (int) $p['subida_mbps'] ?> Mbps · $<?= e($p['precio']) ?></option>
                    <?php endforeach; ?>
                </select><?= field_error($errors, 'plan_id') ?>
            </label>
        </fieldset>

        <fieldset>
            <legend>Red de acceso FTTH</legend>
            <label>Caja NAP<input name="nap" maxlength="11" placeholder="NAP-AMB-012" required value="<?= e($data['nap']) ?>"<?= inv($errors, 'nap') ?>><?= field_error($errors, 'nap') ?></label>
            <label>Puerto NAP (1-16)<input name="puerto_nap" type="number" min="1" max="16" required value="<?= e($data['puerto_nap']) ?>"<?= inv($errors, 'puerto_nap') ?>><?= field_error($errors, 'puerto_nap') ?></label>
            <label>Serial ONT<input name="serial_ont" maxlength="12" placeholder="HWTC1A2B3C4D" value="<?= e($data['serial_ont']) ?>"<?= inv($errors, 'serial_ont') ?>><?= field_error($errors, 'serial_ont') ?></label>
            <label>IP asignada<input name="ip_asignada" maxlength="15" placeholder="10.20.0.15" value="<?= e($data['ip_asignada']) ?>"<?= inv($errors, 'ip_asignada') ?>><?= field_error($errors, 'ip_asignada') ?></label>
            <label>Estado
                <select name="estado"<?= inv($errors, 'estado') ?>>
                    <?php foreach ($estados as $k => $label):
                        $bloqueado = !$esAdmin && in_array($k, ESTADOS_ADMIN, true) && $k !== ($existing['estado'] ?? ''); ?>
                        <option value="<?= $k ?>" <?= $data['estado'] === $k ? 'selected' : '' ?><?= $bloqueado ? ' disabled' : '' ?>><?= $label ?><?= $bloqueado ? ' (solo administrador)' : '' ?></option>
                    <?php endforeach; ?>
                </select><?= field_error($errors, 'estado') ?>
            </label>
            <label>Fecha de instalación<input name="fecha_instalacion" type="date" max="<?= date('Y-m-d') ?>" value="<?= e($data['fecha_instalacion']) ?>"<?= inv($errors, 'fecha_instalacion') ?>><?= field_error($errors, 'fecha_instalacion') ?></label>
            <label class="span-2">Observaciones<textarea name="observaciones" rows="3" maxlength="1000"><?= e($data['observaciones']) ?></textarea></label>
        </fieldset>

        <div class="form-actions span-2">
            <button class="btn btn-primary" type="submit"><?= $id > 0 ? 'Guardar cambios' : 'Registrar abonado' ?></button>
            <small>Reglas: instalado/activo exige ONT y fecha; activo exige IP; un puerto NAP no puede tener dos abonados.</small>
        </div>
    </form>
</section>
<?php
render_footer();
