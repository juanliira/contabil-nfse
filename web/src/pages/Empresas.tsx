import { useEffect, useState } from "react";
import { Link, Navigate, useNavigate, useSearchParams } from "react-router-dom";
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { Building2, Plus, Search } from "lucide-react";

import { EmpresaForm } from "@/components/empresas/EmpresaForm";
import { RequisitosEmpresa } from "@/components/empresas/RequisitosEmpresa";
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
import { useEmpresaAtual } from "@/contexts/EmpresaAtualContext";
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
  const [params, setParams] = useSearchParams();
  // A busca da barra superior chega por `?busca=`; a digitada aqui fica só na tela.
  const buscaUrl = params.get("busca") ?? "";
  const [busca, setBusca] = useState(buscaUrl);
  useEffect(() => setBusca(buscaUrl), [buscaUrl]);
  // `?nova=1`: o atalho "Nova empresa" do painel abre o cadastro direto.
  const [nova, setNovaEstado] = useState(params.get("nova") === "1");
  const setNova = (aberto: boolean) => {
    setNovaEstado(aberto);
    if (!aberto && params.has("nova")) setParams({}, { replace: true });
  };
  const { empresaAtual } = useEmpresaAtual();
  const buscaAtrasada = useDebounce(busca.trim(), 300);
  const ehCliente = usuario?.tipo === "cliente";

  const filtros = { busca: buscaAtrasada || undefined, perPage: 100 };
  const lista = useQuery({
    queryKey: queryKeys.empresas.lista(contaId, filtros),
    queryFn: () => empresaService.listar(contaId, filtros),
    enabled: contaId !== "",
  });

  // "Minha empresa": o cliente vai direto para a empresa em foco (trocada pelo seletor do topo).
  if (ehCliente && empresaAtual) {
    return <Navigate to={`/empresas/${empresaAtual.id}`} replace />;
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
        <ul className="grid gap-4 md:grid-cols-2 xl:grid-cols-3" aria-label="Empresas">
          {lista.data.payload.map((e) => (
            <li key={e.id}>
              <Link
                to={`/empresas/${e.id}`}
                className="group flex h-full flex-col rounded-2xl border bg-card p-5 shadow-folha transition-[border-color,transform] hover:-translate-y-0.5 hover:border-primary/35 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring motion-reduce:hover:translate-y-0"
              >
                <span className="font-titulo text-[18px] font-bold leading-tight tracking-tight text-foreground">{e.nomeExibicao}</span>
                <span className="ident mt-1 text-muted-foreground">{formatarCnpj(e.cnpj)}</span>
                {e.municipioNome && (
                  <span className="mt-0.5 text-[13px] text-muted-foreground">
                    {e.municipioNome}
                    {e.uf ? `/${e.uf}` : ""}
                  </span>
                )}
                <span className="mt-5 flex items-center justify-between gap-3 border-t border-dashed pt-4">
                  <SituacaoEmpresa empresa={e} />
                  <RequisitosEmpresa empresa={e} compacto />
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
