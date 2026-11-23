import { api } from "@/lib/api";
import { toApiError } from "@/lib/apiError";
import type { AcaoAuditoria, RegistroAuditoria, RespostaListaApi, TipoRegistroAuditoria } from "@/types";

export interface FiltrosAuditoria {
  tipo?: TipoRegistroAuditoria;
  acao?: AcaoAuditoria;
  usuarioId?: number;
  de?: string;
  ate?: string;
  page?: number;
  perPage?: number;
}

class AuditoriaService {
  async listar(contaId: string, filtros: FiltrosAuditoria = {}): Promise<RespostaListaApi<RegistroAuditoria>> {
    try {
      const { data } = await api.get<RespostaListaApi<RegistroAuditoria>>(`/api/conta/${contaId}/auditoria`, { params: filtros });
      return data;
    } catch (erro) {
      throw toApiError(erro, "Não foi possível carregar o log de auditoria.");
    }
  }
}

export const auditoriaService = new AuditoriaService();
