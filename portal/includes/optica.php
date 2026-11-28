<?php
declare(strict_types=1);

/**
 * FlashPoint - Motor de cálculo de presupuesto óptico GPON (ITU-T G.984).
 *
 * Pérdida total = L·α + Ne·Le + Nc·Lc + Ls1 + Ls2 + Margen
 * Potencia Rx   = Ptx − Pérdida total
 * Margen        = Prx − Sensibilidad Rx
 */

const OPT_ATENUACION = [1310 => 0.35, 1490 => 0.25, 1550 => 0.22]; // dB/km típicos G.652D
const OPT_SPLITTERS = [
    'none' => ['Sin splitter', 0.0],
    '1:2' => ['1:2', 3.7],
    '1:4' => ['1:4', 7.3],
    '1:8' => ['1:8', 10.5],
    '1:16' => ['1:16', 13.7],
    '1:32' => ['1:32', 17.1],
    '1:64' => ['1:64', 20.5],
];
const OPT_SATURACION_RX = -8.0;  // ONT clase B+: potencia máxima de recepción (dBm)

const OPT_RESULTADOS = [
    'optimo' => ['Óptimo', 'Enlace con margen ≥ 3 dB. Instalación aprobada.'],
    'aceptable' => ['Aceptable', 'Margen entre 0 y 3 dB. Funciona, pero conviene revisar empalmes y conectores.'],
    'no_apto' => ['No apto', 'La potencia recibida está por debajo de la sensibilidad de la ONT. Rediseñar el tramo.'],
    'saturacion' => ['Saturación', 'Potencia recibida mayor a −8 dBm. Instalar un atenuador para no dañar la ONT.'],
];

/** Valores por defecto de una ODN típica de FlashPoint (OLT clase B+ hacia ONT). */
function optica_defaults(): array
{
    return [
        'descripcion' => '',
        'potencia_tx' => '3.00',
        'longitud_onda' => '1490',
        'distancia_km' => '2.500',
        'atenuacion_km' => '0.250',
        'empalmes' => '4',
        'perdida_empalme' => '0.10',
        'conectores' => '4',
        'perdida_conector' => '0.30',
        'splitter_1' => '1:8',
        'splitter_2' => '1:8',
        'margen_seguridad' => '3.00',
        'sensibilidad_rx' => '-28.00',
    ];
}

/**
 * Valida las entradas y calcula. Devuelve [datos_normalizados, errores, resultado|null].
 */
function optica_calcular(array $in): array
{
    $errors = [];
    $num = static function (string $key, float $min, float $max, string $label) use ($in, &$errors): float {
        $raw = str_replace(',', '.', trim((string) ($in[$key] ?? '')));
        if ($raw === '' || !is_numeric($raw)) {
            $errors[$key] = "$label es obligatorio y debe ser numérico.";
            return 0.0;
        }
        $v = (float) $raw;
        if ($v < $min || $v > $max) {
            $errors[$key] = "$label debe estar entre $min y $max.";
        }
        return $v;
    };

    $d = [];
    $d['descripcion'] = trim((string) ($in['descripcion'] ?? ''));
    if (mb_strlen($d['descripcion']) < 3 || mb_strlen($d['descripcion']) > 100) {
        $errors['descripcion'] = 'Describa el enlace (3 a 100 caracteres).';
    }
    $d['potencia_tx'] = $num('potencia_tx', -5, 10, 'La potencia de transmisión');
    $d['longitud_onda'] = (int) ($in['longitud_onda'] ?? 0);
    if (!isset(OPT_ATENUACION[$d['longitud_onda']])) {
        $errors['longitud_onda'] = 'Seleccione 1310, 1490 o 1550 nm.';
    }
    $d['distancia_km'] = $num('distancia_km', 0.01, 60, 'La distancia');
    $d['atenuacion_km'] = $num('atenuacion_km', 0.15, 1, 'La atenuación por km');
    $d['empalmes'] = (int) $num('empalmes', 0, 100, 'El número de empalmes');
    $d['perdida_empalme'] = $num('perdida_empalme', 0, 0.5, 'La pérdida por empalme');
    $d['conectores'] = (int) $num('conectores', 0, 20, 'El número de conectores');
    $d['perdida_conector'] = $num('perdida_conector', 0, 1, 'La pérdida por conector');
    $d['splitter_1'] = (string) ($in['splitter_1'] ?? '');
    $d['splitter_2'] = (string) ($in['splitter_2'] ?? '');
    foreach (['splitter_1' => 'primer nivel', 'splitter_2' => 'segundo nivel'] as $k => $label) {
        if (!isset(OPT_SPLITTERS[$d[$k]])) $errors[$k] = "Splitter de $label no válido.";
    }
    $d['margen_seguridad'] = $num('margen_seguridad', 0, 10, 'El margen de seguridad');
    $d['sensibilidad_rx'] = $num('sensibilidad_rx', -35, -15, 'La sensibilidad de la ONT');

    if ($errors) {
        return [$d, $errors, null];
    }

    $fibra = $d['distancia_km'] * $d['atenuacion_km'];
    $empalmes = $d['empalmes'] * $d['perdida_empalme'];
    $conectores = $d['conectores'] * $d['perdida_conector'];
    $splitters = OPT_SPLITTERS[$d['splitter_1']][1] + OPT_SPLITTERS[$d['splitter_2']][1];
    $total = $fibra + $empalmes + $conectores + $splitters + $d['margen_seguridad'];
    $rx = $d['potencia_tx'] - $total;
    $margen = $rx - $d['sensibilidad_rx'];

    if ($rx > OPT_SATURACION_RX) {
        $resultado = 'saturacion';
    } elseif ($margen >= 3) {
        $resultado = 'optimo';
    } elseif ($margen >= 0) {
        $resultado = 'aceptable';
    } else {
        $resultado = 'no_apto';
    }

    return [$d, [], [
        'perdida_fibra' => round($fibra, 2),
        'perdida_empalmes' => round($empalmes, 2),
        'perdida_conectores' => round($conectores, 2),
        'perdida_splitters' => round($splitters, 2),
        'perdida_total' => round($total, 2),
        'potencia_rx' => round($rx, 2),
        'margen_resultante' => round($margen, 2),
        'resultado' => $resultado,
        // Distancia máxima teórica con la misma configuración (margen = 0)
        'distancia_maxima_km' => round(max(0, ($d['potencia_tx'] - $d['sensibilidad_rx'] - $empalmes - $conectores - $splitters - $d['margen_seguridad']) / $d['atenuacion_km']), 2),
    ]];
}
