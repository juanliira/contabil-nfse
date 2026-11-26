import { createHmac } from "node:crypto";
import { mkdirSync, readFileSync, writeFileSync } from "node:fs";
import path from "node:path";
import { expect, type Page } from "@playwright/test";

export const API = process.env.E2E_API_URL ?? "http://localhost:8084";
// Sem Referer/Origin do front, o Sanctum não trata a chamada como da SPA (sessão por cookie).
export const CABECALHOS_SPA = { Accept: "application/json", Referer: "http://localhost:8093/" };

/** A mesma de `api/app/Console/Commands/PrepararE2eCommand.php`: só a conta demo local. */
export const SEGREDO_DONO_DEMO = "KRSXG5CTMVRXEZLUKRSXG5CTMVRXEZLU";

function base32ParaBytes(base32: string): Buffer {
  const alfabeto = "ABCDEFGHIJKLMNOPQRSTUVWXYZ234567";
  let bits = "";
  for (const letra of base32.replace(/=+$/, "").toUpperCase()) {
    bits += alfabeto.indexOf(letra).toString(2).padStart(5, "0");
  }
  const bytes = [];
  for (let i = 0; i + 8 <= bits.length; i += 8) bytes.push(parseInt(bits.slice(i, i + 8), 2));
  return Buffer.from(bytes);
}

/** TOTP (RFC 6238, SHA-1, 6 dígitos, 30 s), como o aplicativo autenticador. */
export function codigoTotp(segredo: string, passo = Math.floor(Date.now() / 1000 / 30)): string {
  const contador = Buffer.alloc(8);
  contador.writeBigUInt64BE(BigInt(passo));
  const hmac = createHmac("sha1", base32ParaBytes(segredo)).update(contador).digest();
  const deslocamento = hmac[hmac.length - 1] & 0xf;
  const numero = (hmac.readUInt32BE(deslocamento) & 0x7fffffff) % 1_000_000;
  return numero.toString().padStart(6, "0");
}

// A API não aceita o mesmo passo duas vezes: cada login da suíte usa um passo novo
// (a janela aceita o seguinte); se esgotar, espera o próximo. O último passo fica em
// arquivo: depois de uma falha o Playwright troca o processo, e uma variável em memória
// voltaria a zero, repetindo código já usado (e somando erros até bloquear o dono).
const ARQUIVO_PASSO = path.resolve(process.cwd(), "e2e/.tmp/ultimo-passo-totp");
const passoAtual = () => Math.floor(Date.now() / 1000 / 30);

function lerUltimoPasso(): number {
  try {
    return Number(readFileSync(ARQUIVO_PASSO, "utf8")) || 0;
  } catch {
    return 0;
  }
}

function gravarUltimoPasso(passo: number) {
  mkdirSync(path.dirname(ARQUIVO_PASSO), { recursive: true });
  writeFileSync(ARQUIVO_PASSO, String(passo));
}

export async function proximoCodigo(segredo: string): Promise<string> {
  const passo = Math.max(passoAtual(), lerUltimoPasso() + 1);
  // A API aceita até um passo à frente; além disso, espera a virada do relógio.
  const espera = (passo - 1) * 30_000 - Date.now();
  if (espera > 0) await new Promise((r) => setTimeout(r, espera + 500));
  gravarUltimoPasso(passo);
  return codigoTotp(segredo, passo);
}

/** Entra pela tela de login; com `segredo`, também digita o código das duas etapas. */
export async function entrar(page: Page, email: string, segredo?: string) {
  await page.goto("/login");
  await page.getByLabel("E-mail").fill(email);
  await page.getByLabel("Senha", { exact: true }).fill("password");
  const [resposta] = await Promise.all([
    page.waitForResponse((r) => r.url().endsWith("/api/login")),
    page.getByRole("button", { name: "Entrar" }).click(),
  ]);
  // Falha logo com o status e o corpo (um 429 ou 419 apareceria como "tempo esgotado" e esconderia a causa).
  expect(resposta.status(), `login de ${email}: ${(await resposta.text()).slice(0, 200)}`).toBe(200);

  const { payload } = await resposta.json();
  if (payload?.duasEtapasPendente) {
    if (!segredo) throw new Error(`O login de ${email} exige um código de duas etapas.`);
    let confirmacao = await confirmarCodigo(page, await proximoCodigo(segredo));
    // Relógio do contêiner alguns segundos fora do Mac pode tirar o código da janela:
    // espera o próximo passo de 30 s e tenta uma vez mais.
    if (confirmacao.status() === 422) {
      gravarUltimoPasso(Math.max(lerUltimoPasso(), passoAtual()));
      confirmacao = await confirmarCodigo(page, await proximoCodigo(segredo));
    }
    expect(confirmacao.status(), `código de ${email}: ${(await confirmacao.text()).slice(0, 200)}`).toBe(200);
  }

  // Só segue depois de sair da tela de login (navegar antes cortaria a entrada no meio).
  await expect(page).not.toHaveURL(/\/login/);
}

async function confirmarCodigo(page: Page, codigo: string) {
  await page.getByLabel("Código").fill(codigo);
  const [resposta] = await Promise.all([
    page.waitForResponse((r) => r.url().endsWith("/api/login/duas-etapas")),
    page.getByRole("button", { name: "Confirmar" }).click(),
  ]);
  return resposta;
}

export async function sair(page: Page) {
  await page.getByRole("button", { name: "Menu da conta" }).first().click();
  await page.getByRole("menuitem", { name: "Sair" }).click();
  await expect(page).toHaveURL(/\/login/);
}
