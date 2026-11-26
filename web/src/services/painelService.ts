import { api } from "@/lib/api";
import { toApiError } from "@/lib/apiError";
import type { RespostaApi } from "@/types";

interface AtividadeRecente {
  id: number;
  tipo: "guia" | "documento";
  titulo: string;
  empresaId: number;
  empresaNome: string;
  enviadoEm: string;
}

class PainelService {
  async atividadesRecentes(contaId: string, empresaId?: number): Promise<AtividadeRecente[]> {
    try {
      const { data } = await api.get<RespostaApi<AtividadeRecente[]>>(
        `/api/conta/${contaId}/painel/atividades-recentes`,
        { params: { empresaId } },
      );
      return data.payload;
    } catch (erro) {
      throw toApiError(erro, "Não foi possível carregar as atividades recentes.");
    }
  }
}

export const painelService = new PainelService();
