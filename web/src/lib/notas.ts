import type { StatusNota } from "@/types";

/** Ainda esperando a Sefin: a tela consulta de novo sozinha. */
export function statusEmAndamento(status: StatusNota): boolean {
  return status === "processando" || status === "incerta";
}

/** Primeiro e último dia do mês de `data` (AAAA-MM-DD), para filtros e ZIP. */
export function mesDe(data = new Date()): { de: string; ate: string } {
  const ano = data.getFullYear();
  const mes = data.getMonth();
  const doisDigitos = (n: number) => String(n).padStart(2, "0");
  const ultimo = new Date(ano, mes + 1, 0).getDate();

  return { de: `${ano}-${doisDigitos(mes + 1)}-01`, ate: `${ano}-${doisDigitos(mes + 1)}-${doisDigitos(ultimo)}` };
}

/** "2026-11-24" → "11/2026". */
export function competenciaCurta(data: string): string {
  const [ano, mes] = data.split("-");
  return `${mes}/${ano}`;
}

/** Identificador curto para a referência do pedido (RN3): um por abertura da tela. */
export function novaReferencia(): string {
  return typeof crypto !== "undefined" && "randomUUID" in crypto ? crypto.randomUUID() : `ref-${Date.now()}-${Math.random().toString(36).slice(2)}`;
}

const MESES = ["jan", "fev", "mar", "abr", "mai", "jun", "jul", "ago", "set", "out", "nov", "dez"];
const MESES_EXTENSO = ["janeiro", "fevereiro", "março", "abril", "maio", "junho", "julho", "agosto", "setembro", "outubro", "novembro", "dezembro"];

/** "2026-11" → "nov". */
export function mesAbreviado(competencia: string): string {
  return MESES[Number(competencia.slice(5, 7)) - 1] ?? competencia;
}

/** "2026-11" → "novembro". */
export function mesPorExtenso(competencia: string): string {
  return MESES_EXTENSO[Number(competencia.slice(5, 7)) - 1] ?? competencia;
}

/** Variação percentual entre dois decimais em string; null quando a base é zero. */
export function variacao(atual: string, anterior: string): number | null {
  const base = Number(anterior);
  if (base === 0) return null;
  return ((Number(atual) - base) / base) * 100;
}
