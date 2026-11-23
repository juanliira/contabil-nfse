import { useParams, useSearchParams } from "react-router-dom";
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { AlertTriangle } from "lucide-react";

import { AbaAtividades } from "@/components/empresas/AbaAtividades";
import { AbaCertificado } from "@/components/empresas/AbaCertificado";
import { AbaClientes } from "@/components/empresas/AbaClientes";
import { AbaTextos } from "@/components/empresas/AbaTextos";
import { EmpresaForm } from "@/components/empresas/EmpresaForm";
import { SituacaoEmpresa } from "@/components/empresas/SituacaoEmpresa";
import { MainLayout } from "@/components/layout/MainLayout";
import { PageHeader } from "@/components/layout/PageHeader";
import { EstadoErro } from "@/components/shared/EstadoErro";
import { Button } from "@/components/ui/button";
import { Loading } from "@/components/ui/loading";
import { Tabs, TabsContent, TabsList, TabsTrigger } from "@/components/ui/tabs";
import { useAuth } from "@/contexts/AuthContext";
import { useToast } from "@/hooks/use-toast";
import { useErroApi } from "@/hooks/useErroApi";
import { usePermissao } from "@/hooks/usePermissao";
import { queryKeys } from "@/lib/queryKeys";
import { formatarCnpj } from "@/lib/validations";
import { empresaService, type DadosEmpresa } from "@/services/empresaService";

type Aba = "dados" | "atividades" | "textos" | "certificado" | "clientes";
const ABAS: Aba[] = ["dados", "atividades", "textos", "certificado", "clientes"];

/** Página da empresa com a configuração fiscal (ESPECIFICACAO T3 e T15). */
export default function EmpresaDetalhe() {
  const { id } = useParams();
  const empresaId = Number(id);
  const { conta } = useAuth();
  const contaId = conta?.externalId ?? "";
  const { can } = usePermissao();
  const [params, setParams] = useSearchParams();
  const gerencia = can("empresas.gerenciar");
  const queryClient = useQueryClient();
  const mostrarErro = useErroApi();
  const { toast } = useToast();

  const visiveis = ABAS.filter((a) => a !== "clientes" || gerencia);
  const pedida = params.get("aba") as Aba | null;
  // O cliente abre direto no certificado, que é o que ele resolve sozinho.
  const aba: Aba = pedida && visiveis.includes(pedida) ? pedida : gerencia ? "dados" : "certificado";

  const empresa = useQuery({
    queryKey: queryKeys.empresas.detalhe(contaId, empresaId),
    queryFn: () => empresaService.buscar(contaId, empresaId),
    enabled: contaId !== "" && Number.isInteger(empresaId),
  });

  const aposSalvar = async (mensagem: string) => {
    await queryClient.invalidateQueries({ queryKey: queryKeys.empresas.todos(contaId) });
    toast({ title: mensagem });
  };

  const salvar = useMutation({
    mutationFn: (dados: DadosEmpresa) => empresaService.atualizar(contaId, empresaId, dados),
    onSuccess: () => aposSalvar("Empresa atualizada"),
    onError: (e) => mostrarErro(e, { titulo: "Erro ao salvar" }),
  });

  const ativa = useMutation({
    mutationFn: (valor: boolean) => empresaService.definirAtiva(contaId, empresaId, valor),
    onSuccess: (e) => aposSalvar(e.ativa ? "Empresa reativada" : "Empresa desativada"),
    onError: (e) => mostrarErro(e, { titulo: "Erro ao alterar" }),
  });

  if (empresa.isLoading) {
    return (
      <MainLayout>
        <Loading className="py-16" />
      </MainLayout>
    );
  }

  if (empresa.isError || !empresa.data) {
    return (
      <MainLayout>
        <EstadoErro erro={empresa.error} titulo404="Empresa não encontrada" onTentarNovamente={() => void empresa.refetch()} />
      </MainLayout>
    );
  }

  const e = empresa.data;

  return (
    <MainLayout>
      <PageHeader
        title={e.nomeExibicao}
        subtitle={`${formatarCnpj(e.cnpj)}${e.nomeFantasia ? ` · ${e.razaoSocial}` : ""}`}
        actions={
          <>
            <SituacaoEmpresa empresa={e} />
            {gerencia && (
              <Button variant="outline" size="sm" onClick={() => ativa.mutate(!e.ativa)} disabled={ativa.isPending}>
                {e.ativa ? "Desativar" : "Reativar"}
              </Button>
            )}
          </>
        }
      />

      {e.pendencias.length > 0 && (
        <section aria-label="Pendências para emitir" className="mb-6 rounded-xl border border-warning/30 bg-warning/5 p-4">
          <p className="flex items-center gap-2 text-[14px] font-semibold">
            <AlertTriangle className="h-4 w-4 text-warning-texto" aria-hidden="true" />
            Falta pouco para esta empresa emitir notas
          </p>
          <ul className="mt-2 list-disc space-y-0.5 pl-6 text-[14px] text-muted-foreground">
            {e.pendencias.map((p) => (
              <li key={p.codigo}>{p.mensagem}</li>
            ))}
          </ul>
        </section>
      )}

      <Tabs value={aba} onValueChange={(v) => setParams({ aba: v }, { replace: true })}>
        <TabsList className="mb-5 flex h-auto flex-wrap justify-start">
          <TabsTrigger value="dados">Dados</TabsTrigger>
          <TabsTrigger value="atividades">Atividades</TabsTrigger>
          <TabsTrigger value="textos">Textos</TabsTrigger>
          <TabsTrigger value="certificado">Certificado</TabsTrigger>
          {gerencia && <TabsTrigger value="clientes">Clientes</TabsTrigger>}
        </TabsList>

        <TabsContent value="dados">
          <div className="rounded-xl border bg-card p-5">
            <EmpresaForm
              key={e.id}
              contaId={contaId}
              inicial={e}
              somenteLeitura={!gerencia}
              salvando={salvar.isPending}
              onSalvar={gerencia ? (d) => salvar.mutate(d) : undefined}
            />
          </div>
        </TabsContent>
        <TabsContent value="atividades">
          <AbaAtividades contaId={contaId} empresaId={e.id} podeEditar={gerencia} />
        </TabsContent>
        <TabsContent value="textos">
          <AbaTextos contaId={contaId} empresaId={e.id} podeEditar={can("textos.gerenciar")} />
        </TabsContent>
        <TabsContent value="certificado">
          <AbaCertificado contaId={contaId} empresa={e} podeEnviar={can("certificado.gerenciar")} podeRevelar={can("certificado.revelar")} />
        </TabsContent>
        {gerencia && (
          <TabsContent value="clientes">
            <AbaClientes contaId={contaId} empresa={e} />
          </TabsContent>
        )}
      </Tabs>
    </MainLayout>
  );
}
