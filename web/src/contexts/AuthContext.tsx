import { createContext, useCallback, useContext, useEffect, useMemo, useState, type ReactNode } from "react";

import { queryClient } from "@/config/queryClient";
import { toApiError } from "@/lib/apiError";
import { authService, type DadosCadastro } from "@/services/authService";
import type { ContaDoUsuario, Papel, Permissao, ResultadoLogin, UsuarioAutenticado } from "@/types";

/** Snapshot só para reidratar a UI (nome no topo). Nunca carrega permissão. */
const CHAVE_SNAPSHOT = "usuario";

interface SnapshotUsuario {
  nome: string;
  email: string;
}

interface AuthContextValor {
  usuario: UsuarioAutenticado | null;
  snapshot: SnapshotUsuario | null;
  conta: ContaDoUsuario | null;
  /** Fonte de autorização. Vazio enquanto o `me()` não resolveu. */
  permissoes: Permissao[];
  /** Só para exibição: a autorização é por permissão. */
  papel: Papel | null;
  isAuthenticated: boolean;
  isLoading: boolean;
  /** Falha não-401 no boot (rede, 5xx): não desloga, oferece tentar de novo. */
  erroBoot: string | null;
  tentarNovamenteBoot: () => void;
  /** Com duas etapas ativas devolve `{ tipo: "codigo" }` e a pessoa segue em `loginComCodigo`. */
  login: (email: string, senha: string) => Promise<ResultadoLogin>;
  loginComCodigo: (codigo: string) => Promise<UsuarioAutenticado>;
  /** Escritório sem duas etapas ativas: só a tela de segurança funciona. */
  precisaConfigurarDuasEtapas: boolean;
  cadastrar: (dados: DadosCadastro) => Promise<UsuarioAutenticado>;
  entrarComUsuario: (usuario: UsuarioAutenticado) => void;
  logout: () => Promise<void>;
  refreshUsuario: () => Promise<void>;
}

const AuthContext = createContext<AuthContextValor | undefined>(undefined);

function lerSnapshot(): SnapshotUsuario | null {
  try {
    const bruto = localStorage.getItem(CHAVE_SNAPSHOT);
    return bruto ? (JSON.parse(bruto) as SnapshotUsuario) : null;
  } catch {
    return null;
  }
}

function salvarSnapshot(usuario: UsuarioAutenticado | null): void {
  try {
    if (usuario) {
      localStorage.setItem(CHAVE_SNAPSHOT, JSON.stringify({ nome: usuario.nome, email: usuario.email }));
    } else {
      localStorage.removeItem(CHAVE_SNAPSHOT);
    }
  } catch {
    // Storage indisponível: a sessão real é o cookie, segue sem snapshot.
  }
}

export function AuthProvider({ children }: { children: ReactNode }) {
  const [usuario, setUsuario] = useState<UsuarioAutenticado | null>(null);
  const [snapshot, setSnapshot] = useState<SnapshotUsuario | null>(lerSnapshot);
  const [isLoading, setIsLoading] = useState(true);
  const [erroBoot, setErroBoot] = useState<string | null>(null);
  const [tentativaBoot, setTentativaBoot] = useState(0);

  const aplicarUsuario = useCallback((novo: UsuarioAutenticado | null) => {
    setUsuario(novo);
    salvarSnapshot(novo);
    setSnapshot(novo ? { nome: novo.nome, email: novo.email } : null);
  }, []);

  useEffect(() => {
    let cancelado = false;
    setIsLoading(true);
    setErroBoot(null);

    authService
      .me()
      .then((me) => !cancelado && aplicarUsuario(me))
      .catch((erro) => {
        if (cancelado) return;
        const apiErro = toApiError(erro);
        if (apiErro.status === 401) {
          aplicarUsuario(null);
        } else {
          setErroBoot(apiErro.mensagem);
        }
      })
      .finally(() => !cancelado && setIsLoading(false));

    return () => {
      cancelado = true;
    };
  }, [tentativaBoot, aplicarUsuario]);

  const login = useCallback(
    async (email: string, senha: string) => {
      const resultado = await authService.login(email, senha);
      if (resultado.tipo === "entrou") aplicarUsuario(resultado.usuario);
      return resultado;
    },
    [aplicarUsuario],
  );

  const loginComCodigo = useCallback(
    async (codigo: string) => {
      const logado = await authService.loginComCodigo(codigo);
      aplicarUsuario(logado);
      return logado;
    },
    [aplicarUsuario],
  );

  const cadastrar = useCallback(
    async (dados: DadosCadastro) => {
      const novo = await authService.cadastrar(dados);
      aplicarUsuario(novo);
      return novo;
    },
    [aplicarUsuario],
  );

  const logout = useCallback(async () => {
    try {
      await authService.logout();
    } finally {
      aplicarUsuario(null);
      queryClient.clear();
    }
  }, [aplicarUsuario]);

  const refreshUsuario = useCallback(async () => {
    aplicarUsuario(await authService.me());
  }, [aplicarUsuario]);

  const valor = useMemo<AuthContextValor>(
    () => ({
      usuario,
      snapshot,
      conta: usuario?.conta ?? null,
      permissoes: usuario?.conta.permissoes ?? [],
      papel: usuario?.conta.papel ?? null,
      isAuthenticated: usuario !== null,
      precisaConfigurarDuasEtapas: usuario !== null && usuario.duasEtapas.obrigatoria && !usuario.duasEtapas.ativa,
      isLoading,
      erroBoot,
      tentarNovamenteBoot: () => setTentativaBoot((n) => n + 1),
      login,
      loginComCodigo,
      cadastrar,
      entrarComUsuario: aplicarUsuario,
      logout,
      refreshUsuario,
    }),
    [usuario, snapshot, isLoading, erroBoot, login, loginComCodigo, cadastrar, aplicarUsuario, logout, refreshUsuario],
  );

  return <AuthContext.Provider value={valor}>{children}</AuthContext.Provider>;
}

// eslint-disable-next-line react-refresh/only-export-components
export function useAuth(): AuthContextValor {
  const contexto = useContext(AuthContext);
  if (!contexto) {
    throw new Error("useAuth deve ser usado dentro de AuthProvider");
  }
  return contexto;
}
