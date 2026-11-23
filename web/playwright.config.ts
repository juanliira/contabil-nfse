import { defineConfig, devices } from "@playwright/test";

/**
 * E2E contra o backend real (api/ no Docker, com o seed demo).
 * Antes: `make up` na API e no front. A conta demo é preparada antes e depois (e2e:preparar).
 */
export default defineConfig({
  testDir: "./e2e",
  globalSetup: "./e2e/setup.ts",
  globalTeardown: "./e2e/setup.ts",
  fullyParallel: false,
  // Um worker só: o código das duas etapas não vale duas vezes, e logins do mesmo
  // usuário em paralelo disputariam o mesmo passo de 30 s.
  workers: 1,
  // Logins seguidos do mesmo usuário podem esperar a virada do passo de 30 s.
  timeout: 60_000,
  retries: 0,
  reporter: "list",
  use: {
    baseURL: process.env.E2E_BASE_URL ?? "http://localhost:8093",
    locale: "pt-BR",
    trace: "retain-on-failure",
  },
  projects: [
    { name: "desktop", use: { ...devices["Desktop Chrome"] } },
    // A API limita /login a 10 por minuto por IP: no celular roda só o teste de fumaça.
    { name: "celular", use: { ...devices["Pixel 7"] }, grep: /@celular/ },
  ],
});
