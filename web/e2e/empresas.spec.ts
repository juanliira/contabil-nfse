import { expect, test } from "@playwright/test";

import { SEGREDO_DONO_DEMO, entrar, proximoCodigo, sair } from "./helpers";
import { CAMINHO_CERTIFICADO_E2E, SENHA_CERTIFICADO_E2E } from "./setup";

test("dono cadastra empresa, a atividade e vê as pendências diminuírem", async ({ page }) => {
  await entrar(page, "dono@demo.local", SEGREDO_DONO_DEMO);
  await page.getByRole("link", { name: "Empresas" }).first().click();
  await expect(page.getByRole("heading", { name: "Empresas" })).toBeVisible();

  await page.getByRole("button", { name: "Nova empresa" }).click();
  await page.getByLabel("CNPJ").fill("11.444.777/0001-61");
  await page.getByLabel("Razão social").fill("E2E SERVICOS DIGITAIS LTDA");
  await page.getByLabel("Inscrição municipal").fill("7654321");
  await page.getByLabel("Município").fill("São Paulo");
  await page.getByLabel("Código IBGE").fill("3550308");
  await page.getByLabel("UF").fill("sp");
  const [resposta] = await Promise.all([
    page.waitForResponse((r) => r.url().endsWith("/empresas") && r.request().method() === "POST"),
    page.getByRole("button", { name: "Cadastrar empresa" }).click(),
  ]);
  expect(resposta.status()).toBe(201);

  await expect(page.getByRole("heading", { name: "E2E SERVICOS DIGITAIS LTDA" })).toBeVisible();
  await expect(page.getByRole("tab", { name: "Atividades" })).toHaveAttribute("data-state", "active");
  const pendencias = page.getByRole("region", { name: "Pendências para emitir" });
  await expect(pendencias).toContainText("Cadastre ao menos uma atividade");
  await expect(pendencias).toContainText("Informe o anexo do Simples Nacional");

  await page.getByRole("button", { name: "Nova atividade" }).click();
  // Etapa 4B: o serviço vem da lista nacional, buscado pelo nome (ninguém digita código).
  await page.getByRole("combobox", { name: "Serviço (lista nacional da NFS-e)" }).fill("programas de computador");
  await page.getByRole("option").filter({ hasText: "01.04.01" }).click();
  await expect(page.getByText("01.04.01 · item 01.04")).toBeVisible();
  await page.getByLabel("Descrição da atividade").fill("Desenvolvimento de software");
  await page.getByRole("button", { name: "Salvar" }).click();

  await expect(page.getByRole("list", { name: "Atividades" })).toContainText("Desenvolvimento de software");
  await expect(page.getByRole("list", { name: "Atividades" })).toContainText("Padrão");
  // Ainda falta o certificado e o anexo, mas a atividade saiu da lista.
  await expect(pendencias).not.toContainText("Cadastre ao menos uma atividade");
});

test("dono envia e exporta o A1 após reautenticação; o cliente consulta os metadados", async ({ page }) => {
  // O cliente ainda não tem certificado e não tem como enviar (D12).
  await entrar(page, "cliente@demo.local");
  await page.getByRole("link", { name: "Minha empresa" }).first().click();
  await expect(page.getByRole("heading", { name: "Demo Sistemas" })).toBeVisible();
  await expect(page.getByRole("tab", { name: "Dados" })).toHaveAttribute("data-state", "active");
  await expect(page.getByRole("tab", { name: "Clientes" })).toHaveCount(0);
  await page.getByRole("tab", { name: "Certificado" }).click();
  await expect(page.getByText("O escritório de contabilidade envia o certificado")).toBeVisible();
  await expect(page.getByRole("button", { name: "Enviar certificado" })).toHaveCount(0);
  await sair(page);

  // O escritório envia.
  await entrar(page, "dono@demo.local", SEGREDO_DONO_DEMO);
  await page.goto("/empresas");
  await page.getByRole("main").getByRole("link", { name: /Demo Sistemas/ }).click();
  await page.getByRole("tab", { name: "Certificado" }).click();
  await page.getByLabel("Arquivo do certificado (.pfx ou .p12)").setInputFiles(CAMINHO_CERTIFICADO_E2E);
  await page.getByLabel("Senha do certificado").fill("senha-errada");
  await page.getByRole("button", { name: "Enviar certificado" }).click();
  await expect(page.getByRole("alert")).toContainText("Senha do certificado incorreta");
  await page.getByLabel("Senha do certificado").fill(SENHA_CERTIFICADO_E2E);
  await page.getByRole("button", { name: "Enviar certificado" }).click();
  await expect(page.getByText("Certificado válido")).toBeVisible();
  await page.getByRole("button", { name: "Ver senha" }).click();
  await expect(page.getByRole("heading", { name: "Confirme que é você" })).toBeVisible();
  await page.getByLabel("Senha", { exact: true }).fill("password");
  await page.getByLabel("Código", { exact: true }).fill(await proximoCodigo(SEGREDO_DONO_DEMO));
  await page.getByRole("button", { name: "Confirmar" }).click();
  await expect(page.getByLabel("Senha do certificado", { exact: true }).filter({ hasText: SENHA_CERTIFICADO_E2E })).toBeVisible();

  // Dentro dos 5 minutos, baixar não pede a senha de novo.
  await page.getByRole("button", { name: "Esconder" }).click();
  const [download] = await Promise.all([page.waitForEvent("download"), page.getByRole("button", { name: "Baixar arquivo" }).click()]);
  expect(download.suggestedFilename()).toBe("certificado-11222333000181.pfx");
  await sair(page);

  await entrar(page, "cliente@demo.local");
  await page.goto("/empresas");
  await page.getByRole("tab", { name: "Certificado" }).click();
  await expect(page.getByText("Certificado válido")).toBeVisible();
  // D4 (26/11/2026): o cliente vinculado também vê a senha e baixa o A1, com reautenticação explícita.
  // Enviar ou trocar continua só do escritório (D12).
  await expect(page.getByRole("button", { name: "Ver senha" })).toBeVisible();
  await expect(page.getByRole("button", { name: "Baixar arquivo" })).toBeVisible();
  await expect(page.getByRole("button", { name: /Enviar certificado|Trocar certificado/ })).toHaveCount(0);
});

test("cliente vê os dados da empresa sem poder editar", async ({ page }) => {
  await entrar(page, "cliente@demo.local");
  await page.goto("/empresas");
  await page.getByRole("tab", { name: "Dados" }).click();

  await expect(page.getByLabel("Razão social")).toBeDisabled();
  await expect(page.getByRole("button", { name: "Salvar" })).toHaveCount(0);
  await expect(page.getByRole("button", { name: "Nova empresa" })).toHaveCount(0);
});
