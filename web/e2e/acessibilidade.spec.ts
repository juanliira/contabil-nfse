import AxeBuilder from "@axe-core/playwright";
import { expect, test, type Page } from "@playwright/test";

import { SEGREDO_DONO_DEMO, entrar } from "./helpers";

/** WCAG 2.1 A/AA pelo axe. Contraste conta: os tokens de texto (`*-texto`) existem por causa dele. */
// Sem animação de entrada: no meio do fade o axe mede contraste com opacidade parcial.
test.use({ reducedMotion: "reduce" });

async function semViolacoes(page: Page, tela: string) {
  const { violations } = await new AxeBuilder({ page }).withTags(["wcag2a", "wcag2aa", "wcag21a", "wcag21aa"]).analyze();
  const resumo = violations.map(
    (v) =>
      `${v.id} (${v.impact}): ${v.nodes
        .map((n) => n.target.join(" "))
        .slice(0, 3)
        .join(" | ")}`,
  );
  expect(resumo, `Violações em ${tela}`).toEqual([]);
}

async function visitar(page: Page, caminho: string, aguardar: string | RegExp) {
  await page.goto(caminho);
  await expect(page.getByRole("heading", { name: aguardar }).first()).toBeVisible();
  await page.waitForLoadState("networkidle");
}

test("telas principais sem violações de acessibilidade (tema claro e escuro)", async ({ page }) => {
  test.setTimeout(120_000);
  await page.goto("/login");
  await semViolacoes(page, "login");
  await visitar(page, "/cadastro", "Criar conta do escritório");
  await semViolacoes(page, "cadastro");
  await visitar(page, "/termos", "Termos de Uso");
  await semViolacoes(page, "termos");
  await entrar(page, "dono@demo.local", SEGREDO_DONO_DEMO);
  await expect(page).toHaveURL("/");

  for (const tema of ["light", "dark"] as const) {
    await page.evaluate((t) => localStorage.setItem("contabil-tema", t), tema);

    await visitar(page, "/", "Carteira do escritório");
    await semViolacoes(page, `painel (${tema})`);
    await visitar(page, "/empresas", "Empresas");
    await semViolacoes(page, `empresas (${tema})`);
    await page.getByRole("main").getByRole("link", { name: /Demo Sistemas/ }).click();
    await expect(page.getByRole("heading", { name: "Demo Sistemas" })).toBeVisible();
    await page.waitForLoadState("networkidle");
    await semViolacoes(page, `empresa (${tema})`);
    await visitar(page, "/usuarios", "Usuários");
    await semViolacoes(page, `usuários (${tema})`);
    await visitar(page, "/conta", "Dados do escritório");
    await semViolacoes(page, `escritório (${tema})`);
    await visitar(page, "/seguranca", "Segurança");
    await semViolacoes(page, `segurança (${tema})`);
    await visitar(page, "/auditoria", "Auditoria");
    await semViolacoes(page, `auditoria (${tema})`);
    await visitar(page, "/notas", "Notas fiscais");
    await semViolacoes(page, `notas (${tema})`);
    // Detalhe: a nota mais recente, se a suíte já tiver emitido alguma.
    const primeira = page.getByRole("list", { name: "Notas fiscais" }).getByRole("link").first();
    if (await primeira.isVisible().catch(() => false)) {
      await primeira.click();
      await expect(page.getByRole("heading", { name: /NFS-e|Nota/ }).first()).toBeVisible();
      await page.waitForLoadState("networkidle");
      await semViolacoes(page, `nota (${tema})`);
    }
    await visitar(page, "/guias", "Guias");
    await semViolacoes(page, `guias (${tema})`);
    await visitar(page, "/notas/emitir", /Emitir nota fiscal/);
    await semViolacoes(page, `emitir nota (${tema})`);
  }
});
