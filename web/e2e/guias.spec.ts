import { expect, test } from "@playwright/test";

import { SEGREDO_DONO_DEMO, entrar, sair } from "./helpers";

/**
 * Guias de ponta a ponta (Etapa 6): o escritório sobe o DAS já vencido, vê o aviso
 * no painel; o cliente vê a guia no painel, copia o código e marca como paga.
 * O `e2e:preparar` apaga as guias da empresa demo antes de cada rodada.
 */
// Linha digitável pública de exemplo (módulo 10), não é guia de verdade.
const LINHA_DIGITAVEL = "836200000005667800481000180975657313001589636081";

function ontem(): string {
  const d = new Date();
  d.setDate(d.getDate() - 1);
  return d.toISOString().slice(0, 10);
}

test("escritório envia a guia, cliente copia o código e marca como paga", async ({ page, context }) => {
  test.setTimeout(90_000);
  await context.grantPermissions(["clipboard-read", "clipboard-write"]);

  await entrar(page, "dono@demo.local", SEGREDO_DONO_DEMO);
  await page.goto("/empresas");
  await page.getByRole("link", { name: /Demo Sistemas/ }).click();
  await page.getByRole("tab", { name: "Guias" }).click();
  await page.getByRole("button", { name: "Nova guia" }).click();

  const dialogo = page.getByRole("dialog", { name: "Nova guia" });
  await dialogo.getByLabel("Competência").fill("2026-10");
  await dialogo.getByLabel("Vencimento").fill(ontem());
  await dialogo.getByLabel("Valor").fill("360,00");
  await dialogo.getByLabel(/Código de barras/).fill(LINHA_DIGITAVEL);
  await dialogo.getByLabel("PDF da guia").setInputFiles({
    name: "das.pdf",
    mimeType: "application/pdf",
    buffer: Buffer.from("%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n"),
  });
  await dialogo.getByRole("button", { name: "Enviar guia" }).click();
  await expect(page.getByText("Guia enviada").first()).toBeVisible();
  await expect(page.getByRole("list", { name: "Guias" }).getByText("Atrasada")).toBeVisible();

  // Vencida e não paga: o painel do escritório pede para conferir com o cliente.
  await page.goto("/");
  await expect(page.getByText(/Guia atrasada: Demo Sistemas/)).toBeVisible();
  await expect(page.getByRole("region", { name: "Atividades recentes" }).getByRole("link", { name: /DAS.*10\/2026/ })).toBeVisible();
  await sair(page);

  await entrar(page, "cliente@demo.local");
  const guias = page.getByRole("region", { name: "Guias a pagar" });
  await expect(guias).toBeVisible();
  await guias.getByRole("button", { name: "Copiar código" }).click();
  await expect(page.getByText("Código copiado").first()).toBeVisible();
  expect(await page.evaluate(() => navigator.clipboard.readText())).toBe(LINHA_DIGITAVEL);

  await guias.getByRole("button", { name: "Marcar como paga" }).click();
  await expect(page.getByText("Guia marcada como paga").first()).toBeVisible();
  // Paga, sai do "a pagar" (e o painel volta a ficar em dia).
  await expect(guias).toHaveCount(0);
  await expect(page.getByRole("region", { name: "Atividades recentes" }).getByRole("link", { name: /DAS.*10\/2026/ })).toBeVisible();
});
