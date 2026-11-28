#!/bin/bash
# FlashPoint - Configuración 2 (ejecutar una vez): sudo bash fp-setup-2.sh
set -euo pipefail
[ "$(id -u)" -eq 0 ] || { echo "Ejecute con: sudo bash $0"; exit 1; }
PORTAL=/var/www/html/portal
TEMA=/var/www/html/wordpress/wp-content/themes

echo "== 1. SELinux: permitir que Apache consulte las centrales (AMI 5038)"
setsebool -P httpd_can_network_connect 1
getsebool httpd_can_network_connect

echo "== 2. Restaurar grupo apache y bit setgid en carpetas de desarrollo"
for d in "$PORTAL" "$TEMA"; do
  find "$d" -path "$d/data" -prune -o -path '*/.git' -prune -o -print0 | xargs -0 chgrp apache
  find "$d" -path "$d/data" -prune -o -path '*/.git' -prune -o -type d -print0 | xargs -0 chmod 2775
done
chmod 640 "$PORTAL/includes/ami.local.php"

echo "== 3. Herramienta de carga (stress-ng) para la prueba controlada"
dnf -y -q install stress-ng >/dev/null 2>&1 || dnf -y -q install epel-release stress-ng >/dev/null 2>&1 || echo "   (stress-ng no disponible: fp-admin usará un bucle de shell)"
command -v stress-ng >/dev/null && echo "   stress-ng instalado"

echo "== 4. Script de administración: fp-admin"
chmod 775 "$PORTAL/tools/fp-admin.sh"
ln -sf "$PORTAL/tools/fp-admin.sh" /usr/local/bin/fp-admin

echo "== 5. Usuarios Linux con permisos diferenciados"
groupadd -f fp-noc   # Operaciones: ver logs y reiniciar servicios NO críticos
groupadd -f fp-web   # Desarrollo web: editar portal y tema, sin privilegios de sistema
id tecnico &>/dev/null || useradd -m -c "Tecnico NOC FlashPoint" -G fp-noc tecnico
id webdev  &>/dev/null || useradd -m -c "Desarrollador web FlashPoint" -G fp-web webdev
usermod -aG fp-noc,fp-web aleccis

# fp-noc: lectura de logs de Apache + reinicio de servicios no críticos con sudo limitado
setfacl -m g:fp-noc:rx /var/log/httpd
setfacl -m g:fp-noc:r /var/log/httpd/*log 2>/dev/null || true
setfacl -d -m g:fp-noc:r /var/log/httpd
cat > /etc/sudoers.d/fp-noc <<'EOF'
# FlashPoint: el grupo NOC solo puede operar servicios no críticos
%fp-noc ALL=(root) NOPASSWD: /usr/bin/systemctl start docker, /usr/bin/systemctl stop docker, /usr/bin/systemctl restart docker, /usr/bin/systemctl start firewalld, /usr/bin/systemctl stop firewalld, /usr/bin/systemctl restart firewalld, /usr/bin/tail -n * /var/log/httpd/error_log
EOF
chmod 440 /etc/sudoers.d/fp-noc
visudo -cf /etc/sudoers.d/fp-noc

# fp-web: escritura en portal y tema mediante ACL (sin sudo, sin logs)
setfacl -R -m g:fp-web:rwX "$PORTAL" "$TEMA"
setfacl -R -d -m g:fp-web:rwX "$PORTAL" "$TEMA"
setfacl -R -x g:fp-web "$PORTAL/data" 2>/dev/null || true
setfacl -m g:fp-web:--- "$PORTAL/includes/ami.local.php"

echo
echo "== 6. Contraseñas de las nuevas cuentas (escríbalas usted)"
passwd tecnico
passwd webdev

echo
echo "Listo. Pruebe: fp-admin estado"
