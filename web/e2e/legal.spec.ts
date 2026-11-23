import { expect, test } from "@playwright/test";

import { API, CABECALHOS_SPA } from "./helpers";

test("termos e política são públicos e abrem sem login", async ({ page }) => {
  await page.goto("/termos");
  await expect(page.getByRole("heading", { level: 1, name: "Termos de Uso" })).toBeVisible();
  await expect(page.getByRole("heading", { name: "5. Notas fiscais e responsabilidade" })).toBeVisible();

  await page.getByRole("link", { name: "Política de Privacidade" }).first().click();
  await expect(page).toHaveURL(/\/privacidade/);
  await expect(page.getByRole("heading", { level: 1, name: "Política de Privacidade" })).toBeVisible();
  await expect(page.getByRole("heading", { name: "5. Seus direitos" })).toBeVisible();
});

test("cadastro exige aceitar os termos e não envia nada sem o aceite", async ({ page }) => {
  const chamadas: string[] = [];
  page.on("request", (r) => r.url().includes("/api/auth/register") && chamadas.push(r.url()));

  await page.goto("/cadastro");
  await page.getByLabel("Nome do escritório").fill("E2E Sem Aceite");
  await page.getByLabel("Seu nome", { exact: true }).fill("Pessoa Teste");
  await page.getByLabel("E-mail").fill("sem-aceite@e2e.invalid");
  await page.getByLabel("Senha", { exact: true }).fill("senhaForte123");
  await page.getByLabel("Confirmar senha").fill("senhaForte123");
  await page.getByRole("button", { name: "Criar conta" }).click();

  await expect(page.getByText("aceite os Termos de Uso e a Política de Privacidade").first()).toBeVisible();
  expect(chamadas).toEqual([]);
});

test("a API recusa cadastro sem o aceite, mesmo chamando direto", async ({ request }) => {
  const resposta = await request.post(`${API}/api/auth/register`, {
    headers: CABECALHOS_SPA,
    data: { nomeConta: "E2E Direto", nome: "X Y", email: "direto@e2e.invalid", senha: "senhaForte123", senha_confirmation: "senhaForte123" },
  });
  // 419 (sem CSRF) ou 422 (sem aceite): nunca 201.
  expect([419, 422]).toContain(resposta.status());
});
