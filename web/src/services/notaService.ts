import { api } from "@/lib/api";
import { toApiError } from "@/lib/apiError";
import type { AmbienteEmissao, EstimativaImposto, NotaFiscal, NotaLista, RespostaApi, RespostaListaApi, ResumoCarteira, ResumoEmpresa, StatusNota, TomadorRecente } from "@/types";

export interface FiltrosNotas {
  empresaId?: number;
  status?: StatusNota;
  de?: string;
  ate?: string;
  busca?: string;
  page?: number;
  perPage?: number;
}

export interface EnderecoPedido {
  municipioIbge: string;
  cep: string;
  logradouro: string;
  numero?: string | null;
  bairro: string;
  complemento?: string | null;
}

/** Corpo de `POST .../notas` (ESPECIFICACAO §7.4). `referencia` é gerada ao abrir a tela (RN3). */
export interface PedidoNota {
  referencia: string;
  tomador: { documento: string; nome: string; email?: string | null; endereco?: EnderecoPedido | null } | null;
  atividadeId?: number | null;
  /** String decimal ("1500.00"). */
  valor: string;
  descricao: string;
  competencia?: string;
  issRetido?: boolean;
  municipioPrestacaoIbge?: string;
  obra?: { cno?: string | null; endereco?: EnderecoPedido | null } | null;
}

export interface MotivoSubstituicao {
  codigoMotivo: string;
  motivo: string;
}

const conta = (contaId: string) => `/api/conta/${contaId}`;
const daEmpresa = (contaId: string, empresaId: number) => `${conta(contaId)}/empresas/${empresaId}`;

/** Erro com responseType blob chega como Blob: converte para a mensagem da API. */
async function erroDeArquivo(erro: unknown, padrao: string): Promise<never> {
  const resposta = (erro as { response?: { data?: unknown } }).response;
  if (resposta?.data instanceof Blob) {
    try {
      resposta.data = JSON.parse(await resposta.data.text());
    } catch {
      // Corpo não era JSON: segue com a mensagem padrão.
    }
  }
  throw toApiError(erro, padrao);
}

class NotaService {
  /** Notas de todas as empresas visíveis (o cliente, só as dele); `empresaId` filtra uma. */
  async listar(contaId: string, filtros: FiltrosNotas = {}): Promise<RespostaListaApi<NotaLista>> {
    try {
      const { data } = await api.get<RespostaListaApi<NotaLista>>(`${conta(contaId)}/notas`, { params: filtros });
      return data;
    } catch (erro) {
      throw toApiError(erro, "Não foi possível carregar as notas.");
    }
  }

  async buscar(contaId: string, empresaId: number, id: number): Promise<NotaFiscal> {
    try {
      const { data } = await api.get<RespostaApi<NotaFiscal>>(`${daEmpresa(contaId, empresaId)}/notas/${id}`);
      return data.payload;
    } catch (erro) {
      throw toApiError(erro, "Não foi possível carregar a nota.");
    }
  }

  async emitir(contaId: string, empresaId: number, pedido: PedidoNota): Promise<NotaFiscal> {
    try {
      const { data } = await api.post<RespostaApi<NotaFiscal>>(`${daEmpresa(contaId, empresaId)}/notas`, pedido);
      return data.payload;
    } catch (erro) {
      throw toApiError(erro, "Não foi possível emitir a nota.");
    }
  }

  /** Pede reautenticação: chame dentro de `useReautenticacao().executar(...)`. */
  async substituir(contaId: string, empresaId: number, id: number, pedido: PedidoNota & MotivoSubstituicao): Promise<NotaFiscal> {
    try {
      const { data } = await api.post<RespostaApi<NotaFiscal>>(`${daEmpresa(contaId, empresaId)}/notas/${id}/substituir`, pedido);
      return data.payload;
    } catch (erro) {
      throw toApiError(erro, "Não foi possível substituir a nota.");
    }
  }

  /** Pede reautenticação: chame dentro de `useReautenticacao().executar(...)`. */
  async cancelar(contaId: string, empresaId: number, id: number, codigoMotivo: string, motivo: string): Promise<NotaFiscal> {
    try {
      const { data } = await api.post<RespostaApi<NotaFiscal>>(`${daEmpresa(contaId, empresaId)}/notas/${id}/cancelar`, { codigoMotivo, motivo });
      return data.payload;
    } catch (erro) {
      throw toApiError(erro, "Não foi possível cancelar a nota.");
    }
  }

  /** Números do painel da empresa (M8). `mes` no formato "AAAA-MM"; sem ele, o mês corrente. */
  async resumoEmpresa(contaId: string, empresaId: number, mes?: string): Promise<ResumoEmpresa> {
    try {
      const { data } = await api.get<RespostaApi<ResumoEmpresa>>(`${daEmpresa(contaId, empresaId)}/notas/resumo`, { params: { mes } });
      return data.payload;
    } catch (erro) {
      throw toApiError(erro, "Não foi possível carregar o resumo da empresa.");
    }
  }

  async resumoCarteira(contaId: string, mes?: string): Promise<ResumoCarteira> {
    try {
      const { data } = await api.get<RespostaApi<ResumoCarteira>>(`${conta(contaId)}/notas/resumo`, { params: { mes } });
      return data.payload;
    } catch (erro) {
      throw toApiError(erro, "Não foi possível carregar o resumo das notas.");
    }
  }

  async estimar(contaId: string, empresaId: number, valor: string, competencia?: string): Promise<EstimativaImposto> {
    try {
      const { data } = await api.get<RespostaApi<EstimativaImposto>>(`${daEmpresa(contaId, empresaId)}/notas/estimativa`, { params: { valor, competencia } });
      return data.payload;
    } catch (erro) {
      throw toApiError(erro, "Não foi possível estimar o imposto.");
    }
  }

  async consultarCnpjTomador(contaId: string, empresaId: number, cnpj: string, signal?: AbortSignal): Promise<string> {
    const { data } = await api.get<RespostaApi<{ razaoSocial: string }>>(
      `${daEmpresa(contaId, empresaId)}/tomadores/consulta-cnpj/${cnpj}`,
      { signal },
    );
    return data.payload.razaoSocial;
  }

  async tomadores(contaId: string, empresaId: number, busca?: string): Promise<TomadorRecente[]> {
    try {
      const { data } = await api.get<RespostaApi<TomadorRecente[]>>(`${daEmpresa(contaId, empresaId)}/tomadores`, { params: { busca } });
      return data.payload;
    } catch (erro) {
      throw toApiError(erro, "Não foi possível carregar os tomadores.");
    }
  }

  /** PDF, XML e ZIP vêm autenticados (sem link que circule) e nunca entram no cache. */
  async arquivo(contaId: string, empresaId: number, id: number, tipo: "pdf" | "xml"): Promise<Blob> {
    try {
      const { data } = await api.get<Blob>(`${daEmpresa(contaId, empresaId)}/notas/${id}/${tipo}`, { responseType: "blob" });
      return data;
    } catch (erro) {
      return erroDeArquivo(erro, tipo === "pdf" ? "Não foi possível baixar o PDF." : "Não foi possível baixar o XML.");
    }
  }

  async zip(contaId: string, empresaId: number, periodo: { de: string; ate: string; ambiente: AmbienteEmissao }, apos?: string) {
    try {
      const { data, headers } = await api.get<Blob>(`${daEmpresa(contaId, empresaId)}/notas/zip`, {
        params: { ...periodo, apos },
        responseType: "blob",
      });
      const proximo = headers["x-proximo-cursor"];
      return { arquivo: data, proximo: typeof proximo === "string" ? proximo : undefined };
    } catch (erro) {
      return erroDeArquivo(erro, "Não foi possível montar o ZIP.");
    }
  }
}

export const notaService = new NotaService();

/** Salva um Blob como arquivo e libera a memória. */
export function salvarArquivo(arquivo: Blob, nome: string): void {
  const url = URL.createObjectURL(arquivo);
  const link = document.createElement("a");
  link.href = url;
  link.download = nome;
  link.click();
  setTimeout(() => URL.revokeObjectURL(url), 1000);
}
