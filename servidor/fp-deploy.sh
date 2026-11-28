#!/bin/bash
# FlashPoint - Publica el código del repositorio en Apache (/var/www/html)
# Uso: servidor/fp-deploy.sh   (desde la raíz del repositorio)
set -euo pipefail
REPO="$(cd "$(dirname "$0")/.." && pwd)"
WEB=/var/www/html

echo "== Portal PICE → $WEB/portal"
rsync -rlt --delete \
  --exclude '.git' --exclude 'data/' --exclude 'includes/ami.local.php' --exclude '*.bak' --exclude 'version.json' \
  "$REPO/portal/" "$WEB/portal/"

printf '{"branch":"%s","commit":"%s","fecha":"%s","repo":"%s"}\n' \
  "$(git -C "$REPO" rev-parse --abbrev-ref HEAD)" "$(git -C "$REPO" rev-parse HEAD)" \
  "$(date -Iseconds)" "$(git -C "$REPO" remote get-url origin 2>/dev/null)" > "$WEB/portal/version.json"

echo "== Tema WordPress → $WEB/wordpress/wp-content/themes/flashpoint-fibra"
rsync -rlt --delete "$REPO/wordpress/flashpoint-fibra/" "$WEB/wordpress/wp-content/themes/flashpoint-fibra/"

echo "== Verificación de sintaxis PHP"
find "$WEB/portal" "$WEB/wordpress/wp-content/themes/flashpoint-fibra" -name '*.php' -print0 \
  | xargs -0 -n1 php -l | grep -v '^No syntax errors' || true

echo "Despliegue completado: $(git -C "$REPO" log -1 --format='%h %s')"
