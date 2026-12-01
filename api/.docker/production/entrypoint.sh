#!/bin/sh
# Monta os caches e, para API, worker e agendador, passa pelo start.sh, que roda o
# deploy:verificar antes do processo (configuração insegura não sobe).
# A migração (PAPEL=migracao) roda com a credencial de migração e pula a verificação,
# que recusaria justamente esse papel por ter DDL.
set -e
cd /app

php artisan config:cache >/dev/null
php artisan route:cache >/dev/null
php artisan view:cache >/dev/null
php artisan event:cache >/dev/null
chown -R www-data:www-data storage bootstrap/cache 2>/dev/null || true

if [ "${PAPEL:-api}" = "migracao" ]; then
    exec "$@"
fi
exec start "$@"
