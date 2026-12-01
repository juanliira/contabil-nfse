# MinIO compilado do código-fonte. O projeto aberto foi arquivado: não há imagem
# oficial nem correções novas. Fica como exceção do piloto (DEPLOY.md): só na rede
# interna do compose, sem porta publicada, e só a API fala com ele.
# RELEASE.2025-10-15T17-29-55Z inclui a correção da CVE-2025-62506.
FROM --platform=$BUILDPLATFORM golang:1.25-alpine AS build
ARG TARGETOS
ARG TARGETARCH
ARG MINIO_TAG=RELEASE.2025-10-15T17-29-55Z
RUN apk add --no-cache git
# Compila nativo e cruza para o destino (sem emulação). Cruzado, o go install grava
# em /go/bin/<os>_<arch>/; nativo, em /go/bin/.
RUN GOOS=$TARGETOS GOARCH=$TARGETARCH CGO_ENABLED=0 \
    go install -trimpath -ldflags "-s -w" github.com/minio/minio@$MINIO_TAG \
    && mkdir -p /out && cp "$(find /go/bin -type f -name minio | head -1)" /out/minio

FROM alpine:3.21
RUN apk add --no-cache ca-certificates && adduser -D -H -u 10001 minio && mkdir /data && chown minio /data
COPY --from=build /out/minio /usr/bin/minio
ENV MINIO_BROWSER=off
USER minio
EXPOSE 9000
ENTRYPOINT ["/usr/bin/minio"]
CMD ["server", "/data"]
