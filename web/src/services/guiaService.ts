import { api } from "@/lib/api";
import { toApiError } from "@/lib/apiError";
import type { Guia, RespostaApi, SituacaoGuia, TipoGuia } from "@/types";

export interface FiltrosGuias {
  situacao?: SituacaoGuia;
  empresaId?: number;
  ano?: number;
}

export interface NovaGuia {
  tipo: TipoGuia;
  /** "AAAA-MM". */
  competencia: string;
  vencimento: string;
  /** String decimal ("360.00"). */
  valor: string;
  codigoBarras?: string;
  arquivo: File;
}

const conta = (contaId: string) => `/api/conta/${contaId}`;
const daEmpresa = (contaId: string, empresaId: number) => `${conta(contaId)}/empresas/${empresaId}/guias`;

/** Erro com responseType blob chega como Blob: converte para a mensagem da API. */
async function erroDeArquivo(erro: unknown, padrao: string): Promise<never> {
  const resposta = (erro as { response?: { data?: unknown } }).response;
  if (resposta?.data instanceof Blob) {
    try {
      resposta.data = JSON.parse(await resposta.data.text());
    } catch {
      // Corpo não era JSON.
    }
  }
  throw toApiError(erro, padrao);
}

/** Guias de imposto (M6). O PDF vem como Blob autenticado, nunca por link que circule. */
class GuiaService {
  async listar(contaId: string, filtros: FiltrosGuias = {}): Promise<Guia[]> {
    try {
      const { data } = await api.get<RespostaApi<Guia[]>>(`${conta(contaId)}/guias`, { params: filtros });
      return data.payload;
    } catch (erro) {
      throw toApiError(erro, "Não foi possível carregar as guias.");
    }
  }

  async criar(contaId: string, empresaId: number, guia: NovaGuia): Promise<Guia> {
    try {
      const corpo = new FormData();
      corpo.append("tipo", guia.tipo);
      corpo.append("competencia", guia.competencia);
      corpo.append("vencimento", guia.vencimento);
      corpo.append("valor", guia.valor);
      if (guia.codigoBarras) corpo.append("codigoBarras", guia.codigoBarras);
      corpo.append("arquivo", guia.arquivo);
      const { data } = await api.post<RespostaApi<Guia>>(daEmpresa(contaId, empresaId), corpo, { headers: { "Content-Type": "multipart/form-data" } });
      return data.payload;
    } catch (erro) {
      throw toApiError(erro, "Não foi possível enviar a guia.");
    }
  }

  async marcarPaga(contaId: string, empresaId: number, id: number, pagaEm?: string): Promise<Guia> {
    try {
      const { data } = await api.post<RespostaApi<Guia>>(`${daEmpresa(contaId, empresaId)}/${id}/paga`, { pagaEm });
      return data.payload;
    } catch (erro) {
      throw toApiError(erro, "Não foi possível marcar a guia como paga.");
    }
  }

  async desfazerPagamento(contaId: string, empresaId: number, id: number): Promise<Guia> {
    try {
      const { data } = await api.delete<RespostaApi<Guia>>(`${daEmpresa(contaId, empresaId)}/${id}/paga`);
      return data.payload;
    } catch (erro) {
      throw toApiError(erro, "Não foi possível desfazer o pagamento.");
    }
  }

  async excluir(contaId: string, empresaId: number, id: number): Promise<void> {
    try {
      await api.delete(`${daEmpresa(contaId, empresaId)}/${id}`);
    } catch (erro) {
      throw toApiError(erro, "Não foi possível excluir a guia.");
    }
  }

  async arquivo(contaId: string, empresaId: number, id: number): Promise<Blob> {
    try {
      const { data } = await api.get<Blob>(`${daEmpresa(contaId, empresaId)}/${id}/arquivo`, { responseType: "blob" });
      return data;
    } catch (erro) {
      return erroDeArquivo(erro, "Não foi possível baixar a guia.");
    }
  }
}

export const guiaService = new GuiaService();
