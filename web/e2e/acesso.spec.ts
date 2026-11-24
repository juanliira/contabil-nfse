import { expect, test } from "@playwright/test";

import { API, CABECALHOS_SPA, SEGREDO_DONO_DEMO, entrar, sair } from "./helpers";

test("cliente entra só com a senha, vê o painel e sai @celular", async ({ page }) => {
  await entrar(page, "cliente@demo.local");

  await expect(page).toHaveURL("/");
  await expect(page.getByRole("heading", { level: 1 })).toHaveText("Resumo da empresa");
  await expect(page.getByText(/(Bom dia|Boa tarde|Boa noite), Cliente/)).toBeVisible();
  await expect(page.getByRole("region", { name: "Para fazer agora" })).toBeVisible();
  await expect(page.getByTitle(/Dados fictícios para demonstração/)).toBeVisible();

  await sair(page);
});

test("dono com duas etapas precisa do código para entrar", async ({ page }) => {
  await page.goto("/login");
  await page.getByLabel("E-mail").fill("dono@demo.local");
  await page.getByLabel("Senha", { exact: true }).fill("password");
  await page.getByRole("button", { name: "Entrar" }).click();

  await expect(page.getByRole("heading", { name: "Verificação em duas etapas" })).toBeVisible();
  await page.getByLabel("Código").fill("000000");
  await page.getByRole("button", { name: "Confirmar" }).click();
  await expect(page.getByRole("alert")).toContainText("Código inválido");

  // Sem o código, a sessão não existe: a API responde 401.
  const semCodigo = await page.request.get(`${API}/api/user`, { headers: CABECALHOS_SPA });
  expect(semCodigo.status()).toBe(401);

  await entrar(page, "dono@demo.local", SEGREDO_DONO_DEMO);
  await expect(page).toHaveURL("/");
  await expect(page.getByRole("navigation", { name: "Navegação principal" }).getByRole("link", { name: "Auditoria" })).toBeVisible();
});

test("equipe sem duas etapas é levada à Segurança e ativa pelo QR code", async ({ page }) => {
  await entrar(page, "equipe@demo.local");

  await expect(page).toHaveURL(/\/seguranca/);
  await expect(page.getByRole("alert")).toContainText("precisa ativar a verificação em duas etapas");

  // Outra tela redireciona de volta enquanto não ativar.
  await page.goto("/usuarios");
  await expect(page).toHaveURL(/\/seguranca/);

  await page.getByRole("button", { name: "Ativar verificação em duas etapas" }).click();
  await expect(page.getByRole("img", { name: "QR code para o aplicativo autenticador" })).toBeVisible();
  const segredo = (await page.getByTestId("segredo-duas-etapas").textContent())?.trim() ?? "";

  const { codigoTotp } = await import("./helpers");
  await page.getByLabel("Código do aplicativo").fill(codigoTotp(segredo));
  await page.getByRole("button", { name: "Ativar" }).click();

  await expect(page.getByRole("list", { name: "Códigos de recuperação" }).getByRole("listitem")).toHaveCount(8);
  await page.getByRole("button", { name: "Guardei os códigos, continuar" }).click();
  await expect(page).toHaveURL("/");

  await page.goto("/usuarios");
  await expect(page.getByRole("heading", { name: "Usuários" })).toBeVisible();
});

test("senha errada mostra o erro da API", async ({ page }) => {
  await page.goto("/login");
  await page.getByLabel("E-mail").fill("dono@demo.local");
  await page.getByLabel("Senha", { exact: true }).fill("senha-errada");
  await page.getByRole("button", { name: "Entrar" }).click();
  await expect(page.getByRole("alert")).toContainText("E-mail ou senha inválidos");
});

test("cliente não vê Usuários nem dados do escritório", async ({ page }) => {
  await entrar(page, "cliente@demo.local");

  await expect(page.getByRole("link", { name: "Usuários" })).toHaveCount(0);
  await expect(page.getByRole("link", { name: "Dados do escritório" })).toHaveCount(0);

  await page.goto("/usuarios");
  await expect(page).toHaveURL(/acesso-negado/);
});

test("dono convida um cliente e o convite aparece na aba Clientes", async ({ page }) => {
  await entrar(page, "dono@demo.local", SEGREDO_DONO_DEMO);
  await page.getByRole("link", { name: "Usuários" }).first().click();
  await expect(page.getByRole("tab", { name: "Clientes" })).toHaveAttribute("data-state", "active");

  await page.getByRole("button", { name: "Convidar cliente" }).click();
  await page.getByLabel("Nome").fill("Cliente E2E");
  await page.getByLabel("E-mail").fill("cliente@e2e.invalid");
  await page.getByRole("button", { name: "Enviar convite" }).click();

  await expect(page.getByText("cliente@e2e.invalid")).toBeVisible();
  await expect(page.getByText("Convite pendente")).toBeVisible();
});

test("isolamento: dono de outro escritório não lê a Contabilidade Demo pela API", async ({ page }) => {
  await entrar(page, "cliente@demo.local");
  const user = await page.request.get(`${API}/api/user`, { headers: CABECALHOS_SPA });
  const contaDemo = (await user.json()).payload.conta.externalId as string;
  await sair(page);

  // O outro dono ainda não ativou as duas etapas: entra, mas as rotas de conta recusam antes de tudo.
  await entrar(page, "outro@demo.local");
  const resposta = await page.request.get(`${API}/api/conta/${contaDemo}/usuarios`, { headers: CABECALHOS_SPA });
  expect(resposta.status()).toBe(403);
});
