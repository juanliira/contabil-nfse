import { api } from "@/lib/api";
import { toApiError } from "@/lib/apiError";
import type { RespostaApi, ServicoNacional } from "@/types";

const base = (contaId: string) => `/api/conta/${contaId}/catalogo/servicos`;

/** Catálogo fiscal oficial (Etapa 4B): lista nacional de serviços e os NBS de cada subitem. */
class CatalogoService {
  async buscar(contaId: string, busca: string): Promise<ServicoNacional[]> {
    try {
      const { data } = await api.get<RespostaApi<ServicoNacional[]>>(base(contaId), { params: { busca } });
      return data.payload;
    } catch (erro) {
      throw toApiError(erro, "Não foi possível buscar na lista de serviços.");
    }
  }

  async servico(contaId: string, codigo: string): Promise<ServicoNacional> {
    try {
      const { data } = await api.get<RespostaApi<ServicoNacional>>(`${base(contaId)}/${codigo}`);
      return data.payload;
    } catch (erro) {
      throw toApiError(erro, "Não foi possível carregar o serviço.");
    }
  }
}

export const catalogoService = new CatalogoService();

/** "010401" → "01.04.01". */
export function formatarCodigoServico(codigo: string): string {
  return `${codigo.slice(0, 2)}.${codigo.slice(2, 4)}.${codigo.slice(4, 6)}`;
}
