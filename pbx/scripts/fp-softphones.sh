#!/bin/bash
# Genera /root/extensiones-flashpoint.txt con los datos para configurar softphones (solo root)
P=$(awk -F= '/^mysqlrootpwd/{print $2}' /etc/issabel.conf)
M() { mysql -uroot -p"$P" asterisk -N -e "$1" 2>/dev/null; }
PORT=$(asterisk -rx "pjsip show transports" | awk '/transport-udp/{split($6,a,":"); print a[2]}')
LAN=$(ip -4 -o addr show eth0 | awk '{print $4}' | cut -d/ -f1)
TS=$(tailscale ip -4 2>/dev/null)
OUT=/root/extensiones-flashpoint.txt
umask 077
{
  echo "FlashPoint Fibra - Datos para softphones (MicroSIP / Zoiper)"
  echo "Central: $(hostname)   Generado: $(date '+%Y-%m-%d %H:%M')"
  echo
  echo "Servidor SIP (desde la laptop donde corre esta VM): $LAN"
  echo "Servidor SIP (desde cualquier equipo con Tailscale): $TS"
  echo "Puerto SIP (UDP): $PORT      Transporte: UDP"
  echo
  printf '%-10s %-28s %s\n' "Extensión" "Nombre" "Contraseña (secret)"
  M "SELECT u.extension, u.name, s.data FROM users u JOIN sip s ON s.id=u.extension AND s.keyword='secret' ORDER BY u.extension" |
    while IFS=$'\t' read -r ext name sec; do printf '%-10s %-28s %s\n' "$ext" "$name" "$sec"; done
  echo
  echo "Pruebas: llamar entre extensiones, a la otra central (1XXX / 2XXX) y a los IVR 031234 (Ambato) / 021234 (Quito)."
} > "$OUT"
chmod 600 "$OUT"
echo "Archivo: $OUT ($(wc -l < "$OUT") líneas, permisos $(stat -c %a "$OUT"))  servidor=$LAN  tailscale=$TS  puerto=$PORT"
echo "Extensiones con contraseña: $(M "SELECT COUNT(*) FROM users u JOIN sip s ON s.id=u.extension AND s.keyword='secret' AND s.data<>''")"
