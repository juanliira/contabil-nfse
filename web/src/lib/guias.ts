import type { CategoriaDocumento, TipoGuia } from "@/types";

export const TIPOS_GUIA: { valor: TipoGuia; rotulo: string }[] = [
  { valor: "das", rotulo: "DAS (Simples Nacional)" },
  { valor: "dctfweb", rotulo: "DCTFWeb (INSS)" },
  { valor: "darf", rotulo: "DARF" },
  { valor: "fgts", rotulo: "FGTS Digital" },
  { valor: "iss", rotulo: "ISS (prefeitura)" },
  { valor: "outra", rotulo: "Outra" },
];

/** Linha de 48 em blocos de 12 (como sai impressa); boleto e barras em grupos de 5. */
export function formatarCodigoBarras(codigo: string): string {
  const tamanho = codigo.length === 48 ? 12 : 5;
  return codigo.match(new RegExp(`.{1,${tamanho}}`, "g"))?.join(" ") ?? codigo;
}

export const CATEGORIAS: { valor: CategoriaDocumento; rotulo: string }[] = [
  { valor: "cartao_cnpj", rotulo: "Cartão CNPJ" },
  { valor: "contrato_social", rotulo: "Contrato social" },
  { valor: "alvara", rotulo: "Alvará" },
  { valor: "termo_regime", rotulo: "Termo de opção pelo Simples" },
  { valor: "contrato_escritorio", rotulo: "Contrato com o escritório" },
  { valor: "pro_labore", rotulo: "Recibo de pró-labore" },
  { valor: "outros", rotulo: "Outros" },
];

