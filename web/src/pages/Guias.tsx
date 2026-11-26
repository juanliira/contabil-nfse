import { useState } from "react";
import { useSearchParams } from "react-router-dom";
import { useQuery } from "@tanstack/react-query";
import { Plus, Receipt } from "lucide-react";

import { ListaGuias } from "@/components/guias/ListaGuias";
import { NovaGuiaDialog } from "@/components/guias/NovaGuiaDialog";
import { MainLayout } from "@/components/layout/MainLayout";
import { PageHeader } from "@/components/layout/PageHeader";
import { itemDaPagina } from "@/components/layout/navegacao";
import { EstadoErro } from "@/components/shared/EstadoErro";
import { Button } from "@/components/ui/button";
import { EmptyState } from "@/components/ui/empty-state";
import { Loading } from "@/components/ui/loading";
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from "@/components/ui/select";
import { useAuth } from "@/contexts/AuthContext";
import { useEmpresaAtual } from "@/contexts/EmpresaAtualContext";
import { usePermissao } from "@/hooks/usePermissao";
import { queryKeys } from "@/lib/queryKeys";
import { guiaService, type FiltrosGuias } from "@/services/guiaService";
import type { SituacaoGuia } from "@/types";

/** T14: guias da empresa em foco (cliente) ou de todas as empresas (escritório), filtros na URL. */
export default function Guias() {
  const { conta, usuario } = useAuth();
  const contaId = conta?.externalId ?? "";
  const { can } = usePermissao();
  const { empresas, empresaAtual } = useEmpresaAtual();
  const [params, setParams] = useSearchParams();
  const [nova, setNova] = useState(false);
  const ehCliente = usuario?.tipo === "cliente";

  const filtros: FiltrosGuias = {
    empresaId: ehCliente ? empresaAtual?.id : Number(params.get("empresa")) || undefined,
    situacao: (params.get("situacao") as SituacaoGuia | null) ?? undefined,
  };

  const lista = useQuery({
    queryKey: queryKeys.guias.lista(contaId, filtros),
    queryFn: () => guiaService.listar(contaId, filtros),
    enabled: contaId !== "" && (!ehCliente || empresaAtual !== null),
  });

  const mudar = (chave: string, valor?: string) => {
    const novos = new URLSearchParams(params);
    if (valor) novos.set(chave, valor);
    else novos.delete(chave);
    setParams(novos, { replace: true });
  };

  return (
    <MainLayout>
      <PageHeader
        eyebrow={ehCliente ? empresaAtual?.nomeExibicao : "Todas as empresas"}
        title={itemDaPagina("/guias", usuario?.tipo)?.nome ?? "Guias"}
        subtitle={ehCliente ? "Acompanhe as guias enviadas pelo escritório e a situação dos pagamentos." : "Guias enviadas às empresas e o que está em aberto."}
        actions={
          can("guias.gerenciar") && (
            <Button className="gap-2" onClick={() => setNova(true)}>
              <Plus className="h-4 w-4" aria-hidden="true" />
              Nova guia
            </Button>
          )
        }
      />

      <div className="mb-5 flex flex-wrap gap-3">
        {!ehCliente && (
          <Select value={params.get("empresa") ?? "todas"} onValueChange={(v) => mudar("empresa", v === "todas" ? undefined : v)}>
            <SelectTrigger className="h-10 w-64 bg-card" aria-label="Empresa">
              <SelectValue />
            </SelectTrigger>
            <SelectContent>
              <SelectItem value="todas">Todas as empresas</SelectItem>
              {empresas.map((e) => (
                <SelectItem key={e.id} value={String(e.id)}>
                  {e.nomeExibicao}
                </SelectItem>
              ))}
            </SelectContent>
          </Select>
        )}
        <Select value={params.get("situacao") ?? "todas"} onValueChange={(v) => mudar("situacao", v === "todas" ? undefined : v)}>
          <SelectTrigger className="h-10 w-48 bg-card" aria-label="Situação">
            <SelectValue />
          </SelectTrigger>
          <SelectContent>
            <SelectItem value="todas">Todas as situações</SelectItem>
            <SelectItem value="atrasada">Atrasadas</SelectItem>
            <SelectItem value="a_vencer">A vencer</SelectItem>
            <SelectItem value="paga">Pagas</SelectItem>
          </SelectContent>
        </Select>
      </div>

      {lista.isLoading && <Loading className="py-12" />}
      {lista.isError && <EstadoErro erro={lista.error} onTentarNovamente={() => void lista.refetch()} />}
      {lista.data && lista.data.length === 0 && (
        <EmptyState
          icon={Receipt}
          title={filtros.situacao ? "Nenhuma guia nessa situação" : "Nenhuma guia ainda"}
          description={can("guias.gerenciar") ? "Envie o DAS do mês: o cliente vê no painel e marca como paga." : "Quando o escritório enviar uma guia, ela aparece aqui."}
        />
      )}
      {lista.data && lista.data.length > 0 && <ListaGuias contaId={contaId} guias={lista.data} mostrarEmpresa={!ehCliente} />}

      {nova && <NovaGuiaDialog contaId={contaId} empresas={empresas} empresaId={filtros.empresaId} onFechar={() => setNova(false)} />}
    </MainLayout>
  );
}
