# Contábil: emissão de NFS-e para escritórios de contabilidade

SaaS multiempresa em que o escritório de contabilidade configura cada empresa uma vez (dados fiscais, atividades, certificado A1) e o cliente emite a nota de serviço informando só tomador, valor e descrição. A emissão fala direto com a **Sefin Nacional**, sem intermediário.

## O que faz

- **Emissão de NFS-e:** monta a DPS, valida no XSD, assina com o certificado A1 e envia por mTLS. Também cancela, substitui, gera o PDF (DANFSe) e envia por e-mail.
- **Agendamentos recorrentes** de notas.
- **Dois lados no mesmo sistema:** o escritório vê a carteira; o cliente vê só as empresas dele.
- **DAS estimado** do Simples Nacional a partir das notas, sempre identificado como estimativa.
- **Guias e documentos:** o escritório publica, o cliente consulta e marca como paga.
- **Segurança:** login em duas etapas (TOTP), reautenticação em ações sensíveis e trilha de auditoria.

## Telas

Todas com dados fictícios de demonstração.

**Painel do escritório:** a carteira inteira, com a situação de cada empresa.

![Painel do escritório](docs/prints/painel-escritorio.png)

**Emissão:** o cliente informa tomador, valor e descrição, e já vê o imposto estimado.

![Emissão de nota](docs/prints/emitir.png)

<details>
<summary>Mais telas: painel do cliente, notas e login</summary>

![Painel do cliente](docs/prints/painel-cliente.png)

![Lista de notas fiscais](docs/prints/notas.png)

![Tela de login](docs/prints/login.png)

</details>

## Stack

| Parte | Tecnologias |
|---|---|
| API (`api/`) | PHP 8.4, Laravel 13, Sanctum, PostgreSQL 18, Redis, armazenamento S3 (MinIO) |
| Web (`web/`) | React 18, TypeScript, Vite, TanStack Query, Tailwind, shadcn/ui |
| Testes | PHPUnit, Playwright, axe (acessibilidade) |
| Infraestrutura | Docker Compose, nginx, Traefik em produção |

## Decisões técnicas

**Nota sem resposta não é reenviada às cegas.** Se a Sefin não responde, não dá para saber se a nota foi emitida. O horário de envio é gravado antes da chamada, a nota vai para o estado `incerta` e o sistema consulta antes de qualquer nova tentativa. Assim uma queda de rede não vira nota duplicada. Veja [`EnvioNotaService`](api/app/Services/Nota/EnvioNotaService.php).

**Certificado A1 com cifra em envelope.** Cada certificado é cifrado (AES-256-GCM) com uma chave de dados própria, e só ela é cifrada com a chave mestra, que é separada da `APP_KEY`. Trocar a chave mestra não exige recifrar os arquivos. Veja [`CifraEnvelope`](api/app/Support/Criptografia/CifraEnvelope.php).

**Isolamento entre escritórios em mais de uma camada.** Escopo global por conta nos models e chaves estrangeiras compostas `(conta_id, id)` no banco. O `conta_id` vem do usuário autenticado e da rota, nunca do corpo da requisição.

**Integrações atrás de interfaces.** Sefin, consulta de CNPJ e gerador de PDF têm versões falsas, usadas nos testes. Veja [`api/app/Integrations`](api/app/Integrations).

**Leiaute fiscal por ambiente.** A Receita usa versões diferentes do XSD em homologação e em produção. As diferenças ficam em um único enum, e os esquemas oficiais são versionados em [`api/resources/nfse/xsd`](api/resources/nfse/xsd).

**Dinheiro nunca é `float`.** `decimal(12,2)` no banco, string decimal no JSON e contas com `bcmath`.

### Organização da API

```
Rota → Middleware → Controller → FormRequest → DTO
     → Service / UseCase → Repository → Model
     ← Resource
```

## Como rodar

Requisitos: Docker com Compose, `make`, `openssl` e Node.js 22.

**1. API**

```bash
cd api
cp .env.example .env
```

No `api/.env`, preencha:

| Variável | Valor |
|---|---|
| `CERTIFICADO_CHAVE_MESTRA` | `base64:` seguido da saída de `openssl rand -base64 32` |
| `JWT_SECRET` | a saída de `openssl rand -hex 32` |
| `NFSE_EMISSOR` | `falso`, para simular a Sefin sem rede nem certificado real |

```bash
make up        # a primeira vez compila o MinIO e o gerador de PDF
make install   # dependências, chave da aplicação, migrações e dados de demonstração
```

A API fica em http://localhost:8084.

> `make install` recria o banco local do zero.

**2. Web**

```bash
cd web
cp .env.example .env
npm ci
npm run dev
```

O sistema fica em http://localhost:8093.

**3. Entrar**

Contas de demonstração, todas com a senha `password`:

| E-mail | Papel |
|---|---|
| `cliente@demo.local` | Cliente: entra só com a senha |
| `dono@demo.local` | Dono do escritório: configura as duas etapas no primeiro acesso |
| `equipe@demo.local` | Equipe do escritório: idem |

Para ver o painel com movimento fictício:

```bash
cd api && docker compose exec app php artisan demo:popular
```

> A instalação completa em uma máquina limpa ainda não foi conferida de ponta a ponta. No Linux, o contêiner da API usa o uid 1000, que precisa poder escrever na pasta `api/`.

## Como testar

```bash
cd api && make test                                          # PHPUnit, com PostgreSQL próprio
cd web && npm run type-check && npm run lint && npm run build
cd web && npx playwright install chromium && npm run e2e     # com API e web rodando
```

Para o e2e, use no `api/.env`: `NFSE_EMISSOR=falso`, `SEGURANCA_DUAS_ETAPAS=true`, `AUTH_TENTATIVAS_POR_MINUTO=200` e `API_REQUISICOES_POR_MINUTO=3000`.

## Sobre este repositório

É uma versão de portfólio. A especificação do produto e os guias de operação são internos, por isso alguns comentários citam arquivos que não estão aqui (`ESPECIFICACAO`, `DEPLOY.md`). Empresas, pessoas e documentos nos testes e na demonstração são fictícios.

## Licença

Todos os direitos reservados. O código está visível para avaliação, sem permissão de uso. Veja [LICENSE](LICENSE).
