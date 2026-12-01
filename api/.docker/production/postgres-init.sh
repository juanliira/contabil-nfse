#!/bin/sh
# Roda uma vez, na criação do volume do PostgreSQL (docker-entrypoint-initdb.d), como o
# administrador do contêiner. Cria os papéis de migração, execução e backup
# (postgres-papeis.sql) e libera o login de cada um com a senha do .env.
# Banco que já existe não passa por aqui: rode o mesmo SQL à mão (DEPLOY.md).
set -eu

psql -v ON_ERROR_STOP=1 -U "$POSTGRES_USER" -d "$POSTGRES_DB" -f /papeis/postgres-papeis.sql

psql -v ON_ERROR_STOP=1 -U "$POSTGRES_USER" -d "$POSTGRES_DB" \
    -v migracao="$DB_MIGRACAO_PASSWORD" -v app="$DB_APP_PASSWORD" -v backup="$DB_BACKUP_PASSWORD" <<'SQL'
ALTER ROLE contabil_migracao LOGIN PASSWORD :'migracao';
ALTER ROLE contabil_app LOGIN PASSWORD :'app';
ALTER ROLE contabil_backup LOGIN PASSWORD :'backup';
SQL
echo "Papéis contabil_migracao, contabil_app e contabil_backup prontos."
