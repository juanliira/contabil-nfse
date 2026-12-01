#!/bin/sh
set -eu
umask 077

pasta=${BACKUP_DIR:-/backups}

gravar_backup() (
    parcial=$(mktemp "$pasta/.contabil-XXXXXX")
    trap 'rm -f -- "$parcial"' EXIT
    trap 'exit 1' HUP INT TERM
    arquivo="$pasta/contabil-$(date +%Y-%m-%d_%H%M%S)-${parcial##*-}.dump"

    if ! pg_dump -h db -U contabil_backup -d contabil -Fc --no-owner --no-acl -f "$parcial" ||
       ! pg_restore --exit-on-error --file=/dev/null "$parcial" ||
       ! mv -- "$parcial" "$arquivo"; then
        echo 'Backup PostgreSQL falhou. As cópias anteriores foram preservadas.' >&2
        exit 1
    fi

    echo "Backup PostgreSQL verificado: $arquivo"
    find "$pasta" -maxdepth 1 -type f -name 'contabil-*.dump' ! -name "${arquivo##*/}" -mtime +14 -delete
)

if [ "${1:-}" = "--agora" ]; then
    gravar_backup
    exit
fi

while true; do
    hoje=$(date +%F)
    if ! find "$pasta" -maxdepth 1 -type f -name "contabil-$hoje*.dump" -print -quit | grep -q .; then
        gravar_backup || true
    fi
    sleep 600
done
