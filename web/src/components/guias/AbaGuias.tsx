import { useState } from "react";
import { useQuery } from "@tanstack/react-query";
import { Plus, Receipt } from "lucide-react";

import { ListaGuias } from "@/components/guias/ListaGuias";
import { NovaGuiaDialog } from "@/components/guias/NovaGuiaDialog";
import { EstadoErro } from "@/components/shared/EstadoErro";
import { Button } from "@/components/ui/button";
import { EmptyState } from "@/components/ui/empty-state";
import { Loading } from "@/components/ui/loading";
import { usePermissao } from "@/hooks/usePermissao";
import { queryKeys } from "@/lib/queryKeys";
import { guiaService } from "@/services/guiaService";

/** Aba Guias da empresa (T3). */
export function AbaGuias({ contaId, empresaId }: { contaId: string; empresaId: number }) {
  const { can } = usePermissao();
  const [nova, setNova] = useState(false);
  const filtros = { empresaId };
  const lista = useQuery({ queryKey: queryKeys.guias.lista(contaId, filtros), queryFn: () => guiaService.listar(contaId, filtros) });

  if (lista.isLoading) return <Loading className="py-10" />;
  if (lista.isError) return <EstadoErro erro={lista.error} onTentarNovamente={() => void lista.refetch()} />;

  return (
    <div className="space-y-4">
      {can("guias.gerenciar") && (
        <Button className="gap-2" onClick={() => setNova(true)}>
          <Plus className="h-4 w-4" aria-hidden="true" />
          Nova guia
        </Button>
      )}
      {lista.data?.length === 0 ? (
        <EmptyState icon={Receipt} title="Nenhuma guia" description="As guias enviadas a esta empresa aparecem aqui." />
      ) : (
        <ListaGuias contaId={contaId} guias={lista.data ?? []} empresaId={empresaId} />
      )}
      {nova && <NovaGuiaDialog contaId={contaId} empresaId={empresaId} empresas={[]} onFechar={() => setNova(false)} />}
    </div>
  );
}
