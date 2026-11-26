import { api } from "@/lib/api";
import { toApiError } from "@/lib/apiError";
import type { CategoriaDocumento, DocumentoEmpresa, RespostaApi } from "@/types";

export interface FiltrosDocumentos {
  categoria?: CategoriaDocumento;
  ano?: number;
}

export interface NovoDocumento {
  categoria: CategoriaDocumento;
  nome: string;
  /** "AAAA-MM", obrigatório no pró-labore. */
  competencia?: string;
  arquivo: File;
}

const base = (contaId: string, empresaId: number) => `/api/conta/${contaId}/empresas/${empresaId}/documentos`;

/** Documentos da empresa e recibos de pró-labore (M7). Arquivo só como Blob autenticado. */
class DocumentoService {
  async listar(contaId: string, empresaId: number, filtros: FiltrosDocumentos = {}): Promise<DocumentoEmpresa[]> {
    try {
      const { data } = await api.get<RespostaApi<DocumentoEmpresa[]>>(base(contaId, empresaId), { params: filtros });
      return data.payload;
    } catch (erro) {
      throw toApiError(erro, "Não foi possível carregar os documentos.");
    }
  }

  async criar(contaId: string, empresaId: number, doc: NovoDocumento): Promise<DocumentoEmpresa> {
    try {
      const corpo = new FormData();
      corpo.append("categoria", doc.categoria);
      corpo.append("nome", doc.nome);
      if (doc.competencia) corpo.append("competencia", doc.competencia);
      corpo.append("arquivo", doc.arquivo);
      const { data } = await api.post<RespostaApi<DocumentoEmpresa>>(base(contaId, empresaId), corpo, { headers: { "Content-Type": "multipart/form-data" } });
      return data.payload;
    } catch (erro) {
      throw toApiError(erro, "Não foi possível enviar o documento.");
    }
  }

  async excluir(contaId: string, empresaId: number, id: number): Promise<void> {
    try {
      await api.delete(`${base(contaId, empresaId)}/${id}`);
    } catch (erro) {
      throw toApiError(erro, "Não foi possível excluir o documento.");
    }
  }

  async arquivo(contaId: string, empresaId: number, id: number): Promise<Blob> {
    try {
      const { data } = await api.get<Blob>(`${base(contaId, empresaId)}/${id}/arquivo`, { responseType: "blob" });
      return data;
    } catch (erro) {
      const resposta = (erro as { response?: { data?: unknown } }).response;
      if (resposta?.data instanceof Blob) {
        try {
          resposta.data = JSON.parse(await resposta.data.text());
        } catch {
          // Corpo não era JSON.
        }
      }
      throw toApiError(erro, "Não foi possível baixar o documento.");
    }
  }
}

export const documentoService = new DocumentoService();
