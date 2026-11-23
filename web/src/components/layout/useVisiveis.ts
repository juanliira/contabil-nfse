import type { ItemNavegacao } from "@/components/layout/navegacao";
import { atendeExigencia, permissaoDaRota } from "@/config/permissoesRotas";
import { useAuth } from "@/contexts/AuthContext";
import { usePermissao } from "@/hooks/usePermissao";

/** Itens que a pessoa pode abrir: permissão da rota e o lado (escritório ou cliente). */
export function useVisiveis(itens: ItemNavegacao[]): ItemNavegacao[] {
  const { can } = usePermissao();
  const { usuario } = useAuth();
  return itens.filter((item) => atendeExigencia(permissaoDaRota(item.href), can) && (!item.so || item.so === usuario?.tipo));
}
