import { createContext, useCallback, useContext, useMemo, useState, type ReactNode } from "react";
import { useQuery } from "@tanstack/react-query";

import { useAuth } from "@/contexts/AuthContext";
import { usePermissao } from "@/hooks/usePermissao";
import { queryKeys } from "@/lib/queryKeys";
import { empresaService } from "@/services/empresaService";
import type { EmpresaLista } from "@/types";

/** Só a escolha de tela (qual empresa o cliente está vendo). Nunca autoriza nada: a API recorta. */
const CHAVE_ESCOLHA = "contabil-empresa-atual";

interface EmpresaAtualValor {
  /** Empresas que a pessoa vê (recorte da API). */
  empresas: EmpresaLista[];
  /** Para o cliente: a empresa em foco no portal. Para o escritório: sempre null. */
  empresaAtual: EmpresaLista | null;
  escolher: (id: number) => void;
  carregando: boolean;
  erro: unknown;
  tentarNovamente: () => void;
}

const EmpresaAtualContext = createContext<EmpresaAtualValor | undefined>(undefined);

function lerEscolha(): number | null {
  try {
    const valor = Number(localStorage.getItem(CHAVE_ESCOLHA));
    return Number.isInteger(valor) && valor > 0 ? valor : null;
  } catch {
    return null;
  }
}

/**
 * Empresa em foco para o cliente (seletor no topo, como num internet banking com
 * várias contas). O escritório trabalha com todas e não usa a seleção.
 */
export function EmpresaAtualProvider({ children }: { children: ReactNode }) {
  const { conta, usuario, isAuthenticated, precisaConfigurarDuasEtapas } = useAuth();
  const { can } = usePermissao();
  const contaId = conta?.externalId ?? "";
  const [escolhida, setEscolhida] = useState<number | null>(lerEscolha);
  const filtros = { perPage: 100 };

  const lista = useQuery({
    queryKey: queryKeys.empresas.lista(contaId, filtros),
    queryFn: () => empresaService.listar(contaId, filtros),
    enabled: isAuthenticated && contaId !== "" && can("empresas.ver") && !precisaConfigurarDuasEtapas,
  });

  const escolher = useCallback((id: number) => {
    setEscolhida(id);
    try {
      localStorage.setItem(CHAVE_ESCOLHA, String(id));
    } catch {
      // Sem storage: a escolha vale só nesta aba.
    }
  }, []);

  const valor = useMemo<EmpresaAtualValor>(() => {
    const empresas = lista.data?.payload ?? [];
    const ehCliente = usuario?.tipo === "cliente";
    // Escolha antiga que não está mais na lista (vínculo removido): cai na primeira.
    const empresaAtual = ehCliente ? (empresas.find((e) => e.id === escolhida) ?? empresas[0] ?? null) : null;

    return {
      empresas,
      empresaAtual,
      escolher,
      carregando: lista.isLoading,
      erro: lista.error,
      tentarNovamente: () => void lista.refetch(),
    };
  }, [lista, usuario?.tipo, escolhida, escolher]);

  return <EmpresaAtualContext.Provider value={valor}>{children}</EmpresaAtualContext.Provider>;
}

// eslint-disable-next-line react-refresh/only-export-components
export function useEmpresaAtual(): EmpresaAtualValor {
  const contexto = useContext(EmpresaAtualContext);
  if (!contexto) {
    throw new Error("useEmpresaAtual deve ser usado dentro de EmpresaAtualProvider");
  }
  return contexto;
}
