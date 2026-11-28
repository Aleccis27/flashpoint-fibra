<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';
require __DIR__ . '/includes/optica.php';

$user = require_login();

$abonadoId = (int) ($_GET['abonado'] ?? $_POST['abonado_id'] ?? 0);
$abonado = null;
if ($abonadoId > 0) {
    $stmt = db()->prepare('SELECT id, codigo, nombres, nap, puerto_nap, sector FROM abonados WHERE id = ?');
    $stmt->execute([$abonadoId]);
    $abonado = $stmt->fetch() ?: null;
    if (!$abonado) $abonadoId = 0;
}

$input = optica_defaults();
if ($abonado) {
    $input['descripcion'] = "OLT → {$abonado['nap']} p{$abonado['puerto_nap']} → {$abonado['codigo']}";
}
$errors = [];
$res = null;

/* ---------- Eliminar cálculo (solo admin) ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'eliminar') {
    csrf_check();
    require_role($user, 'admin');
    db()->prepare('DELETE FROM presupuestos WHERE id = ?')->execute([(int) ($_POST['id'] ?? 0)]);
    flash('success', 'Cálculo eliminado del historial.');
    redirect('presupuesto.php');
}

/* ---------- Calcular / guardar ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($_POST['accion'] ?? '', ['calcular', 'guardar'], true)) {
    csrf_check();
    $input = array_merge($input, array_intersect_key($_POST, $input));
    [$d, $errors, $res] = optica_calcular($input);

    if ($res && $_POST['accion'] === 'guardar') {
        $stmt = db()->prepare('INSERT INTO presupuestos
            (abonado_id, descripcion, potencia_tx, longitud_onda, distancia_km, atenuacion_km, empalmes, perdida_empalme, conectores, perdida_conector,
             splitter_1, splitter_2, perdida_splitters, margen_seguridad, sensibilidad_rx, perdida_fibra, perdida_total, potencia_rx, margen_resultante, resultado, usuario_id)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
        $stmt->execute([
            $abonadoId ?: null, $d['descripcion'], $d['potencia_tx'], $d['longitud_onda'], $d['distancia_km'], $d['atenuacion_km'],
            $d['empalmes'], $d['perdida_empalme'], $d['conectores'], $d['perdida_conector'], $d['splitter_1'], $d['splitter_2'],
            $res['perdida_splitters'], $d['margen_seguridad'], $d['sensibilidad_rx'], $res['perdida_fibra'], $res['perdida_total'],
            $res['potencia_rx'], $res['margen_resultante'], $res['resultado'], $user['id'],
        ]);
        flash('success', 'Cálculo guardado en MariaDB: ' . OPT_RESULTADOS[$res['resultado']][0] . ' (' . $res['potencia_rx'] . ' dBm).');
        redirect($abonadoId ? 'abonado.php?id=' . $abonadoId : 'presupuesto.php');
    }
}

$abonadosLista = db()->query("SELECT id, codigo, nombres FROM abonados WHERE estado <> 'retirado' ORDER BY codigo")->fetchAll();
$historial = db()->query('SELECT pr.*, a.codigo, u.nombre AS tecnico FROM presupuestos pr
    LEFT JOIN abonados a ON a.id = pr.abonado_id LEFT JOIN usuarios u ON u.id = pr.usuario_id
    ORDER BY pr.fecha DESC, pr.id DESC LIMIT 30')->fetchAll();
$resumen = db()->query('SELECT resultado, COUNT(*) FROM presupuestos GROUP BY resultado')->fetchAll(PDO::FETCH_KEY_PAIR);

function err(array $e, string $f): string { return isset($e[$f]) ? '<span class="field-error">' . e($e[$f]) . '</span>' : ''; }
function val(array $in, string $f): string { return e((string) $in[$f]); }

render_header($user, 'Presupuesto óptico GPON', 'presupuesto', 'Aplicación empresarial · Herramienta de ingeniería');
?>
<section class="calc-layout">
    <article class="panel">
        <div class="section-title"><div><p class="eyebrow">Entradas del enlace OLT → ONT</p><h2>Parámetros de la ODN</h2></div></div>
        <?php if ($errors): ?><div class="alert alert-error" role="alert">Corrija los valores marcados.</div><?php endif; ?>
        <form method="post" class="form-grid calc-form" id="calc-form" novalidate>
            <?= csrf_field() ?>
            <label class="span-2">Abonado (opcional)
                <select name="abonado_id" onchange="if(this.value)location.href='presupuesto.php?abonado='+this.value;else location.href='presupuesto.php'">
                    <option value="">— Enlace de diseño sin abonado —</option>
                    <?php foreach ($abonadosLista as $o): ?>
                        <option value="<?= (int) $o['id'] ?>" <?= $abonadoId === (int) $o['id'] ? 'selected' : '' ?>><?= e($o['codigo'] . ' · ' . $o['nombres']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="span-2">Descripción del enlace<input name="descripcion" maxlength="100" required value="<?= val($input, 'descripcion') ?>" placeholder="OLT Ambato → NAP-AMB-012 → cliente"><?= err($errors, 'descripcion') ?></label>
            <label>Potencia Tx OLT (dBm)<input name="potencia_tx" type="number" step="0.01" value="<?= val($input, 'potencia_tx') ?>"><?= err($errors, 'potencia_tx') ?></label>
            <label>Sensibilidad Rx ONT (dBm)<input name="sensibilidad_rx" type="number" step="0.01" value="<?= val($input, 'sensibilidad_rx') ?>"><?= err($errors, 'sensibilidad_rx') ?></label>
            <label>Longitud de onda
                <select name="longitud_onda" id="lambda">
                    <?php foreach (OPT_ATENUACION as $nm => $att): ?>
                        <option value="<?= $nm ?>" data-att="<?= $att ?>" <?= (string) $input['longitud_onda'] === (string) $nm ? 'selected' : '' ?>><?= $nm ?> nm<?= $nm === 1490 ? ' (bajada GPON)' : ($nm === 1310 ? ' (subida GPON)' : ' (video RF)') ?></option>
                    <?php endforeach; ?>
                </select><?= err($errors, 'longitud_onda') ?>
            </label>
            <label>Atenuación (dB/km)<input name="atenuacion_km" id="att" type="number" step="0.001" value="<?= val($input, 'atenuacion_km') ?>"><?= err($errors, 'atenuacion_km') ?></label>
            <label>Distancia (km)<input name="distancia_km" type="number" step="0.001" value="<?= val($input, 'distancia_km') ?>"><?= err($errors, 'distancia_km') ?></label>
            <label>Margen de seguridad (dB)<input name="margen_seguridad" type="number" step="0.01" value="<?= val($input, 'margen_seguridad') ?>"><?= err($errors, 'margen_seguridad') ?></label>
            <label>N.º de empalmes<input name="empalmes" type="number" min="0" value="<?= val($input, 'empalmes') ?>"><?= err($errors, 'empalmes') ?></label>
            <label>Pérdida por empalme (dB)<input name="perdida_empalme" type="number" step="0.01" value="<?= val($input, 'perdida_empalme') ?>"><?= err($errors, 'perdida_empalme') ?></label>
            <label>N.º de conectores<input name="conectores" type="number" min="0" value="<?= val($input, 'conectores') ?>"><?= err($errors, 'conectores') ?></label>
            <label>Pérdida por conector (dB)<input name="perdida_conector" type="number" step="0.01" value="<?= val($input, 'perdida_conector') ?>"><?= err($errors, 'perdida_conector') ?></label>
            <label>Splitter nivel 1 (FDH)
                <select name="splitter_1"><?php foreach (OPT_SPLITTERS as $k => [$l, $loss]): ?><option value="<?= $k ?>" <?= $input['splitter_1'] === $k ? 'selected' : '' ?>><?= $l ?><?= $loss ? " · $loss dB" : '' ?></option><?php endforeach; ?></select><?= err($errors, 'splitter_1') ?>
            </label>
            <label>Splitter nivel 2 (NAP)
                <select name="splitter_2"><?php foreach (OPT_SPLITTERS as $k => [$l, $loss]): ?><option value="<?= $k ?>" <?= $input['splitter_2'] === $k ? 'selected' : '' ?>><?= $l ?><?= $loss ? " · $loss dB" : '' ?></option><?php endforeach; ?></select><?= err($errors, 'splitter_2') ?>
            </label>
            <div class="form-actions span-2">
                <button class="btn" type="submit" name="accion" value="calcular">Calcular</button>
                <button class="btn btn-primary" type="submit" name="accion" value="guardar">Calcular y guardar</button>
            </div>
        </form>
    </article>

    <article class="panel result-panel">
        <div class="section-title"><div><p class="eyebrow">Resultado</p><h2>Balance de potencia</h2></div></div>
        <?php if ($res): [$rl, $rd] = OPT_RESULTADOS[$res['resultado']]; ?>
            <div class="result-hero r-<?= e($res['resultado']) ?>">
                <span><?= e($rl) ?></span>
                <strong><?= e(number_format($res['potencia_rx'], 2)) ?> dBm</strong>
                <small>Potencia recibida en la ONT · margen <?= e(number_format($res['margen_resultante'], 2)) ?> dB</small>
            </div>
            <p class="result-desc"><?= e($rd) ?></p>
            <table class="data-table compact loss-table">
                <tbody>
                <tr><td>Fibra (<?= e((string) $input['distancia_km']) ?> km × <?= e((string) $input['atenuacion_km']) ?> dB/km)</td><td><?= e(number_format($res['perdida_fibra'], 2)) ?> dB</td></tr>
                <tr><td>Empalmes</td><td><?= e(number_format($res['perdida_empalmes'], 2)) ?> dB</td></tr>
                <tr><td>Conectores</td><td><?= e(number_format($res['perdida_conectores'], 2)) ?> dB</td></tr>
                <tr><td>Splitters (<?= e($input['splitter_1']) ?> + <?= e($input['splitter_2']) ?>)</td><td><?= e(number_format($res['perdida_splitters'], 2)) ?> dB</td></tr>
                <tr><td>Margen de seguridad</td><td><?= e(number_format((float) $input['margen_seguridad'], 2)) ?> dB</td></tr>
                <tr class="total"><td>Pérdida total</td><td><?= e(number_format($res['perdida_total'], 2)) ?> dB</td></tr>
                <tr><td>Distancia máxima con esta ODN</td><td><?= e(number_format($res['distancia_maxima_km'], 2)) ?> km</td></tr>
                </tbody>
            </table>
            <?php
            // Barra de potencia: escala de −35 a 0 dBm
            $pos = fn(float $v) => max(0, min(100, ($v + 35) / 35 * 100));
            ?>
            <div class="power-scale" aria-hidden="true">
                <div class="zone" style="left:0;width:<?= $pos((float) $input['sensibilidad_rx']) ?>%"></div>
                <div class="zone ok" style="left:<?= $pos((float) $input['sensibilidad_rx']) ?>%;width:<?= $pos(OPT_SATURACION_RX) - $pos((float) $input['sensibilidad_rx']) ?>%"></div>
                <div class="zone sat" style="left:<?= $pos(OPT_SATURACION_RX) ?>%;right:0"></div>
                <i style="left:<?= $pos($res['potencia_rx']) ?>%"></i>
                <span style="left:0">−35</span><span style="left:<?= $pos((float) $input['sensibilidad_rx']) ?>%"><?= e((string) $input['sensibilidad_rx']) ?></span><span style="left:<?= $pos(OPT_SATURACION_RX) ?>%">−8</span><span style="right:0">0 dBm</span>
            </div>
        <?php else: ?>
            <div class="result-empty">
                <p>Ingrese los parámetros y presione <strong>Calcular</strong>.</p>
                <p class="formula">P<sub>Rx</sub> = P<sub>Tx</sub> − (L·α + N<sub>e</sub>·L<sub>e</sub> + N<sub>c</sub>·L<sub>c</sub> + L<sub>split</sub> + M)</p>
                <ul>
                    <li><b class="result-chip r-optimo">Óptimo</b> margen ≥ 3 dB</li>
                    <li><b class="result-chip r-aceptable">Aceptable</b> margen 0 – 3 dB</li>
                    <li><b class="result-chip r-no_apto">No apto</b> P<sub>Rx</sub> &lt; sensibilidad</li>
                    <li><b class="result-chip r-saturacion">Saturación</b> P<sub>Rx</sub> &gt; −8 dBm</li>
                </ul>
            </div>
        <?php endif; ?>
    </article>
</section>

<section class="panel">
    <div class="section-title">
        <div><p class="eyebrow">Persistencia en MariaDB</p><h2>Historial de cálculos</h2></div>
        <div class="chip-row">
            <?php foreach (OPT_RESULTADOS as $k => [$l]): ?><span class="result-chip r-<?= $k ?>"><?= $l ?>: <?= (int) ($resumen[$k] ?? 0) ?></span><?php endforeach; ?>
        </div>
    </div>
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>Fecha</th><th>Abonado</th><th>Descripción</th><th>λ</th><th>Distancia</th><th>Splitters</th><th>Pérdida</th><th>P Rx</th><th>Resultado</th><th>Técnico</th><?php if ($user['rol'] === 'admin'): ?><th></th><?php endif; ?></tr></thead>
            <tbody>
            <?php if (!$historial): ?><tr><td colspan="11" class="empty">No hay cálculos guardados.</td></tr><?php endif; ?>
            <?php foreach ($historial as $h): ?>
                <tr>
                    <td><?= e(date('d/m H:i', strtotime($h['fecha']))) ?></td>
                    <td><?= $h['codigo'] ? '<a class="code-link" href="abonado.php?id=' . (int) $h['abonado_id'] . '">' . e($h['codigo']) . '</a>' : '<small>Diseño</small>' ?></td>
                    <td><?= e($h['descripcion']) ?></td>
                    <td><?= (int) $h['longitud_onda'] ?></td>
                    <td><?= e($h['distancia_km']) ?> km</td>
                    <td><?= e($h['splitter_1']) ?> + <?= e($h['splitter_2']) ?></td>
                    <td><?= e($h['perdida_total']) ?> dB</td>
                    <td><strong><?= e($h['potencia_rx']) ?></strong></td>
                    <td><span class="result-chip r-<?= e($h['resultado']) ?>"><?= e(OPT_RESULTADOS[$h['resultado']][0]) ?></span></td>
                    <td><?= e($h['tecnico'] ?? '—') ?></td>
                    <?php if ($user['rol'] === 'admin'): ?>
                        <td><form method="post" class="inline" data-confirm="¿Eliminar este cálculo del historial?"><?= csrf_field() ?><input type="hidden" name="accion" value="eliminar"><input type="hidden" name="id" value="<?= (int) $h['id'] ?>"><button class="icon-btn danger" type="submit">Eliminar</button></form></td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<script>
    // Al cambiar la longitud de onda se sugiere la atenuación típica de fibra G.652D
    document.querySelector('#lambda')?.addEventListener('change', e => {
        const att = e.target.selectedOptions[0]?.dataset.att;
        if (att) document.querySelector('#att').value = Number(att).toFixed(3);
    });
</script>
<?php
render_footer();
