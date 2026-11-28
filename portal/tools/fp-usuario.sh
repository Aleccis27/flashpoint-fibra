#!/bin/bash
# FlashPoint Fibra - Gestión de usuarios del Portal PICE
# Uso:
#   fp-usuario.sh crear <usuario> <admin|tecnico> "<Nombre completo>"
#   fp-usuario.sh clave <usuario>          (cambiar contraseña)
#   fp-usuario.sh desactivar <usuario>
#   fp-usuario.sh listar
# La contraseña se pide de forma oculta y se guarda con password_hash (bcrypt).
set -euo pipefail

DB="flashpoint"

die() { echo "Error: $*" >&2; exit 1; }

valid_user() { [[ "$1" =~ ^[a-z0-9_.]{3,30}$ ]] || die "usuario inválido (3-30 caracteres: a-z 0-9 _ .)"; }

read_password() {
    local p1 p2
    # Los mensajes van a stderr: stdout solo debe contener el hash
    read -r -s -p "Contraseña (mín. 8 caracteres): " p1; echo >&2
    read -r -s -p "Repita la contraseña: " p2; echo >&2
    [ "$p1" == "$p2" ] || die "las contraseñas no coinciden"
    [ ${#p1} -ge 8 ] || die "la contraseña debe tener al menos 8 caracteres"
    # La contraseña viaja por stdin, nunca como argumento visible en 'ps'
    local hash
    hash=$(printf '%s' "$p1" | php -r 'echo password_hash(stream_get_contents(STDIN), PASSWORD_DEFAULT);')
    [[ "$hash" =~ ^\$2y\$[0-9]{2}\$[./A-Za-z0-9]{53}$ ]] || die "no se pudo generar el hash bcrypt"
    printf '%s' "$hash"
}

case "${1:-}" in
    crear)
        [ $# -eq 4 ] || die "uso: $0 crear <usuario> <admin|tecnico> \"<Nombre completo>\""
        valid_user "$2"
        [[ "$3" =~ ^(admin|tecnico)$ ]] || die "rol debe ser admin o tecnico"
        [[ "$4" =~ ^[[:alpha:]áéíóúÁÉÍÓÚñÑ\ ]{3,80}$ ]] || die "nombre inválido"
        HASH=$(read_password)
        mysql "$DB" -e "INSERT INTO usuarios (usuario, nombre, rol, password_hash) VALUES ('$2', '$4', '$3', '$HASH')"
        echo "Usuario '$2' ($3) creado."
        ;;
    clave)
        [ $# -eq 2 ] || die "uso: $0 clave <usuario>"
        valid_user "$2"
        HASH=$(read_password)
        mysql "$DB" -e "UPDATE usuarios SET password_hash = '$HASH' WHERE usuario = '$2'"
        echo "Contraseña de '$2' actualizada."
        ;;
    desactivar)
        [ $# -eq 2 ] || die "uso: $0 desactivar <usuario>"
        valid_user "$2"
        mysql "$DB" -e "UPDATE usuarios SET activo = 0 WHERE usuario = '$2'"
        echo "Usuario '$2' desactivado."
        ;;
    listar)
        mysql "$DB" -t -e "SELECT usuario, nombre, rol, IF(activo,'sí','no') AS activo, ultimo_acceso FROM usuarios ORDER BY id"
        ;;
    *)
        sed -n '2,8p' "$0"
        ;;
esac
