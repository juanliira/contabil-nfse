import type { FiltrosAuditoria } from "@/services/auditoriaService";
import type { FiltrosEmpresas } from "@/services/empresaService";
import type { FiltrosUsuarios } from "@/services/usuarioService";

/**
 * Fábrica única de query keys. Regra: nenhum `useQuery`/`invalidateQueries`
 * monta array à mão. `contaId` é sempre o primeiro parâmetro; filtros que
 * mudam o resultado entram no objeto `filtros`.
 */
export const queryKeys = {
  auth: {
    me: () => ["auth", "me"] as const,
  },
  conta: {
    todos: (contaId: string) => ["conta", contaId] as const,
    detalhe: (contaId: string) => ["conta", contaId, "detalhe"] as const,
  },
  usuarios: {
    todos: (contaId: string) => ["conta", contaId, "usuarios"] as const,
    lista: (contaId: string, filtros: FiltrosUsuarios) => ["conta", contaId, "usuarios", "lista", filtros] as const,
  },
  auditoria: (contaId: string, filtros: FiltrosAuditoria) => ["conta", contaId, "auditoria", filtros] as const,
  empresas: {
    todos: (contaId: string) => ["conta", contaId, "empresas"] as const,
    lista: (contaId: string, filtros: FiltrosEmpresas) => ["conta", contaId, "empresas", "lista", filtros] as const,
    detalhe: (contaId: string, id: number) => ["conta", contaId, "empresas", "detalhe", id] as const,
    atividades: (contaId: string, id: number) => ["conta", contaId, "empresas", "detalhe", id, "atividades"] as const,
    textos: (contaId: string, id: number) => ["conta", contaId, "empresas", "detalhe", id, "textos"] as const,
  },
};
