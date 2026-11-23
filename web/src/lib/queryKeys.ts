import type { FiltrosAuditoria } from "@/services/auditoriaService";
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
};
