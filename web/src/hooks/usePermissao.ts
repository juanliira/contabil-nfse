import { useMemo } from "react";

import { useAuth } from "@/contexts/AuthContext";
import type { Papel, Permissao } from "@/types";

export interface UsePermissaoResultado {
  can: (permissao: Permissao) => boolean;
  /** Todas as permissões? Lista vazia → `true`. */
  canAll: (permissoes: Permissao[]) => boolean;
  /** Alguma das permissões? Lista vazia → `false`. */
  canAny: (permissoes: Permissao[]) => boolean;
  /** Papel na conta. Só para exibição. */
  papel: Papel | null;
}

/**
 * Único ponto de leitura de permissões do front. Sem usuário resolvido, tudo é
 * `false`: ausência de contexto nunca libera nada.
 */
export function usePermissao(): UsePermissaoResultado {
  const { permissoes, papel } = useAuth();

  return useMemo(() => {
    const conjunto = new Set<string>(permissoes);
    const can = (permissao: Permissao) => conjunto.has(permissao);

    return {
      can,
      canAll: (lista: Permissao[]) => lista.every(can),
      canAny: (lista: Permissao[]) => lista.some(can),
      papel,
    };
  }, [permissoes, papel]);
}
