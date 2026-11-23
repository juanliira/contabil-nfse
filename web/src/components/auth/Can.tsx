import { ReactNode } from "react";

import { usePermissao } from "@/hooks/usePermissao";
import type { Permissao } from "@/types";

interface CanProps {
  children: ReactNode;
  /** Exige esta permissão. `null`/ausente = sem critério (igual ao `ProtectedRoute`). */
  permissao?: Permissao | null;
  /** Exige **todas** estas permissões. */
  todas?: Permissao[];
  /** Exige **alguma** destas permissões. */
  alguma?: Permissao[];
  /** O que renderizar quando falha. Default: nada. */
  fallback?: ReactNode;
}

/**
 * Renderiza os filhos apenas quando o usuário tem a permissão exigida.
 *
 * O padrão do produto é **esconder, não desabilitar**: quando falha, não há
 * wrapper, nem `disabled`, nem tooltip — só o `fallback` (por padrão, nada).
 *
 * ```tsx
 * <Can permissao="usuarios.convidar">
 *   <Button onClick={abrirDialog}>Convidar</Button>
 * </Can>
 * ```
 *
 * Critérios combinam com **E** quando mais de um é passado. Sem nenhum
 * critério, não há o que checar e os filhos renderizam.
 *
 * Sem usuário no contexto, `usePermissao` devolve tudo `false`: nada
 * protegido aparece.
 */
export const Can = ({
  children,
  permissao,
  todas,
  alguma,
  fallback = null,
}: CanProps) => {
  const { can, canAll, canAny } = usePermissao();

  const autorizado =
    (permissao == null || can(permissao)) &&
    (todas === undefined || canAll(todas)) &&
    (alguma === undefined || canAny(alguma));

  return <>{autorizado ? children : fallback}</>;
};
