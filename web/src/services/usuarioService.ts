import { api } from "@/lib/api";
import { toApiError } from "@/lib/apiError";
import type { Papel, RespostaApi, RespostaListaApi, StatusUsuario, TipoUsuario, Usuario } from "@/types";

export interface FiltrosUsuarios {
  busca?: string;
  status?: StatusUsuario;
  tipo?: TipoUsuario;
  page?: number;
  perPage?: number;
}

export interface DadosConvite {
  nome: string;
  email: string;
  papel: Exclude<Papel, "dono">;
  telefone?: string;
}

/** O papel não muda: escritório e cliente são lados fixos, e a equipe tem um papel só. */
export interface DadosAtualizacaoUsuario {
  status: Exclude<StatusUsuario, "convidado">;
}

class UsuarioService {
  async listar(contaId: string, filtros: FiltrosUsuarios = {}): Promise<RespostaListaApi<Usuario>> {
    try {
      const { data } = await api.get<RespostaListaApi<Usuario>>(`/api/conta/${contaId}/usuarios`, {
        params: filtros,
      });
      return data;
    } catch (erro) {
      throw toApiError(erro, "Não foi possível carregar os usuários.");
    }
  }

  async convidar(contaId: string, dados: DadosConvite): Promise<Usuario> {
    try {
      const { data } = await api.post<RespostaApi<Usuario>>(`/api/conta/${contaId}/usuarios`, dados);
      return data.payload;
    } catch (erro) {
      throw toApiError(erro, "Não foi possível enviar o convite.");
    }
  }

  async reenviarConvite(contaId: string, usuarioId: number): Promise<void> {
    try {
      await api.post(`/api/conta/${contaId}/usuarios/${usuarioId}/reenviar-convite`);
    } catch (erro) {
      throw toApiError(erro, "Não foi possível reenviar o convite.");
    }
  }

  async atualizar(contaId: string, usuarioId: number, dados: DadosAtualizacaoUsuario): Promise<Usuario> {
    try {
      const { data } = await api.patch<RespostaApi<Usuario>>(`/api/conta/${contaId}/usuarios/${usuarioId}`, dados);
      return data.payload;
    } catch (erro) {
      throw toApiError(erro, "Não foi possível atualizar o usuário.");
    }
  }
}

export const usuarioService = new UsuarioService();
