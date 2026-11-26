import { useQuery } from "@tanstack/react-query";

import type { ItemNavegacao } from "@/components/layout/navegacao";
import { useAuth } from "@/contexts/AuthContext";
import { useEmpresaAtual } from "@/contexts/EmpresaAtualContext";
import { usePermissao } from "@/hooks/usePermissao";
import { queryKeys } from "@/lib/queryKeys";
import { guiaService } from "@/services/guiaService";

export interface Contador {
  valor: number;
  rotulo: string;
  /** Pendência para resolver (laranja) ou só informação. */
  tom: "alerta" | "neutro";
}

const plural = (n: number, um: string, varios: string) => `${n} ${n === 1 ? um : varios}`;

/**
 * Contadores do menu (D19), só com dado real. As guias atrasadas usam a mesma
 * consulta do painel do escritório (mesma chave, um pedido só).
 */
export function useContadoresMenu(): Partial<Record<ItemNavegacao["href"], Contador>> {
  const { precisaConfigurarDuasEtapas, conta } = useAuth();
  const { can } = usePermissao();
  const { empresas } = useEmpresaAtual();
  const contaId = conta?.externalId ?? "";
  const filtros = { situacao: "atrasada" as const };
  const atrasadas = useQuery({
    queryKey: queryKeys.guias.lista(contaId, filtros),
    queryFn: () => guiaService.listar(contaId, filtros),
    enabled: contaId !== "" && can("guias.ver") && !precisaConfigurarDuasEtapas,
  });

  const contadores: Partial<Record<ItemNavegacao["href"], Contador>> = {};
  if (precisaConfigurarDuasEtapas) {
    contadores["/seguranca"] = { valor: 1, rotulo: "Ative a verificação em duas etapas", tom: "alerta" };
  }
  const guias = atrasadas.data?.length ?? 0;
  if (guias > 0) contadores["/guias"] = { valor: guias, rotulo: plural(guias, "guia atrasada", "guias atrasadas"), tom: "alerta" };
  const ativas = empresas.filter((e) => e.ativa);
  const comPendencia = ativas.filter((e) => e.pendencias.length > 0).length;
  if (ativas.length > 0) {
    contadores["/empresas"] = comPendencia > 0
      ? { valor: comPendencia, rotulo: plural(comPendencia, "empresa com pendência", "empresas com pendência"), tom: "alerta" }
      : { valor: ativas.length, rotulo: plural(ativas.length, "empresa ativa", "empresas ativas"), tom: "neutro" };
  }
  return contadores;
}
