# Front de produção: build estático do Vite servido por nginx.
# Build a partir de web/:
#   docker build -f .docker/production/Dockerfile --build-arg VITE_API_URL=https://api.exemplo.com.br .
FROM node:22-alpine AS build
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY . .
# Variáveis VITE_* entram no bundle na hora do build (são públicas).
ARG VITE_API_URL
ARG VITE_API_TIMEOUT=30000
ENV VITE_API_URL=$VITE_API_URL VITE_API_TIMEOUT=$VITE_API_TIMEOUT VITE_ENV=production
RUN test -n "$VITE_API_URL" || (echo "Defina VITE_API_URL" && exit 1)
RUN npm run build

FROM nginx:1.27-alpine
# Template: a imagem do nginx aplica o envsubst ao subir (API_ORIGEM).
COPY .docker/production/nginx.conf.template /etc/nginx/templates/default.conf.template
ARG VITE_API_URL
ENV API_ORIGEM=$VITE_API_URL
COPY --from=build /app/dist /usr/share/nginx/html
EXPOSE 80
HEALTHCHECK --interval=30s --timeout=5s CMD wget -qO- http://127.0.0.1/ >/dev/null || exit 1
