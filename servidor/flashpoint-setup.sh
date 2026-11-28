#!/bin/bash
# FlashPoint - configuración inicial del servidor (ejecutar una sola vez con sudo)
set -euo pipefail

if [ "$(id -u)" -ne 0 ]; then echo "Ejecuta con: sudo bash $0"; exit 1; fi

echo "== 1. Identidad del servidor =="
hostnamectl set-hostname flashpoint-srv
grep -q 'flashpoint-srv' /etc/hosts || echo "10.10.10.128  flashpoint-srv flashpoint-srv.flashpoint.local" >> /etc/hosts
echo "Hostname: $(hostnamectl --static)"

echo "== 2. Permisos de desarrollo (aleccis:apache) =="
chown -R aleccis:apache /var/www/html/wordpress/wp-content/themes /var/www/html/portal
find /var/www/html/wordpress/wp-content/themes /var/www/html/portal -type d -exec chmod 2775 {} \;
find /var/www/html/wordpress/wp-content/themes /var/www/html/portal -type f -exec chmod 664 {} \;

echo "== 3. Base de datos FlashPoint =="
# aleccis podrá usar 'mysql' sin contraseña (autenticación por socket),
# conservando su contraseña actual para WordPress.
HASH=$(mysql -N -e "SELECT authentication_string FROM mysql.user WHERE User='aleccis' AND Host='localhost'")
if [ -n "$HASH" ]; then
  mysql -e "ALTER USER 'aleccis'@'localhost' IDENTIFIED VIA mysql_native_password USING '${HASH}' OR unix_socket;"
else
  mysql -e "CREATE USER 'aleccis'@'localhost' IDENTIFIED VIA unix_socket;"
fi

# Usuario exclusivo de la aplicación web, con contraseña aleatoria que nadie necesita ver
APP_PW=$(openssl rand -base64 24 | tr -d '/+=' | cut -c1-24)
mysql <<SQL
CREATE DATABASE IF NOT EXISTS flashpoint CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
GRANT ALL PRIVILEGES ON flashpoint.* TO 'aleccis'@'localhost';
GRANT ALL PRIVILEGES ON wordpress_lab.* TO 'aleccis'@'localhost';
CREATE USER IF NOT EXISTS 'flashpoint_app'@'localhost' IDENTIFIED BY '${APP_PW}';
ALTER USER 'flashpoint_app'@'localhost' IDENTIFIED BY '${APP_PW}';
GRANT SELECT, INSERT, UPDATE, DELETE ON flashpoint.* TO 'flashpoint_app'@'localhost';
FLUSH PRIVILEGES;
SQL

mkdir -p /etc/flashpoint
cat > /etc/flashpoint/db.php <<PHP
<?php
// Credenciales de la app FlashPoint. NO versionar.
return ['host' => 'localhost', 'name' => 'flashpoint', 'user' => 'flashpoint_app', 'pass' => '${APP_PW}'];
PHP
chown root:apache /etc/flashpoint/db.php
chmod 640 /etc/flashpoint/db.php
restorecon -R /etc/flashpoint 2>/dev/null || true
unset APP_PW

echo "== 4. Monitor de servicios en tiempo real =="
mkdir -p /var/www/html/portal/data
chown root:apache /var/www/html/portal/data
chmod 755 /var/www/html/portal/data

cat > /usr/local/bin/flashpoint-servicios.sh <<'BASH'
#!/bin/bash
# Escribe cada 5 s el estado real de los servicios para el Portal FlashPoint
OUT=/var/www/html/portal/data/services.json
SERVICES="httpd mariadb sshd docker firewalld php-fpm"
while true; do
  {
    printf '{"timestamp":"%s","services":{' "$(date -Iseconds)"
    first=1
    for s in $SERVICES; do
      st=$(systemctl is-active "$s" 2>/dev/null); st=${st:-unknown}
      [ $first -eq 0 ] && printf ','; first=0
      printf '"%s":"%s"' "$s" "$st"
    done
    printf '},"containers":['
    first=1
    docker ps -a --format '{{.Names}}|{{.Image}}|{{.State}}|{{.Status}}' 2>/dev/null | while IFS='|' read -r n i st status; do
      [ $first -eq 0 ] && printf ','; first=0
      printf '{"name":"%s","image":"%s","state":"%s","status":"%s"}' "$n" "$i" "$st" "$status"
    done
    printf ']}'
  } > "$OUT.tmp" && mv -f "$OUT.tmp" "$OUT"
  chmod 644 "$OUT"
  sleep 5
done
BASH
chmod 755 /usr/local/bin/flashpoint-servicios.sh

cat > /etc/systemd/system/flashpoint-servicios.service <<'UNIT'
[Unit]
Description=FlashPoint - recolector de estado de servicios para el portal
After=network.target

[Service]
ExecStart=/usr/local/bin/flashpoint-servicios.sh
Restart=always

[Install]
WantedBy=multi-user.target
UNIT
systemctl daemon-reload
systemctl enable --now flashpoint-servicios.service

echo
echo "Listo. FlashPoint configurado."
echo " - Hostname: $(hostnamectl --static)"
echo " - BD: flashpoint (credenciales en /etc/flashpoint/db.php)"
echo " - Monitor: systemctl status flashpoint-servicios"
