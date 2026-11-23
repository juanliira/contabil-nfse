import { useState } from "react";
import { Link, Navigate, useNavigate } from "react-router-dom";
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { Building2, Plus, Search } from "lucide-react";

import { EmpresaForm } from "@/components/empresas/EmpresaForm";
import { SituacaoEmpresa } from "@/components/empresas/SituacaoEmpresa";
import { MainLayout } from "@/components/layout/MainLayout";
import { PageHeader } from "@/components/layout/PageHeader";
import { EstadoErro } from "@/components/shared/EstadoErro";
import { Button } from "@/components/ui/button";
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle } from "@/components/ui/dialog";
import { EmptyState } from "@/components/ui/empty-state";
import { Input } from "@/components/ui/input";
import { Loading } from "@/components/ui/loading";
import { useAuth } from "@/contexts/AuthContext";
import { useDebounce } from "@/hooks/useDebounce";
import { useToast } from "@/hooks/use-toast";
import { useErroApi } from "@/hooks/useErroApi";
import { usePermissao } from "@/hooks/usePermissao";
import { queryKeys } from "@/lib/queryKeys";
import { formatarCnpj } from "@/lib/validations";
import { empresaService, type DadosEmpresa } from "@/services/empresaService";

/**
 * Escritório: todas as empresas da conta. Cliente: só as dele (recorte da API);
 * com uma só, vai direto para ela ("Minha empresa").
 */
export default function Empresas() {
  const { conta, usuario } = useAuth();
  const contaId = conta?.externalId ?? "";
  const { can } = usePermissao();
  const [busca, setBusca] = useState("");
  const [nova, setNova] = useState(false);
  const buscaAtrasada = useDebounce(busca.trim(), 300);
  const ehCliente = usuario?.tipo === "cliente";

  const filtros = { busca: buscaAtrasada || undefined, perPage: 100 };
  const lista = useQuery({
    queryKey: queryKeys.empresas.lista(contaId, filtros),
    queryFn: () => empresaService.listar(contaId, filtros),
    enabled: contaId !== "",
  });

  if (ehCliente && lista.data?.payload.length === 1 && !buscaAtrasada) {
    return <Navigate to={`/empresas/${lista.data.payload[0].id}`} replace />;
  }

  return (
    <MainLayout>
      <PageHeader
        title={ehCliente ? "Minhas empresas" : "Empresas"}
        subtitle={ehCliente ? "Empresas que você acessa." : "Empresas atendidas pelo escritório e o que falta para cada uma emitir nota."}
        actions={
          can("empresas.gerenciar") && (
            <Button onClick={() => setNova(true)} className="gap-2">
              <Plus className="h-4 w-4" aria-hidden="true" />
              Nova empresa
            </Button>
          )
        }
      />

      <div className="relative mb-4 max-w-sm">
        <Search className="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
        <Input placeholder="Buscar por nome ou CNPJ" value={busca} onChange={(e) => setBusca(e.target.value)} className="h-10 bg-card pl-9" aria-label="Buscar empresas" />
      </div>

      {lista.isLoading && <Loading className="py-12" />}
      {lista.isError && <EstadoErro erro={lista.error} onTentarNovamente={() => void lista.refetch()} />}
      {lista.data && lista.data.payload.length === 0 && (
        <EmptyState
          icon={Building2}
          title={buscaAtrasada ? "Nenhuma empresa encontrada" : ehCliente ? "Nenhuma empresa ainda" : "Nenhuma empresa cadastrada"}
          description={ehCliente ? "O escritório ainda não liberou o acesso à sua empresa." : "Cadastre a primeira empresa pelo CNPJ."}
        />
      )}
      {lista.data && lista.data.payload.length > 0 && (
        <ul className="grid gap-3 md:grid-cols-2" aria-label="Empresas">
          {lista.data.payload.map((e) => (
            <li key={e.id}>
              <Link
                to={`/empresas/${e.id}`}
                className="flex h-full flex-col gap-2 rounded-xl border bg-card p-4 shadow-suave transition-colors hover:bg-muted/40 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
              >
                <span className="font-semibold text-foreground">{e.nomeExibicao}</span>
                <span className="num text-[13px] text-muted-foreground">
                  {formatarCnpj(e.cnpj)}
                  {e.municipioNome && ` · ${e.municipioNome}${e.uf ? `/${e.uf}` : ""}`}
                </span>
                <span>
                  <SituacaoEmpresa empresa={e} />
                </span>
              </Link>
            </li>
          ))}
        </ul>
      )}

      {contaId && nova && <NovaEmpresaDialog contaId={contaId} onFechar={() => setNova(false)} />}
    </MainLayout>
  );
}

function NovaEmpresaDialog({ contaId, onFechar }: { contaId: string; onFechar: () => void }) {
  const navigate = useNavigate();
  const queryClient = useQueryClient();
  const mostrarErro = useErroApi();
  const { toast } = useToast();

  const criar = useMutation({
    mutationFn: (dados: DadosEmpresa) => empresaService.criar(contaId, dados),
    onSuccess: async (empresa) => {
      await queryClient.invalidateQueries({ queryKey: queryKeys.empresas.todos(contaId) });
      toast({ title: "Empresa cadastrada", description: "Agora cadastre a atividade e o certificado." });
      navigate(`/empresas/${empresa.id}?aba=atividades`);
    },
    onError: (e) => mostrarErro(e, { titulo: "Erro ao cadastrar" }),
  });

  return (
    <Dialog open onOpenChange={(aberto) => !aberto && onFechar()}>
      <DialogContent className="max-h-[90vh] overflow-y-auto sm:max-w-2xl">
        <DialogHeader>
          <DialogTitle>Nova empresa</DialogTitle>
          <DialogDescription>Digite o CNPJ e use Buscar para preencher com os dados da Receita.</DialogDescription>
        </DialogHeader>
        <EmpresaForm contaId={contaId} comConsultaCnpj salvando={criar.isPending} textoBotao="Cadastrar empresa" onSalvar={(d) => criar.mutate(d)} />
      </DialogContent>
    </Dialog>
  );
}
