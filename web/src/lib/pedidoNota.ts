import type { TomadorTela } from "@/components/notas/SeletorTomador";
import { paraDecimal } from "@/lib/moeda";
import { cnpjValido, cpfValido, limparCnpj } from "@/lib/validations";
import type { EnderecoPedido, PedidoNota } from "@/services/notaService";

export interface EnderecoTela {
  cep: string;
  logradouro: string;
  numero: string;
  bairro: string;
  complemento: string;
  municipioIbge: string;
}

export interface FormularioNota {
  tomador: TomadorTela;
  atividadeId: number | null;
  /** Como a pessoa digitou ("1.500,00"). */
  valorTexto: string;
  descricao: string;
  competencia: string;
  municipioPrestacaoIbge: string;
  issRetido: boolean;
  enderecoTomador: EnderecoTela;
  obraCno: string;
  obraEndereco: EnderecoTela;
}

export type ErrosFormulario = Partial<Record<"documento" | "nome" | "email" | "valor" | "descricao" | "endereco" | "obra" | "competencia" | "municipioPrestacao", string>>;

export const ENDERECO_VAZIO: EnderecoTela = { cep: "", logradouro: "", numero: "", bairro: "", complemento: "", municipioIbge: "" };

const enderecoPreenchido = (e: EnderecoTela) => [e.cep, e.logradouro, e.bairro].some((v) => v.trim() !== "");

function enderecoCompleto(e: EnderecoTela): boolean {
  return /^\d{8}$/.test(e.cep.replace(/\D/g, "")) && e.logradouro.trim() !== "" && e.bairro.trim() !== "" && /^\d{7}$/.test(e.municipioIbge);
}

function paraEnderecoPedido(e: EnderecoTela): EnderecoPedido {
  return {
    cep: e.cep.replace(/\D/g, ""),
    logradouro: e.logradouro.trim(),
    numero: e.numero.trim() || null,
    bairro: e.bairro.trim(),
    complemento: e.complemento.trim() || null,
    municipioIbge: e.municipioIbge,
  };
}

/**
 * Confere o que a Sefin recusaria e monta o corpo do pedido. A validação que vale é a
 * da API; esta existe para a pessoa ver o problema no campo, antes de enviar.
 */
export function montarPedido(f: FormularioNota, referencia: string, opcoes: { exigeObra: boolean }): { pedido: PedidoNota | null; erros: ErrosFormulario } {
  const erros: ErrosFormulario = {};
  const documento = limparCnpj(f.tomador.documento);

  if (f.tomador.tipo === "cnpj" && !cnpjValido(documento)) erros.documento = "CNPJ inválido.";
  if (f.tomador.tipo === "cpf" && !cpfValido(documento)) erros.documento = "CPF inválido.";
  if (f.tomador.tipo !== "nenhum" && f.tomador.nome.trim() === "") erros.nome = "Informe o nome do tomador.";
  if (f.tomador.email.trim() !== "" && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(f.tomador.email.trim())) erros.email = "E-mail inválido.";

  const valor = paraDecimal(f.valorTexto);
  if (valor === null || valor === "0.00") erros.valor = "Informe o valor do serviço.";

  if (!/^\d{7}$/.test(f.municipioPrestacaoIbge)) erros.municipioPrestacao = "Informe o código IBGE de 7 dígitos.";

  if (f.descricao.trim() === "") erros.descricao = "Descreva o serviço.";

  const comEndereco = enderecoPreenchido(f.enderecoTomador);
  if (f.issRetido && (f.tomador.tipo === "nenhum" || !enderecoCompleto(f.enderecoTomador))) {
    erros.endereco = "ISS retido pede o tomador identificado e com endereço completo.";
  } else if (comEndereco && !enderecoCompleto(f.enderecoTomador)) {
    erros.endereco = "Complete o endereço (CEP, rua, bairro e código IBGE do município) ou deixe em branco.";
  }

  const cno = f.obraCno.replace(/\D/g, "");
  if (opcoes.exigeObra && cno === "" && !enderecoCompleto(f.obraEndereco)) {
    erros.obra = "Serviço de construção: informe o CNO da obra ou o endereço completo dela.";
  }

  if (Object.keys(erros).length > 0 || valor === null) {
    return { pedido: null, erros };
  }

  return {
    erros,
    pedido: {
      referencia,
      tomador:
        f.tomador.tipo === "nenhum"
          ? null
          : {
              documento,
              nome: f.tomador.nome.trim(),
              email: f.tomador.email.trim() || null,
              endereco: comEndereco ? paraEnderecoPedido(f.enderecoTomador) : null,
            },
      atividadeId: f.atividadeId,
      valor,
      descricao: f.descricao.trim(),
      competencia: f.competencia,
      municipioPrestacaoIbge: f.municipioPrestacaoIbge,
      issRetido: f.issRetido,
      obra: !opcoes.exigeObra ? null : cno !== "" ? { cno } : { endereco: paraEnderecoPedido(f.obraEndereco) },
    },
  };
}
