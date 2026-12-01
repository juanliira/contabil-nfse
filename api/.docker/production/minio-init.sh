#!/bin/sh
# Prepara o MinIO da VPS (serviço avulso minio-init; pode rodar de novo sem efeito):
# bucket privado e versionado, política da aplicação (minio-app-policy.json, que
# proíbe apagar objetos fiscais) e o usuário restrito que a API usa.
# A credencial raiz fica só aqui e no próprio MinIO; a API nunca a recebe.
set -eu
umask 077

: "${MINIO_ROOT_USER:?}" "${MINIO_ROOT_PASSWORD:?}" "${AWS_BUCKET:?}" "${S3_APP_USER:?}" "${S3_APP_PASSWORD:?}"

# Credencial por variável do mc: nada gravado em arquivo de configuração.
export MC_HOST_local="http://${MINIO_ROOT_USER}:${MINIO_ROOT_PASSWORD}@minio:9000"
bucket="local/$AWS_BUCKET"

mc mb --ignore-existing "$bucket" >/dev/null
mc anonymous set none "$bucket" >/dev/null
# Sem regra de expiração: a versão anterior é o que protege uma nota sobrescrita por engano.
mc version enable "$bucket" >/dev/null

politica="$(mktemp)"
trap 'rm -f -- "$politica"' EXIT
sed "s/CONTABIL_BUCKET/$AWS_BUCKET/g" /config/minio-app-policy.json > "$politica"
mc admin policy create local contabil-app "$politica" >/dev/null

# "user add" cria ou troca a senha; a política só é vinculada se ainda não estiver.
mc admin user add local "$S3_APP_USER" "$S3_APP_PASSWORD" >/dev/null
# Olha só a linha da política: o nome do usuário também contém "contabil-app".
politica_vinculada() { mc admin user info local "$S3_APP_USER" | grep -qx 'PolicyName: contabil-app'; }
if ! politica_vinculada; then
    mc admin policy attach local contabil-app --user "$S3_APP_USER" >/dev/null
fi

if ! politica_vinculada; then
    echo 'A política da aplicação não ficou vinculada ao usuário.' >&2
    exit 1
fi
case "$(mc version info "$bucket")" in
    *versioning\ is\ enabled*) echo "MinIO pronto: bucket privado e versionado, usuário da aplicação restrito." ;;
    *) echo 'O versionamento do bucket não ficou ativo.' >&2; exit 1 ;;
esac
