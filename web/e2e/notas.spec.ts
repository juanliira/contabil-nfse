import { expect, test, type Page } from "@playwright/test";

import { SEGREDO_DONO_DEMO, entrar, sair } from "./helpers";
import { CAMINHO_CERTIFICADO_E2E, SENHA_CERTIFICADO_E2E } from "./setup";

/**
 * Emissão de ponta a ponta (Etapa 4). A API local roda com NFSE_EMISSOR=falso:
 * a nota é "autorizada" sem sair para a Sefin, e o PDF sai do gerador oficial
 * da Receita (contêiner danfse). Nenhum teste fala com a Receita.
 */
/**
 * Entra como cliente na tela de emissão. Se a empresa demo estiver sem certificado
 * (a limpeza do e2e tira), o dono envia antes: só então há login do dono, que gasta
 * um passo do código das duas etapas.
 */
async function abrirEmissaoComoCliente(page: Page) {
  await entrar(page, "cliente@demo.local");
  await page.goto("/notas/emitir");
  const formulario = page.getByLabel("Valor do serviço");
  const pendencia = page.getByText("Falta o certificado digital A1");
  await expect(formulario.or(pendencia)).toBeVisible();
  if (await formulario.isVisible()) return;

  await sair(page);
  await entrar(page, "dono@demo.local", SEGREDO_DONO_DEMO);
  await page.goto("/empresas");
  await page.getByRole("main").getByRole("link", { name: /Demo Sistemas/ }).click();
  await page.getByRole("tab", { name: "Certificado" }).click();
  await page.getByLabel("Arquivo do certificado (.pfx ou .p12)").setInputFiles(CAMINHO_CERTIFICADO_E2E);
  await page.getByLabel("Senha do certificado").fill(SENHA_CERTIFICADO_E2E);
  await page.getByRole("button", { name: "Enviar certificado" }).click();
  await expect(page.getByText("Certificado válido")).toBeVisible();
  await sair(page);

  await entrar(page, "cliente@demo.local");
  await page.goto("/notas/emitir");
  await expect(formulario).toBeVisible();
}

test("cliente emite a nota em três campos, vê autorizada e baixa o PDF", async ({ page }) => {
  await abrirEmissaoComoCliente(page);
  // O caminho pelo menu também leva à tela.
  await page.getByRole("link", { name: "Notas fiscais" }).first().click();
  await page.getByRole("link", { name: "Emitir nota" }).first().click();
  await expect(page.getByRole("heading", { name: "Emitir nota fiscal" })).toBeVisible();

  await page.route("**/tomadores/consulta-cnpj/11444777000161", (route) =>
    route.fulfill({ json: { sucesso: true, payload: { razaoSocial: "CLIENTE E2E EXEMPLO S.A." } } }),
  );
  await page.getByLabel("CNPJ").fill("11.444.777/0001-61");
  await expect(page.getByLabel("Razão social")).toHaveValue("CLIENTE E2E EXEMPLO S.A.");
  await page.getByLabel("Valor do serviço").fill("1.500,00");
  // Estimativa ao vivo (RN8): aparece enquanto o valor é digitado.
  await expect(page.getByText("Imposto estimado (Simples)")).toBeVisible();
  await expect(page.getByText(/Alíquota efetiva de/)).toBeVisible();
  await page.getByLabel("O que foi feito").fill("Desenvolvimento de software referente ao teste e2e");

  await page.getByRole("button", { name: "Emitir nota" }).click();
  await expect(page).toHaveURL(/\/notas\/\d+\/\d+$/);
  // A tela acompanha sozinha até a resposta.
  await expect(page.getByText("Autorizada").first()).toBeVisible({ timeout: 30_000 });
  await expect(page.getByRole("heading", { name: /NFS-e nº \d+/ })).toBeVisible();

  const [download] = await Promise.all([page.waitForEvent("download"), page.getByRole("button", { name: "PDF" }).click()]);
  expect(download.suggestedFilename()).toMatch(/^nfse-\d+\.pdf$/);

  await page.getByRole("link", { name: "Notas fiscais" }).first().click();
  await expect(page.getByRole("list", { name: "Notas fiscais" })).toContainText("CLIENTE E2E EXEMPLO S.A.");

  // Painel (D14, D19): o mês passa a ter faturamento, DAS estimado por tributo e a nota na atividade.
  await page.getByRole("link", { name: "Painel" }).first().click();
  await expect(page.getByRole("region", { name: "Faturamento da empresa" })).toBeVisible();
  await expect(page.getByRole("list", { name: "DAS estimado por tributo" })).toContainText("ISS");
  await expect(page.getByRole("list", { name: "Últimas notas" })).toContainText("CLIENTE E2E EXEMPLO S.A.");
  await expect(page.getByRole("link", { name: "Emitir nota" }).first()).toBeVisible();
});

test("formulário aponta o erro no campo antes de enviar", async ({ page }) => {
  await abrirEmissaoComoCliente(page);
  await page.getByLabel("CNPJ").fill("11.111.111/1111-11");
  await page.getByRole("button", { name: "Emitir nota" }).click();

  await expect(page.getByText("CNPJ inválido.")).toBeVisible();
  const erroNome = page.getByText("Informe o nome do tomador.");
  const razaoSocial = page.getByLabel("Razão social");
  await expect(erroNome).toBeVisible();
  await razaoSocial.fill("   ");
  await expect(erroNome).toBeVisible();
  await razaoSocial.fill("CLIENTE E2E EXEMPLO S.A.");
  await expect(erroNome).toBeHidden();
  await expect(razaoSocial).toHaveAttribute("aria-invalid", "false");
  await expect(page.getByText("CNPJ inválido.")).toBeVisible();
  await expect(page.getByText("Informe o valor do serviço.")).toBeVisible();
  await expect(page.getByText("Descreva o serviço.")).toBeVisible();
  await expect(page).toHaveURL(/\/notas\/emitir/);
});

test("@celular tela de emissão cabe no celular com o botão sempre à mão", async ({ page, isMobile }) => {
  await abrirEmissaoComoCliente(page);
  // No celular o botão fica fixo no rodapé; no computador ele vem depois do formulário.
  if (isMobile) {
    const botao = page.getByRole("button", { name: "Emitir nota" });
    await expect(botao).toBeInViewport();
    // Visível de verdade: nada (como a barra de navegação inferior) por cima do centro do botão.
    const caixa = await botao.boundingBox();
    const noCentro = await page.evaluate(([x, y]) => document.elementFromPoint(x, y)?.closest("button")?.textContent?.trim() ?? null, [caixa!.x + caixa!.width / 2, caixa!.y + caixa!.height / 2]);
    expect(noCentro).toBe("Emitir nota");
  }
  const largura = await page.evaluate(() => document.documentElement.scrollWidth);
  expect(largura).toBeLessThanOrEqual(page.viewportSize()?.width ?? 0);
});
