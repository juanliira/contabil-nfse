import type { FiltrosAuditoria } from "@/services/auditoriaService";
import type { FiltrosDocumentos } from "@/services/documentoService";
import type { FiltrosEmpresas } from "@/services/empresaService";
import type { FiltrosGuias } from "@/services/guiaService";
import type { FiltrosNotas } from "@/services/notaService";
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
  catalogo: {
    busca: (contaId: string, termo: string) => ["conta", contaId, "catalogo", "busca", termo] as const,
    servico: (contaId: string, codigo: string) => ["conta", contaId, "catalogo", "servico", codigo] as const,
  },
  painel: {
    todasAtividades: (contaId: string) => ["conta", contaId, "painel", "atividadesRecentes"] as const,
    atividadesRecentes: (contaId: string, empresaId?: number) => ["conta", contaId, "painel", "atividadesRecentes", empresaId] as const,
  },
  guias: {
    todos: (contaId: string) => ["conta", contaId, "guias"] as const,
    lista: (contaId: string, filtros: FiltrosGuias) => ["conta", contaId, "guias", "lista", filtros] as const,
  },
  documentos: {
    todos: (contaId: string, empresaId: number) => ["conta", contaId, "documentos", empresaId] as const,
    lista: (contaId: string, empresaId: number, filtros: FiltrosDocumentos) => ["conta", contaId, "documentos", empresaId, filtros] as const,
  },
  notas: {
    todos: (contaId: string) => ["conta", contaId, "notas"] as const,
    lista: (contaId: string, filtros: FiltrosNotas) => ["conta", contaId, "notas", "lista", filtros] as const,
    detalhe: (contaId: string, id: number) => ["conta", contaId, "notas", "detalhe", id] as const,
    estimativa: (contaId: string, empresaId: number, valor: string) => ["conta", contaId, "notas", "estimativa", empresaId, valor] as const,
    cnpjTomador: (contaId: string, empresaId: number, cnpj: string) => ["conta", contaId, "notas", "cnpjTomador", empresaId, cnpj] as const,
    tomadores: (contaId: string, empresaId: number) => ["conta", contaId, "notas", "tomadores", empresaId] as const,
    resumoEmpresa: (contaId: string, empresaId: number) => ["conta", contaId, "notas", "resumo", "empresa", empresaId] as const,
    resumoCarteira: (contaId: string) => ["conta", contaId, "notas", "resumo", "carteira"] as const,
  },
};
