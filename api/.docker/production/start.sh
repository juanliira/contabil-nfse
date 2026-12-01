#!/bin/sh
set -eu
: "${1:?Informe o comando do processo a iniciar.}"

cd /app
php artisan deploy:verificar --no-interaction
exec "$@"
