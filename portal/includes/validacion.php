<?php
declare(strict_types=1);

/** FlashPoint - Validaciones de datos de abonados (Ecuador). */

/** Cédula ecuatoriana: provincia 01-24 o 30, tercer dígito < 6 y dígito verificador módulo 10. */
function validar_cedula(string $id): bool
{
    if (!preg_match('/^\d{10}$/', $id)) return false;
    $provincia = (int) substr($id, 0, 2);
    if (!(($provincia >= 1 && $provincia <= 24) || $provincia === 30)) return false;
    if ((int) $id[2] >= 6) return false;
    $suma = 0;
    for ($i = 0; $i < 9; $i++) {
        $valor = (int) $id[$i] * ($i % 2 === 0 ? 2 : 1);
        $suma += $valor > 9 ? $valor - 9 : $valor;
    }
    return ((10 - $suma % 10) % 10) === (int) $id[9];
}

/** RUC ecuatoriano: persona natural, sociedad privada (9) o entidad pública (6). */
function validar_ruc(string $ruc): bool
{
    if (!preg_match('/^\d{13}$/', $ruc)) return false;
    $provincia = (int) substr($ruc, 0, 2);
    if (!(($provincia >= 1 && $provincia <= 24) || $provincia === 30)) return false;
    $tercero = (int) $ruc[2];
    if ($tercero < 6) {
        return validar_cedula(substr($ruc, 0, 10)) && substr($ruc, 10) !== '000';
    }
    if ($tercero === 9) {
        $coef = [4, 3, 2, 7, 6, 5, 4, 3, 2];
        $suma = 0;
        foreach ($coef as $i => $c) $suma += (int) $ruc[$i] * $c;
        $dv = 11 - $suma % 11;
        $dv = $dv === 11 ? 0 : $dv;
        return $dv !== 10 && $dv === (int) $ruc[9] && substr($ruc, 10) !== '000';
    }
    if ($tercero === 6) {
        $coef = [3, 2, 7, 6, 5, 4, 3, 2];
        $suma = 0;
        foreach ($coef as $i => $c) $suma += (int) $ruc[$i] * $c;
        $dv = 11 - $suma % 11;
        $dv = $dv === 11 ? 0 : $dv;
        return $dv !== 10 && $dv === (int) $ruc[8] && substr($ruc, 9) !== '0000';
    }
    return false;
}

/** Celular (09XXXXXXXX) o convencional (0[2-7]XXXXXXX). */
function validar_telefono(string $t): bool
{
    return (bool) preg_match('/^(09\d{8}|0[2-7]\d{7})$/', $t);
}

/** Serial GPON de la ONT: 4 letras de fabricante + 8 hexadecimales (p. ej. HWTC1A2B3C4D). */
function validar_serial_ont(string $s): bool
{
    return (bool) preg_match('/^[A-Z]{4}[0-9A-F]{8}$/', $s);
}

/** Código de caja NAP: p. ej. NAP-AMB-012. */
function validar_nap(string $nap): bool
{
    return (bool) preg_match('/^NAP-[A-Z]{3}-\d{3}$/', $nap);
}

function validar_ipv4_privada(string $ip): bool
{
    return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false
        && filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_NO_PRIV_RANGE) === false;
}

function limpiar_texto(string $v, int $max): string
{
    $v = trim(preg_replace('/\s+/u', ' ', $v) ?? '');
    return mb_substr($v, 0, $max);
}
