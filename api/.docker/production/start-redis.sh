#!/bin/sh
set -eu

secret_file=${REDIS_PASSWORD_FILE:-/run/secrets/redis-password}
password=$(cat "$secret_file")
if [ -z "$password" ]; then
    echo "O segredo do Redis está vazio." >&2
    exit 1
fi
digest=$(printf '%s' "$password" | sha256sum)
unset password

cd /data
exec docker-entrypoint.sh redis-server - <<EOF
bind 0.0.0.0
protected-mode yes
dir /data
appendonly yes
user default reset on #${digest%% *} ~* &* +@all -acl -config -module -debug -shutdown
EOF
