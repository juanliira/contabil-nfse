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
