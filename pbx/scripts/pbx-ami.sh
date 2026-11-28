#!/bin/bash
# FlashPoint - Usuario AMI de solo consulta para el Portal PICE (uso: pbx-ami.sh TRONCAL)
set -euo pipefail
TRUNK="${1:?nombre de la troncal}"
SECRET_FILE=/root/.fp_ami_secret
umask 077
[ -s "$SECRET_FILE" ] || openssl rand -hex 20 > "$SECRET_FILE"

CONF=/etc/asterisk/manager_custom.conf
sed -i '/^; FP_PORTAL_INICIO/,/^; FP_PORTAL_FIN/d' "$CONF"
cat >> "$CONF" <<EOF
; FP_PORTAL_INICIO - Portal FlashPoint (solo lectura, solo desde flashpoint-srv)
[fp_portal]
secret = $(cat "$SECRET_FILE")
deny = 0.0.0.0/0.0.0.0
permit = 10.10.10.128/255.255.255.255
permit = 100.116.192.53/255.255.255.255
read = call,reporting
write = reporting
writetimeout = 5000
; FP_PORTAL_FIN
EOF
chown asterisk:asterisk "$CONF"; chmod 640 "$CONF"

# Hint para conocer el estado de la troncal (disponible / sin respuesta) desde el portal
EXT=/etc/asterisk/extensions_custom.conf
sed -i '/^; FP_HINTS_INICIO/,/^; FP_HINTS_FIN/d' "$EXT"
cat >> "$EXT" <<EOF
; FP_HINTS_INICIO
[fp-hints]
exten => troncal,hint,PJSIP/$TRUNK
; FP_HINTS_FIN
EOF
chown asterisk:asterisk "$EXT"

asterisk -rx "manager reload" >/dev/null
asterisk -rx "dialplan reload" >/dev/null
sleep 1
asterisk -rx "manager show user fp_portal" | grep -E 'username|read perm|write perm|acl'
asterisk -rx "core show hint troncal@fp-hints" | grep -E 'troncal'
