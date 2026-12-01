# Cliente do MinIO (mc), compilado do código-fonte, só para o serviço avulso
# minio-init (bucket, versionamento e usuário restrito da aplicação).
FROM --platform=$BUILDPLATFORM golang:1.25-alpine AS build
ARG TARGETOS
ARG TARGETARCH
ARG MC_TAG=RELEASE.2025-08-13T08-35-41Z
RUN apk add --no-cache git
RUN GOOS=$TARGETOS GOARCH=$TARGETARCH CGO_ENABLED=0 \
    go install -trimpath -ldflags "-s -w" github.com/minio/mc@$MC_TAG \
    && mkdir -p /out && cp "$(find /go/bin -type f -name mc | head -1)" /out/mc

FROM alpine:3.21
RUN apk add --no-cache ca-certificates && adduser -D -u 10001 mc
COPY --from=build /out/mc /usr/bin/mc
USER mc
ENTRYPOINT ["/usr/bin/mc"]
