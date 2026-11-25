import { api } from "@/lib/api";
import { toApiError } from "@/lib/apiError";
import type { PedidoNota } from "@/services/notaService";
import type { AgendamentoNota, RespostaApi, RespostaListaApi } from "@/types";

export type PedidoAgendamento = Omit<PedidoNota, "competencia"> & { diaDoMes: number; inicio: string | null; fim: string | null };

export const agendamentoNotaService = {
  async listar(contaId: string, empresaId?: number, page = 1) {
    try {
      const { data } = await api.get<RespostaListaApi<AgendamentoNota>>(`/api/conta/${contaId}/agendamentos`, { params: { empresaId, page } });
      return data;
    } catch (erro) {
      throw toApiError(erro, "Não foi possível carregar os agendamentos.");
    }
  },

  async criar(contaId: string, empresaId: number, pedido: PedidoAgendamento) {
    try {
      const { data } = await api.post<RespostaApi<AgendamentoNota>>(`/api/conta/${contaId}/empresas/${empresaId}/agendamentos`, pedido);
      return data.payload;
    } catch (erro) {
      throw toApiError(erro, "Não foi possível salvar o agendamento.");
    }
  },

  async alterarPausa(contaId: string, agenda: AgendamentoNota, pausado: boolean) {
    try {
      const { data } = await api.patch<RespostaApi<AgendamentoNota>>(`/api/conta/${contaId}/empresas/${agenda.empresaId}/agendamentos/${agenda.id}`, { pausado });
      return data.payload;
    } catch (erro) {
      throw toApiError(erro, "Não foi possível alterar o agendamento.");
    }
  },
};
