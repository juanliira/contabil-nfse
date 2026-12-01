import axios from "axios";

import { env } from "@/config/env";
import { api } from "@/lib/api";
import { toApiError } from "@/lib/apiError";
import type { ConfiguracaoDuasEtapas, RespostaApi, ResultadoLogin, TipoUsuario, UsuarioAutenticado } from "@/types";

export interface DadosCadastro {
  nomeConta: string;
  cnpj?: string;
  nome: string;
  email: string;
  telefone?: string;
  senha: string;
  senha_confirmation: string;
  /** Aceite dos Termos de Uso e da Política de Privacidade (a API exige true). */
  aceiteTermos: true;
}

export interface InfoConvite {
  nome: string;
  email: string;
  tipo: TipoUsuario;
  conta: { nome: string };
  pendente: boolean;
}

// A consulta inicial a /api/user cria uma sessão (mesmo respondendo 401). Se ela terminar depois do
// csrf-cookie, o cookie de sessão é trocado e o POST seguinte toma 419. Por isso quem prepara o CSRF espera.
let consultaDoUsuario: Promise<unknown> | null = null;

/** Garante o cookie de CSRF do Sanctum (`contabil-xsrf`) antes de rotas com sessão. */
async function prepararCsrf(): Promise<void> {
  await consultaDoUsuario;
  await axios.get(`${env.apiUrl}/sanctum/csrf-cookie`, { withCredentials: true });
}

class AuthService {
  /** Primeiro passo. Com duas etapas ativas, a API não autentica e espera o código. */
  async login(email: string, senha: string): Promise<ResultadoLogin> {
    try {
      await prepararCsrf();
      const { data } = await api.post<RespostaApi<UsuarioAutenticado | { duasEtapasPendente: true }>>("/api/login", { email, senha });
      return "duasEtapasPendente" in data.payload ? { tipo: "codigo" } : { tipo: "entrou", usuario: data.payload };
    } catch (erro) {
      throw toApiError(erro, "Não foi possível entrar.");
    }
  }

  async loginComCodigo(codigo: string): Promise<UsuarioAutenticado> {
    try {
      const { data } = await api.post<RespostaApi<UsuarioAutenticado>>("/api/login/duas-etapas", { codigo });
      return data.payload;
    } catch (erro) {
      throw toApiError(erro, "Não foi possível conferir o código.");
    }
  }

  /** Confirma a identidade antes de ação sensível; vale por alguns minutos. */
  async reautenticar(senha: string, codigo?: string): Promise<void> {
    try {
      await api.post("/api/user/reautenticar", { senha, codigo: codigo || undefined });
    } catch (erro) {
      throw toApiError(erro, "Não foi possível confirmar sua identidade.");
    }
  }

  async iniciarDuasEtapas(): Promise<ConfiguracaoDuasEtapas> {
    try {
      const { data } = await api.post<RespostaApi<ConfiguracaoDuasEtapas>>("/api/user/duas-etapas/iniciar");
      return data.payload;
    } catch (erro) {
      throw toApiError(erro, "Não foi possível começar a configuração.");
    }
  }

  async confirmarDuasEtapas(codigo: string): Promise<{ codigosRecuperacao: string[]; usuario: UsuarioAutenticado }> {
    try {
      const { data } = await api.post<RespostaApi<{ codigosRecuperacao: string[]; usuario: UsuarioAutenticado }>>(
        "/api/user/duas-etapas/confirmar",
        { codigo },
      );
      return data.payload;
    } catch (erro) {
      throw toApiError(erro, "Não foi possível ativar a verificação em duas etapas.");
    }
  }

  async novosCodigosRecuperacao(): Promise<string[]> {
    try {
      const { data } = await api.post<RespostaApi<{ codigosRecuperacao: string[] }>>("/api/user/duas-etapas/codigos-recuperacao");
      return data.payload.codigosRecuperacao;
    } catch (erro) {
      throw toApiError(erro, "Não foi possível gerar novos códigos.");
    }
  }

  async desativarDuasEtapas(): Promise<UsuarioAutenticado> {
    try {
      const { data } = await api.delete<RespostaApi<UsuarioAutenticado>>("/api/user/duas-etapas");
      return data.payload;
    } catch (erro) {
      throw toApiError(erro, "Não foi possível desativar.");
    }
  }

  async cadastrar(dados: DadosCadastro): Promise<UsuarioAutenticado> {
    try {
      await prepararCsrf();
      const { data } = await api.post<RespostaApi<UsuarioAutenticado>>("/api/auth/register", dados);
      return data.payload;
    } catch (erro) {
      throw toApiError(erro, "Não foi possível criar a conta.");
    }
  }

  async me(): Promise<UsuarioAutenticado> {
    const consulta = api.get<RespostaApi<UsuarioAutenticado>>("/api/user");
    // Erro é tratado por quem chamou; aqui só importa saber quando a consulta terminou.
    consultaDoUsuario = consulta.then(
      () => undefined,
      () => undefined,
    );
    try {
      const { data } = await consulta;
      return data.payload;
    } catch (erro) {
      throw toApiError(erro, "Não foi possível carregar seu usuário.");
    }
  }

  async logout(): Promise<void> {
    try {
      await api.post("/api/logout");
    } catch (erro) {
      throw toApiError(erro, "Não foi possível sair.");
    }
  }

  async verificarEmail(token: string): Promise<void> {
    try {
      await api.post("/api/auth/verificar-email", { token });
    } catch (erro) {
      throw toApiError(erro, "Não foi possível verificar o e-mail.");
    }
  }

  async reenviarVerificacaoEmail(): Promise<void> {
    try {
      await api.post("/api/auth/reenviar-verificacao-email");
    } catch (erro) {
      throw toApiError(erro, "Não foi possível reenviar o link.");
    }
  }

  async solicitarRedefinicaoSenha(email: string): Promise<string> {
    try {
      await prepararCsrf();
      const { data } = await api.post<RespostaApi<unknown>>("/api/auth/solicitar-redefinicao-senha", { email });
      return data.mensagem;
    } catch (erro) {
      throw toApiError(erro, "Não foi possível enviar o link.");
    }
  }

  async redefinirSenha(token: string, novaSenha: string, confirmacao: string): Promise<void> {
    try {
      await api.post("/api/auth/redefinir-senha", {
        token,
        novaSenha,
        novaSenha_confirmation: confirmacao,
      });
    } catch (erro) {
      throw toApiError(erro, "Não foi possível redefinir a senha.");
    }
  }

  async validarConvite(token: string): Promise<InfoConvite> {
    try {
      const { data } = await api.post<RespostaApi<InfoConvite>>("/api/auth/convite", { token });
      return data.payload;
    } catch (erro) {
      throw toApiError(erro, "Convite inválido ou expirado.");
    }
  }

  async aceitarConvite(token: string, senha: string, confirmacao: string, nome?: string): Promise<UsuarioAutenticado> {
    try {
      await prepararCsrf();
      const { data } = await api.post<RespostaApi<UsuarioAutenticado>>("/api/auth/aceitar-convite", {
        token,
        nome,
        senha,
        senha_confirmation: confirmacao,
        aceiteTermos: true,
      });
      return data.payload;
    } catch (erro) {
      throw toApiError(erro, "Não foi possível aceitar o convite.");
    }
  }
}

export const authService = new AuthService();
