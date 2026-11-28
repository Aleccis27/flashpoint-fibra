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
