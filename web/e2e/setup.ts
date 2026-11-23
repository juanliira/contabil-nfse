import { execSync } from "node:child_process";
import path from "node:path";

/** Deixa a conta demo no estado esperado (ver `php artisan e2e:preparar`). */
export default function prepararDadosE2e() {
  // O Playwright roda a partir da raiz do front (ESM não tem __dirname).
  const compose = path.resolve(process.cwd(), "../api/docker-compose.yml");
  execSync(`docker compose -f "${compose}" exec -T app php artisan e2e:preparar`, { stdio: "inherit" });
}
