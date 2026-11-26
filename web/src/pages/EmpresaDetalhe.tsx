import { useParams, useSearchParams } from "react-router-dom";
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { AlertTriangle } from "lucide-react";

import { AbaAtividades } from "@/components/empresas/AbaAtividades";
import { AbaCertificado } from "@/components/empresas/AbaCertificado";
import { AbaClientes } from "@/components/empresas/AbaClientes";
import { AbaTextos } from "@/components/empresas/AbaTextos";
import { EmpresaForm } from "@/components/empresas/EmpresaForm";
import { RequisitosEmpresa } from "@/components/empresas/RequisitosEmpresa";
import { Carimbo } from "@/components/shared/Carimbo";
import { MainLayout } from "@/components/layout/MainLayout";
import { EstadoErro } from "@/components/shared/EstadoErro";
import { Button } from "@/components/ui/button";
import { Loading } from "@/components/ui/loading";
import { Tabs, TabsContent, TabsList, TabsTrigger } from "@/components/ui/tabs";
import { AbaDocumentos } from "@/components/documentos/AbaDocumentos";
import { AbaGuias } from "@/components/guias/AbaGuias";
import { useAuth } from "@/contexts/AuthContext";
import { useToast } from "@/hooks/use-toast";
import { useErroApi } from "@/hooks/useErroApi";
import { usePermissao } from "@/hooks/usePermissao";
import { queryKeys } from "@/lib/queryKeys";
import { formatarCnpj } from "@/lib/validations";
import { empresaService, type DadosEmpresa } from "@/services/empresaService";

type Aba = "dados" | "atividades" | "textos" | "certificado" | "guias" | "documentos" | "clientes";
const ABAS: Aba[] = ["dados", "atividades", "textos", "certificado", "guias", "documentos", "clientes"];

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

  const visiveis = ABAS.filter((a) => (a !== "clientes" || gerencia) && (a !== "guias" || can("guias.ver")) && (a !== "documentos" || can("documentos.ver")));
  const pedida = params.get("aba") as Aba | null;
  const aba: Aba = pedida && visiveis.includes(pedida) ? pedida : "dados";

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
      {/* Ficha da empresa: identificação à esquerda, o carimbo do estado à direita. */}
      <section className="mb-8 rounded-2xl border bg-card p-6 shadow-folha lg:p-8">
        <div className="flex flex-col gap-6 sm:flex-row sm:items-start sm:justify-between">
          <div className="min-w-0">
            <p className="rotulo-secao">Empresa · {e.regime === "simples_me_epp" ? "Simples Nacional" : e.regime}</p>
            <h1 className="mt-2 font-titulo text-[28px] font-bold leading-[1.1] tracking-[-0.03em] lg:text-[34px]">{e.nomeExibicao}</h1>
            <p className="mt-2 text-[14px] text-muted-foreground">
              <span className="ident">{formatarCnpj(e.cnpj)}</span>
              {e.nomeFantasia && <> · {e.razaoSocial}</>}
              {e.municipioNome && (
                <>
                  {" "}
                  · {e.municipioNome}
                  {e.uf ? `/${e.uf}` : ""}
                </>
              )}
            </p>
          </div>
          <div className="flex shrink-0 flex-col items-start gap-3 sm:items-end">
            {!e.ativa ? (
              <Carimbo texto="Desativada" tinta="ambar" giro={-5} />
            ) : e.podeEmitir ? (
              <Carimbo texto="Pronta para emitir" tinta="verde" giro={-6} animado />
            ) : (
              <Carimbo texto="Em configuração" tinta="ambar" giro={-6} detalhe={`falta ${e.pendencias.length}`} />
            )}
            {gerencia && (
              <Button variant="ghost" size="sm" className="text-muted-foreground" onClick={() => ativa.mutate(!e.ativa)} disabled={ativa.isPending}>
                {e.ativa ? "Desativar empresa" : "Reativar empresa"}
              </Button>
            )}
          </div>
        </div>

        <div className="mt-7">
          <p className="rotulo-secao mb-3">Requisitos para emitir</p>
          <RequisitosEmpresa empresa={e} />
        </div>

        {e.pendencias.length > 0 && (
          <section aria-label="Pendências para emitir" className="mt-5 rounded-xl border border-warning/30 bg-warning/[0.06] p-4">
            <p className="flex items-center gap-2 text-[14px] font-semibold">
              <AlertTriangle className="h-4 w-4 text-warning-texto" aria-hidden="true" />
              O que falta
            </p>
            <ul className="mt-2 list-disc space-y-0.5 pl-6 text-[14px] text-muted-foreground">
              {e.pendencias.map((p) => (
                <li key={p.codigo}>{p.mensagem}</li>
              ))}
            </ul>
          </section>
        )}
      </section>

      <Tabs value={aba} onValueChange={(v) => setParams({ aba: v }, { replace: true })}>
        <TabsList className="mb-5 flex h-auto flex-wrap justify-start">
          <TabsTrigger value="dados">Dados</TabsTrigger>
          <TabsTrigger value="atividades">Atividades</TabsTrigger>
          <TabsTrigger value="textos">Textos</TabsTrigger>
          <TabsTrigger value="certificado">Certificado</TabsTrigger>
          {can("guias.ver") && <TabsTrigger value="guias">Guias</TabsTrigger>}
          {can("documentos.ver") && <TabsTrigger value="documentos">Documentos</TabsTrigger>}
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
          <AbaCertificado contaId={contaId} empresa={e} podeEnviar={can("certificado.gerenciar")} podeRevelar={can("certificado.revelar")} podeBaixar={can("certificado.baixar")} />
        </TabsContent>
        {can("guias.ver") && (
          <TabsContent value="guias">
            <AbaGuias contaId={contaId} empresaId={e.id} />
          </TabsContent>
        )}
        {can("documentos.ver") && (
          <TabsContent value="documentos">
            <AbaDocumentos contaId={contaId} empresaId={e.id} />
          </TabsContent>
        )}
        {gerencia && (
          <TabsContent value="clientes">
            <AbaClientes contaId={contaId} empresa={e} />
          </TabsContent>
        )}
      </Tabs>
    </MainLayout>
  );
}
