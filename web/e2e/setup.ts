import { execSync } from "node:child_process";
import { mkdirSync, writeFileSync } from "node:fs";
import path from "node:path";

/** CNPJ da empresa demo e senha do certificado de teste gerado abaixo. */
export const CNPJ_EMPRESA_DEMO = "11222333000181";
export const SENHA_CERTIFICADO_E2E = "senha-e2e-123";
export const CAMINHO_CERTIFICADO_E2E = path.resolve(process.cwd(), "e2e/.tmp/certificado-demo.pfx");

/**
 * Deixa a conta demo no estado esperado (`php artisan e2e:preparar`) e gera um
 * certificado A1 autoassinado da empresa demo com o openssl do contêiner da API.
 */
export default function prepararDadosE2e() {
  // O Playwright roda a partir da raiz do front (ESM não tem __dirname).
  const compose = path.resolve(process.cwd(), "../api/docker-compose.yml");
  const noContainer = (comando: string) => execSync(`docker compose -f "${compose}" exec -T app sh -c '${comando}'`);

  execSync(`docker compose -f "${compose}" exec -T app php artisan e2e:preparar`, { stdio: "inherit" });

  const pfx = noContainer(
    [
      "cd /tmp",
      `openssl req -x509 -newkey rsa:2048 -nodes -keyout e2e-k.pem -out e2e-c.pem -days 365 -subj "/CN=DEMO SISTEMAS:${CNPJ_EMPRESA_DEMO}" 2>/dev/null`,
      `openssl pkcs12 -export -inkey e2e-k.pem -in e2e-c.pem -out e2e.pfx -passout pass:${SENHA_CERTIFICADO_E2E}`,
      "base64 -w0 e2e.pfx",
      "rm -f e2e-k.pem e2e-c.pem e2e.pfx",
    ].join(" && "),
  ).toString();

  mkdirSync(path.dirname(CAMINHO_CERTIFICADO_E2E), { recursive: true });
  writeFileSync(CAMINHO_CERTIFICADO_E2E, Buffer.from(pfx.trim(), "base64"));
}
