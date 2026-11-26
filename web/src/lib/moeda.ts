/**
 * Dinheiro trafega como string decimal ("120000.50"), nunca float (regra do projeto).
 * Estas funções só convertem entre o que a pessoa digita e esse formato.
 */

/** "120.000,50" ou "120000.5" → "120000.50"; vazio → "0.00"; inválido → null. */
export function paraDecimal(texto: string): string | null {
  const limpo = texto.trim().replace(/\s|R\$/g, "");
  if (limpo === "") return "0.00";
  // Com vírgula, ela é o separador decimal e os pontos são de milhar.
  const normalizado = limpo.includes(",") ? limpo.replace(/\./g, "").replace(",", ".") : limpo;
  if (!/^\d{1,12}(\.\d{1,2})?$/.test(normalizado)) return null;
  const [inteiro, centavos = ""] = normalizado.split(".");
  return `${String(Number(inteiro))}.${centavos.padEnd(2, "0")}`;
}

/** "120000.50" → "120.000,50" (sem passar por float). */
export function decimalParaTexto(decimal: string): string {
  const [inteiro, centavos = "00"] = decimal.split(".");
  return `${inteiro.replace(/\B(?=(\d{3})+(?!\d))/g, ".")},${centavos.padEnd(2, "0").slice(0, 2)}`;
}

/**
 * Só para exibição em gráfico e indicador: "186420.00" → "R$ 186,4 mil", "1284000.00" → "R$ 1,28 mi".
 * A conta de verdade nunca passa por aqui.
 */
export function valorCompacto(decimal: string): string {
  const n = Number(decimal);
  const fmt = (v: number, casas: number) => v.toLocaleString("pt-BR", { minimumFractionDigits: 0, maximumFractionDigits: casas });
  if (n >= 1_000_000) return `R$ ${fmt(n / 1_000_000, 2)} mi`;
  if (n >= 1_000) return `R$ ${fmt(n / 1_000, 1)} mil`;
  return `R$ ${fmt(n, 2)}`;
}
