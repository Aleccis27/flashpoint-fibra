#!/bin/bash
# =============================================================================
#  FlashPoint Fibra - Herramienta de administración del servidor flashpoint-srv
#  Uso: fp-admin <comando> [opciones]
#
#   estado                Servicios, recursos, contenedores y centrales Issabel
#   respaldo              Respalda las bases flashpoint y wordpress_lab (rota a 7)
#   carga [seg] [hilos]   Genera carga de CPU controlada para la demo (def. 60 s)
#   servicio <acción> <unidad>   iniciar|detener|reiniciar un servicio NO crítico
#   red                   Interfaces, VPN Tailscale y conectividad a las PBX
#   logs [n]              Últimos errores de Apache y accesos fallidos al portal
#   usuarios              Usuarios del portal y cuentas Linux del equipo
# =============================================================================
set -uo pipefail

RESPALDOS="${FP_RESPALDOS:-$HOME/respaldos}"
PBX_AMBATO=100.82.11.33
PBX_QUITO=10.10.10.131
SERVICIOS="httpd mariadb php-fpm sshd docker firewalld tailscaled flashpoint-servicios"
NO_CRITICOS="docker firewalld"

V=$'\e[32m'; R=$'\e[31m'; A=$'\e[33m'; N=$'\e[1m'; X=$'\e[0m'
titulo() { printf "\n${N}== %s ==${X}\n" "$1"; }
ok()     { printf "  ${V}●${X} %-24s %s\n" "$1" "$2"; }
mal()    { printf "  ${R}●${X} %-24s %s\n" "$1" "$2"; }
aviso()  { printf "  ${A}●${X} %-24s %s\n" "$1" "$2"; }

cmd_estado() {
    titulo "Servidor $(hostname) · $(date '+%d/%m/%Y %H:%M:%S')"
    echo "  Sistema : $(. /etc/os-release; echo "$PRETTY_NAME") · kernel $(uname -r)"
    echo "  Activo  : $(uptime -p | sed 's/up //')   Carga: $(cut -d' ' -f1-3 /proc/loadavg)"
    titulo "Servicios"
    for s in $SERVICIOS; do
        st=$(systemctl is-active "$s" 2>/dev/null)
        if [ "$st" = active ]; then ok "$s" "operativo"; else mal "$s" "${st:-no instalado}"; fi
    done
    titulo "Recursos"
    free -h | awk '/Mem:/{printf "  RAM     : %s usados de %s (disponible %s)\n", $3, $2, $7}'
    df -h / | awk 'NR==2{printf "  Disco / : %s usados de %s (%s)\n", $3, $2, $5}'
    titulo "Contenedores Docker"
    if docker ps -a --format '  {{.Names}}\t{{.Image}}\t{{.Status}}' 2>/dev/null; then :; else aviso "docker" "sin acceso (¿grupo docker?)"; fi
    titulo "Centrales Issabel (SIP / AMI)"
    for p in "Ambato:$PBX_AMBATO:5060" "Quito:$PBX_QUITO:5066"; do
        IFS=: read -r n ip sip <<< "$p"
        if timeout 3 bash -c "echo > /dev/tcp/$ip/5038" 2>/dev/null; then ok "PBX $n ($ip)" "AMI 5038 responde · SIP $sip/UDP"; else mal "PBX $n ($ip)" "sin respuesta"; fi
    done
    titulo "Portal"
    code=$(curl -s -o /dev/null -w '%{http_code}' http://localhost/portal/login.php)
    [ "$code" = 200 ] && ok "Portal PICE" "HTTP $code" || mal "Portal PICE" "HTTP $code"
    code=$(curl -s -o /dev/null -w '%{http_code}' http://localhost/wordpress/)
    [ "$code" = 200 ] && ok "WordPress" "HTTP $code" || mal "WordPress" "HTTP $code"
}

cmd_respaldo() {
    mkdir -p "$RESPALDOS"
    local ts; ts=$(date +%Y%m%d-%H%M%S)
    titulo "Respaldo de bases de datos → $RESPALDOS"
    for db in flashpoint wordpress_lab; do
        local f="$RESPALDOS/${db}-${ts}.sql.gz"
        if mysqldump --single-transaction --routines "$db" | gzip > "$f"; then
            ok "$db" "$(du -h "$f" | cut -f1) · $(basename "$f")"
        else
            mal "$db" "falló el respaldo"; rm -f "$f"
        fi
    done
    # Conserva solo los 7 respaldos más recientes por base
    for db in flashpoint wordpress_lab; do
        ls -1t "$RESPALDOS/${db}-"*.sql.gz 2>/dev/null | tail -n +8 | xargs -r rm -f
    done
    echo "  Restaurar: gunzip -c ARCHIVO.sql.gz | mysql NOMBRE_BD"
}

cmd_carga() {
    local seg="${1:-60}" hilos="${2:-$(nproc)}"
    [[ "$seg" =~ ^[0-9]+$ && "$seg" -le 300 ]] || { echo "Duración entre 1 y 300 s"; exit 1; }
    titulo "Carga controlada: $hilos hilo(s) durante $seg s (observe el portal)"
    if command -v stress-ng >/dev/null; then
        stress-ng --cpu "$hilos" --timeout "${seg}s" --metrics-brief
    else
        for _ in $(seq "$hilos"); do timeout "$seg" sh -c 'while :; do :; done' & done
        wait
    fi
    echo "  Carga finalizada. Promedio actual: $(cut -d' ' -f1-3 /proc/loadavg)"
}

cmd_servicio() {
    local accion="${1:-}" unidad="${2:-}"
    case " $NO_CRITICOS " in *" $unidad "*) ;; *) echo "Solo se permiten servicios no críticos: $NO_CRITICOS"; exit 1 ;; esac
    case "$accion" in
        iniciar) sudo systemctl start "$unidad" ;;
        detener) sudo systemctl stop "$unidad" ;;
        reiniciar) sudo systemctl restart "$unidad" ;;
        *) echo "Acción: iniciar | detener | reiniciar"; exit 1 ;;
    esac
    sleep 1; echo "  $unidad → $(systemctl is-active "$unidad")  (el portal lo reflejará en ≤ 5 s)"
}

cmd_red() {
    titulo "Interfaces"
    ip -4 -o addr | awk '$2!="lo"{printf "  %-12s %s\n", $2, $4}'
    titulo "VPN Tailscale"
    tailscale status 2>/dev/null | head -8 | sed 's/^/  /' || aviso "tailscale" "no disponible"
    titulo "Conectividad"
    for p in "PBX Ambato:$PBX_AMBATO" "PBX Quito:$PBX_QUITO" "Internet:1.1.1.1"; do
        IFS=: read -r n ip <<< "$p"
        rtt=$(ping -c 2 -W 2 "$ip" 2>/dev/null | awk -F/ '/rtt/{print $5}')
        [ -n "$rtt" ] && ok "$n ($ip)" "${rtt} ms" || mal "$n ($ip)" "sin respuesta"
    done
}

cmd_logs() {
    local n="${1:-10}"
    titulo "Accesos al portal (MariaDB)"
    mysql flashpoint -t -e "SELECT fecha, usuario, evento, ip FROM accesos ORDER BY id DESC LIMIT $n" 2>/dev/null
    titulo "Errores de Apache"
    sudo tail -n "$n" /var/log/httpd/error_log 2>/dev/null | sed 's/^/  /' || aviso "error_log" "requiere sudo"
}

cmd_usuarios() {
    titulo "Usuarios del Portal PICE"
    mysql flashpoint -t -e "SELECT usuario, nombre, rol, IF(activo,'sí','no') activo, ultimo_acceso FROM usuarios" 2>/dev/null
    titulo "Cuentas Linux del equipo"
    for u in aleccis tecnico webdev; do
        id "$u" &>/dev/null && printf "  %-10s %s\n" "$u" "$(id -nG "$u" | tr ' ' ',')"
    done
}

case "${1:-}" in
    estado) cmd_estado ;;
    respaldo) cmd_respaldo ;;
    carga) shift; cmd_carga "$@" ;;
    servicio) shift; cmd_servicio "$@" ;;
    red) cmd_red ;;
    logs) shift; cmd_logs "$@" ;;
    usuarios) cmd_usuarios ;;
    *) sed -n '3,13p' "$0" | sed 's/^# \{0,1\}//' ;;
esac
