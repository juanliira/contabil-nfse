import { api } from "@/lib/api";
import { toApiError } from "@/lib/apiError";
import type { Conta, RespostaApi } from "@/types";

export interface DadosAtualizacaoConta {
  nome: string;
  cnpj?: string;
  email?: string;
  telefone?: string;
}

class ContaService {
  async buscar(contaId: string): Promise<Conta> {
    try {
      const { data } = await api.get<RespostaApi<Conta>>(`/api/conta/${contaId}`);
      return data.payload;
    } catch (erro) {
      throw toApiError(erro, "Não foi possível carregar os dados do escritório.");
    }
  }

  async atualizar(contaId: string, dados: DadosAtualizacaoConta): Promise<Conta> {
    try {
      const { data } = await api.patch<RespostaApi<Conta>>(`/api/conta/${contaId}`, dados);
      return data.payload;
    } catch (erro) {
      throw toApiError(erro, "Não foi possível salvar os dados do escritório.");
    }
  }

  async enviarLogo(contaId: string, arquivo: File): Promise<Conta> {
    try {
      const corpo = new FormData();
      corpo.append("logo", arquivo);
      const { data } = await api.post<RespostaApi<Conta>>(`/api/conta/${contaId}/logo`, corpo, {
        headers: { "Content-Type": "multipart/form-data" },
      });
      return data.payload;
    } catch (erro) {
      throw toApiError(erro, "Não foi possível enviar o logo.");
    }
  }

  async removerLogo(contaId: string): Promise<Conta> {
    try {
      const { data } = await api.delete<RespostaApi<Conta>>(`/api/conta/${contaId}/logo`);
      return data.payload;
    } catch (erro) {
      throw toApiError(erro, "Não foi possível remover o logo.");
    }
  }
}

export const contaService = new ContaService();
