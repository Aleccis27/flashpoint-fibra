#!/bin/bash
# FlashPoint Fibra - Adaptación de la central Issabel (uso: fp-pbx-config.sh AMBATO|QUITO)
set -euo pipefail
SITE="${1:?indique AMBATO o QUITO}"
P=$(awk -F= '/^mysqlrootpwd/{print $2}' /etc/issabel.conf)
M() { mysql -uroot -p"$P" asterisk -N -e "$1" 2>/dev/null; }

if [ "$SITE" = "AMBATO" ]; then
  EXT_A=1001; NAME_A="Ventas Ambato"
  EXT_B=1002; NAME_B="Soporte Tecnico Ambato"
  REMOTE=2001; REMOTE_DESC="Oficina Quito (2001)"
  REC=FP_IVR_AMBATO; IVR_NAME="FLASHPOINT_AMBATO"
else
  EXT_A=2001; NAME_A="Ventas Quito"
  EXT_B=2002; NAME_B="Instalaciones Quito"
  REMOTE=1001; REMOTE_DESC="Matriz Ambato (1001)"
  REC=FP_IVR_QUITO; IVR_NAME="FLASHPOINT_QUITO"
fi

echo "== 1. Nombres de extensiones"
M "UPDATE users   SET name='$NAME_A' WHERE extension='$EXT_A'; UPDATE devices SET description='$NAME_A' WHERE id='$EXT_A';"
M "UPDATE users   SET name='$NAME_B' WHERE extension='$EXT_B'; UPDATE devices SET description='$NAME_B' WHERE id='$EXT_B';"
[ "$SITE" = "QUITO" ] && M "UPDATE ringgroups SET description='Ventas Quito' WHERE grpnum='6101';"

echo "== 2. Grabación del IVR"
install -o asterisk -g asterisk -m 644 /tmp/$REC.wav /var/lib/asterisk/sounds/custom/$REC.wav
REC_ID=$(M "SELECT id FROM recordings WHERE displayname='$REC'")
if [ -z "$REC_ID" ]; then
  M "INSERT INTO recordings (displayname, filename, description) VALUES ('$REC', 'custom/$REC', 'Menu IVR FlashPoint Fibra');"
  REC_ID=$(M "SELECT id FROM recordings WHERE displayname='$REC'")
fi

echo "== 3. Destino hacia la otra central (opción 3 del IVR)"
MISC_ID=$(M "SELECT id FROM miscdests WHERE destdial='$REMOTE'")
if [ -z "$MISC_ID" ]; then
  M "INSERT INTO miscdests (description, destdial) VALUES ('$REMOTE_DESC', '$REMOTE');"
  MISC_ID=$(M "SELECT id FROM miscdests WHERE destdial='$REMOTE'")
fi

echo "== 4. IVR: anuncio, marcación directa y opción 3"
M "UPDATE ivr_details SET name='$IVR_NAME', announcement=$REC_ID, directdial='ext-local' WHERE id=1;"
M "DELETE FROM ivr_entries WHERE ivr_id=1 AND selection='3';"
M "INSERT INTO ivr_entries (ivr_id, selection, dest, ivr_ret) VALUES (1, '3', 'ext-miscdests,$MISC_ID,1', 0);"

echo "== 5. fail2ban: no bloquear redes de confianza (LAN, VMware y Tailscale)"
CONF=/etc/fail2ban/jail.local
touch "$CONF"
if ! grep -q 'FlashPoint' "$CONF"; then
  cat >> "$CONF" <<'EOF'

# FlashPoint: redes de confianza (VMware NAT, LAN y VPN Tailscale)
[DEFAULT]
ignoreip = 127.0.0.1/8 10.0.0.0/8 192.168.0.0/16 100.64.0.0/10 181.21.250.159 186.134.4.226
EOF
fi
for j in $(fail2ban-client status | sed -n 's/.*Jail list:\s*//p' | tr ',' ' '); do
  for n in 10.0.0.0/8 192.168.0.0/16 100.64.0.0/10; do fail2ban-client set "$j" addignoreip "$n" >/dev/null; done
done

echo "== 6. Aplicar configuración (equivale a Apply Config)"
M "UPDATE admin SET value='true' WHERE variable='need_reload';" || true
/var/lib/asterisk/bin/module_admin reload >/dev/null 2>&1 || /var/lib/asterisk/bin/retrieve_conf >/dev/null
asterisk -rx "core reload" >/dev/null
sleep 2

echo "== 7. Verificación"
M "SELECT CONCAT(extension,' -> ',name) FROM users ORDER BY extension"
M "SELECT CONCAT('IVR ',name,' anuncio=',announcement,' directdial=',directdial) FROM ivr_details"
M "SELECT CONCAT('  opcion ',selection,' -> ',dest) FROM ivr_entries ORDER BY selection"
asterisk -rx "pjsip show endpoints" | grep -E 'Endpoint:  (TRONCAL|[0-9]{4}/)' | awk '{print "  ", $2, $3, $4}'
asterisk -rx "pjsip show contacts" | grep TRONCAL | awk '{print "   troncal", $2, $4, $5" ms"}'
asterisk -rx "dialplan show $REC@ivr-1" >/dev/null 2>&1; grep -c "custom/$REC" /etc/asterisk/extensions_additional.conf | sed 's/^/   referencias al nuevo audio en el dialplan: /'
fail2ban-client get asterisk ignoreip | tail -4
rm -f /tmp/$REC.wav
