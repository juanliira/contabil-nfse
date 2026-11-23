import type { ReactNode } from "react";
import { Navigate, useLocation } from "react-router-dom";
import { RotateCcw } from "lucide-react";

import { Button } from "@/components/ui/button";
import { Loading } from "@/components/ui/loading";
import { useAuth } from "@/contexts/AuthContext";
import { usePermissao } from "@/hooks/usePermissao";
import { atendeExigencia, type ExigenciaRota } from "@/config/permissoesRotas";

interface ProtectedRouteProps {
  children: ReactNode;
  /** Permissão de entrada. `null`/ausente = qualquer autenticado; lista = alguma delas. */
  permissao?: ExigenciaRota;
  /** Rotas que funcionam com e-mail ainda não verificado (a própria tela de verificação). */
  permitirEmailNaoVerificado?: boolean;
  /** Rotas que funcionam antes de ativar as duas etapas obrigatórias (a tela de segurança). */
  permitirSemDuasEtapas?: boolean;
}

/**
 * Ordem das checagens: boot → erro de boot → login → e-mail verificado →
 * duas etapas (escritório) → permissão. Falha de permissão vai para
 * `/acesso-negado`, não para o 404. A API barra do mesmo jeito; aqui é só UX.
 */
export function ProtectedRoute({
  children,
  permissao = null,
  permitirEmailNaoVerificado = false,
  permitirSemDuasEtapas = false,
}: ProtectedRouteProps) {
  const { isAuthenticated, isLoading, erroBoot, tentarNovamenteBoot, usuario, precisaConfigurarDuasEtapas } = useAuth();
  const { can } = usePermissao();
  const localizacao = useLocation();

  if (isLoading) {
    return (
      <div className="flex min-h-screen items-center justify-center">
        <Loading text="Carregando…" />
      </div>
    );
  }

  if (erroBoot) {
    return (
      <div className="flex min-h-screen flex-col items-center justify-center gap-4 px-6 text-center">
        <p className="max-w-sm text-sm text-muted-foreground">{erroBoot}</p>
        <Button variant="outline" onClick={tentarNovamenteBoot} className="gap-2">
          <RotateCcw className="h-4 w-4" aria-hidden="true" />
          Tentar novamente
        </Button>
      </div>
    );
  }

  if (!isAuthenticated || !usuario) {
    return <Navigate to="/login" replace state={{ de: localizacao.pathname }} />;
  }

  if (!usuario.emailVerificado && !permitirEmailNaoVerificado) {
    return <Navigate to="/verificar-email" replace />;
  }

  if (precisaConfigurarDuasEtapas && !permitirSemDuasEtapas) {
    return <Navigate to="/seguranca" replace />;
  }

  if (!atendeExigencia(permissao, can)) {
    return <Navigate to="/acesso-negado" replace />;
  }

  return <>{children}</>;
}
