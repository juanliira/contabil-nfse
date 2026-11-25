# DANFSe Service oficial da Receita Federal (ESPECIFICACAO D17), MIT.
# Compilado do commit registrado na Portaria Cotec nº 342/2026 (versão 1.0.0): o build
# falha se o commit clonado não for exatamente esse. Imagens base com versão fixa.
# Não usamos o Dockerfile do repositório porque ele usa alpine:latest e força GOARCH=amd64.
FROM golang:1.27.1 AS builder

ARG REPOSITORIO=https://github.com/ReceitaFederal/calculadora-rtc-gerador-danfse.git
ARG COMMIT=8d79e6b2f7fad6375340afcb51c85ed370c64a14

RUN git clone --filter=blob:none "$REPOSITORIO" /src \
    && cd /src \
    && git -c advice.detachedHead=false checkout "$COMMIT" \
    && test "$(git rev-parse HEAD)" = "$COMMIT"

WORKDIR /src
# go.sum confere as dependências baixadas.
RUN go mod download && go mod verify
# api/swagger já vem gerado no repositório: não precisa do swag.
RUN CGO_ENABLED=0 go build -trimpath -ldflags="-s -w" -o /out/danfse-service ./cmd/danfse

FROM alpine:3.22

RUN apk add --no-cache ca-certificates tzdata \
    && adduser -D -H -u 10001 danfse

ENV TZ=America/Sao_Paulo
WORKDIR /app
COPY --from=builder /out/danfse-service /app/danfse-service
USER danfse

EXPOSE 8080
ENTRYPOINT ["/app/danfse-service"]
