import { useEffect, useRef, useState } from "react";
import { Link, useParams } from "react-router-dom";
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { Ban, Copy, Download, FileCode2, FileText, PenLine, RefreshCw, XCircle } from "lucide-react";

import { MainLayout } from "@/components/layout/MainLayout";
import { PageHeader } from "@/components/layout/PageHeader";
import { CancelarNotaDialog } from "@/components/notas/CancelarNotaDialog";
import { StatusNota } from "@/components/notas/StatusNota";
import { useReautenticacao } from "@/components/seguranca/useReautenticacao";
import { Carimbo } from "@/components/shared/Carimbo";
import { EstadoErro } from "@/components/shared/EstadoErro";
import { Valor } from "@/components/shared/Valor";
import { Button } from "@/components/ui/button";
import { Loading } from "@/components/ui/loading";
import { useAuth } from "@/contexts/AuthContext";
import { useToast } from "@/hooks/use-toast";
import { useErroApi } from "@/hooks/useErroApi";
import { usePermissao } from "@/hooks/usePermissao";
import { competenciaCurta, statusEmAndamento } from "@/lib/notas";
import { queryKeys } from "@/lib/queryKeys";
import { formatarDocumento } from "@/lib/validations";
import { notaService, salvarArquivo } from "@/services/notaService";
import type { NotaFiscal } from "@/types";

const dataHora = (iso: string) => new Date(iso).toLocaleString("pt-BR", { dateStyle: "short", timeStyle: "short" });

/** Detalhe da nota (T12): acompanha a Sefin sozinho até a resposta e reúne as ações. */
export default function NotaDetalhe() {
  const { conta } = useAuth();
  const contaId = conta?.externalId ?? "";
  const params = useParams();
  const empresaId = Number(params.empresaId);
  const notaId = Number(params.notaId);
  const inicio = useRef(Date.now());

  const nota = useQuery({
    queryKey: queryKeys.notas.detalhe(contaId, notaId),
    queryFn: () => notaService.buscar(contaId, empresaId, notaId),
    enabled: contaId !== "" && empresaId > 0 && notaId > 0,
    // A Sefin responde em segundos: consulta rápido no começo e espaça depois.
    refetchInterval: (q) => (q.state.data && (statusEmAndamento(q.state.data.status) || q.state.data.cancelamentoPendente || q.state.data.recuperandoXml) ? (Date.now() - inicio.current < 60_000 ? 1500 : 10_000) : false),
  });

  return (
    <MainLayout>
      {nota.isLoading && <Loading className="py-12" />}
      {nota.isError && <EstadoErro erro={nota.error} onTentarNovamente={() => void nota.refetch()} />}
      {nota.data && <Detalhe contaId={contaId} empresaId={empresaId} nota={nota.data} />}
    </MainLayout>
  );
}

function Detalhe({ contaId, empresaId, nota }: { contaId: string; empresaId: number; nota: NotaFiscal }) {
  const { can } = usePermissao();
  const queryClient = useQueryClient();
  const mostrarErro = useErroApi();
  const { toast } = useToast();
  const { executar, dialogo } = useReautenticacao();
  const [cancelarAberto, setCancelarAberto] = useState(false);
  const [baixando, setBaixando] = useState<"pdf" | "xml" | null>(null);
  // Carimba só quando a nota vira autorizada diante da pessoa, não ao reabrir.
  const viuProcessando = useRef(statusEmAndamento(nota.status));
  const [carimbar, setCarimbar] = useState(false);

  useEffect(() => {
    if (statusEmAndamento(nota.status)) viuProcessando.current = true;
    else if (nota.status === "autorizada" && viuProcessando.current) setCarimbar(true);
  }, [nota.status]);

  const cancelar = useMutation({
    mutationFn: ({ codigo, motivo }: { codigo: string; motivo: string }) => executar(() => notaService.cancelar(contaId, empresaId, nota.id, codigo, motivo)),
    onSuccess: async (atualizada) => {
      queryClient.setQueryData(queryKeys.notas.detalhe(contaId, nota.id), atualizada);
      await queryClient.invalidateQueries({ queryKey: queryKeys.notas.todos(contaId) });
      setCancelarAberto(false);
      toast({ title: "Nota cancelada", description: "A Receita registrou o cancelamento." });
    },
    onError: (erro) => {
      if (erro instanceof Error && erro.message === "Confirmação cancelada.") return;
      void queryClient.invalidateQueries({ queryKey: queryKeys.notas.detalhe(contaId, nota.id) });
      setCancelarAberto(false);
      mostrarErro(erro, { titulo: "Cancelamento" });
    },
  });

  const baixar = async (tipo: "pdf" | "xml") => {
    setBaixando(tipo);
    try {
      salvarArquivo(await notaService.arquivo(contaId, empresaId, nota.id, tipo), `nfse-${nota.numeroNfse ?? nota.id}.${tipo}`);
    } catch (erro) {
      mostrarErro(erro, { titulo: "Não foi possível baixar" });
    } finally {
      setBaixando(null);
    }
  };

  const emitirDe = (modo: "duplicar" | "substituir") => `/notas/emitir?empresa=${empresaId}&${modo}=${nota.id}`;
  const titulo = nota.numeroNfse ? `NFS-e nº ${nota.numeroNfse}` : `Nota (DPS ${nota.numeroDps})`;

  return (
    <>
      <PageHeader
        eyebrow={
          <Link to="/notas" className="hover:underline">
            Notas fiscais
          </Link>
        }
        title={titulo}
        subtitle={nota.empresa?.nome}
        actions={
          <>
            {nota.temPdf && (
              <Button variant="outline" className="gap-2" disabled={baixando !== null} onClick={() => void baixar("pdf")}>
                <Download className="h-4 w-4" aria-hidden="true" />
                {baixando === "pdf" ? "Baixando…" : "PDF"}
              </Button>
            )}
            {nota.temXml && (
              <Button variant="outline" className="gap-2" disabled={baixando !== null} onClick={() => void baixar("xml")}>
                <FileCode2 className="h-4 w-4" aria-hidden="true" />
                {baixando === "xml" ? "Baixando…" : "XML"}
              </Button>
            )}
          </>
        }
      />

      <div className="grid gap-6 lg:grid-cols-[minmax(0,1.6fr)_minmax(0,1fr)]">
        <article className="relative overflow-hidden rounded-2xl border bg-card shadow-folha">
          <header className="flex flex-wrap items-start justify-between gap-4 border-b border-dashed px-5 py-5 sm:px-6">
            <div>
              <StatusNota status={nota.status} />
              <p className="mt-3 text-[13px] text-muted-foreground">Valor do serviço</p>
              <Valor decimal={nota.valorServico} className="text-[34px]" />
            </div>
            {nota.status === "autorizada" && <Carimbo texto="Autorizada" detalhe={nota.autorizadaEm ? dataHora(nota.autorizadaEm) : undefined} tinta="verde" tamanho="grande" animado={carimbar} giro={-8} />}
            {nota.status === "cancelada" && <Carimbo texto="Cancelada" tinta="ambar" tamanho="medio" giro={-6} />}
          </header>

          <Situacao nota={nota} empresaId={empresaId} podeEmitir={can("notas.emitir")} />

          <dl className="grid gap-x-6 gap-y-4 px-5 py-5 text-[14.5px] sm:grid-cols-2 sm:px-6">
            <Campo rotulo="Tomador">
              {nota.tomador ? (
                <>
                  <span className="block font-medium">{nota.tomador.nome}</span>
                  <span className="ident text-muted-foreground">{formatarDocumento(nota.tomador.documento)}</span>
                </>
              ) : (
                "Sem tomador identificado"
              )}
            </Campo>
            <Campo rotulo="Competência">{competenciaCurta(nota.competencia)}</Campo>
            <Campo rotulo="Serviço">
              {nota.atividade.descricao} <span className="ident text-muted-foreground">· {nota.atividade.itemListaServico}</span>
            </Campo>
            <Campo rotulo="Imposto estimado (Simples)">
              <Valor decimal={nota.impostoEstimado} className="text-[16px]" />{" "}
              <span className="text-[12.5px] text-muted-foreground">({Number(nota.aliquotaEfetiva).toLocaleString("pt-BR", { maximumFractionDigits: 2 })}%)</span>
            </Campo>
            <Campo rotulo="Descrição" className="sm:col-span-2">
              <span className="whitespace-pre-line">{nota.descricao}</span>
            </Campo>
            {nota.chaveAcesso && (
              <Campo rotulo="Chave de acesso" className="sm:col-span-2">
                <span className="ident break-all text-[13px]">{nota.chaveAcesso}</span>
              </Campo>
            )}
            {nota.issRetido && <Campo rotulo="ISS">Retido pelo tomador</Campo>}
            {nota.emailEnvioIncerto && <Campo rotulo="E-mail da nota">Entrega não confirmada. Confira com os destinatários.</Campo>}
            {nota.emailEnviadoEm && <Campo rotulo="E-mail da nota">Enviado em {dataHora(nota.emailEnviadoEm)}</Campo>}
          </dl>

          {nota.ambiente === "producao_restrita" && <p className="border-t px-5 py-3 text-[12.5px] text-muted-foreground sm:px-6">Nota do ambiente de testes da Receita: sem valor fiscal.</p>}
        </article>

        <aside className="space-y-6">
          {nota.cancelamentoPendente && <p className="border-t px-5 py-3 text-sm" role="status">Aguardando confirmação do cancelamento pela Sefin.</p>}
          {nota.recuperandoXml && <p className="border-t px-5 py-3 text-sm" role="status">O XML está sendo recuperado.</p>}

          {nota.status === "autorizada" && (can("notas.emitir") || can("notas.cancelar")) && (
            <section className="rounded-2xl border bg-card p-5 shadow-folha">
              <p className="rotulo-secao mb-3">Ações</p>
              <div className="grid gap-2">
                {can("notas.emitir") && (
                  <Button asChild variant="outline" className="justify-start gap-2">
                    <Link to={emitirDe("duplicar")}>
                      <Copy className="h-4 w-4" aria-hidden="true" />
                      Emitir outra igual
                    </Link>
                  </Button>
                )}
                {can("notas.cancelar") && !nota.cancelamentoPendente && (
                  <>
                    <Button asChild variant="outline" className="justify-start gap-2">
                      <Link to={emitirDe("substituir")}>
                        <PenLine className="h-4 w-4" aria-hidden="true" />
                        Corrigir (substituir a nota)
                      </Link>
                    </Button>
                    <Button variant="outline" className="justify-start gap-2 text-destructive hover:text-destructive" onClick={() => setCancelarAberto(true)}>
                      <Ban className="h-4 w-4" aria-hidden="true" />
                      Cancelar a nota
                    </Button>
                  </>
                )}
              </div>
            </section>
          )}

          <section className="rounded-2xl border bg-card p-5 shadow-folha">
            <p className="rotulo-secao mb-4">Linha do tempo</p>
            <ol className="relative space-y-4 border-l border-dashed pl-5">
              {(nota.eventos ?? []).map((e, i) => (
                <li key={i} className="relative">
                  <span aria-hidden="true" className="absolute -left-[25px] top-1.5 h-2.5 w-2.5 rounded-full border-2 border-card bg-primary" />
                  <p className="text-[14px] font-medium leading-snug">{e.rotulo}</p>
                  <p className="text-[12.5px] text-muted-foreground">
                    {dataHora(e.em)}
                    {e.por ? ` · ${e.por}` : ""}
                  </p>
                </li>
              ))}
            </ol>
          </section>
        </aside>
      </div>

      <CancelarNotaDialog aberto={cancelarAberto} cancelando={cancelar.isPending} onConfirmar={(codigo, motivo) => cancelar.mutate({ codigo, motivo })} onFechar={() => setCancelarAberto(false)} />
      {dialogo}
    </>
  );
}

/** O que a pessoa precisa saber agora: esperando, confirmando, recusada (e como corrigir), cancelada. */
function Situacao({ nota, empresaId, podeEmitir }: { nota: NotaFiscal; empresaId: number; podeEmitir: boolean }) {
  if (nota.status === "processando") {
    return (
      <p className="flex items-center gap-2 border-b bg-warning/10 px-5 py-3 text-[14px] text-warning-texto sm:px-6" role="status">
        <RefreshCw className="h-4 w-4 animate-spin motion-reduce:animate-none" aria-hidden="true" />
        Enviando à Receita. Costuma levar poucos segundos.
      </p>
    );
  }
  if (nota.status === "incerta") {
    return (
      <p className="border-b bg-warning/10 px-5 py-3 text-[14px] text-warning-texto sm:px-6" role="status">
        A Receita não respondeu a tempo. O sistema está confirmando se a nota foi gerada antes de qualquer reenvio; não emita de novo.
      </p>
    );
  }
  if (nota.status === "rejeitada" && nota.rejeicao) {
    return (
      <div className="border-b bg-destructive/5 px-5 py-4 sm:px-6" role="alert">
        <p className="flex items-center gap-2 font-medium text-destructive">
          <XCircle className="h-4 w-4" aria-hidden="true" />
          A nota não foi emitida
        </p>
        <ul className="mt-2 space-y-1 text-[14px]">
          {(nota.rejeicao.erros.length > 0 ? nota.rejeicao.erros : [{ codigo: nota.rejeicao.codigo, descricao: nota.rejeicao.mensagem ?? "", complemento: null }]).map((e, i) => (
            <li key={i}>
              {e.descricao} <span className="ident text-muted-foreground">({e.codigo})</span>
            </li>
          ))}
        </ul>
        {podeEmitir && (
          <Button asChild size="sm" className="mt-3 gap-2">
            <Link to={`/notas/emitir?empresa=${empresaId}&duplicar=${nota.id}`}>
              <FileText className="h-4 w-4" aria-hidden="true" />
              Corrigir e emitir de novo
            </Link>
          </Button>
        )}
      </div>
    );
  }
  if (nota.status === "cancelada" && nota.cancelamento) {
    return (
      <p className="border-b bg-muted px-5 py-3 text-[14px] sm:px-6">
        Cancelada em {dataHora(nota.cancelamento.em)}
        {nota.cancelamento.motivo ? `: ${nota.cancelamento.motivo}` : "."}
      </p>
    );
  }
  if (nota.status === "substituida") {
    return <p className="border-b bg-muted px-5 py-3 text-[14px] sm:px-6">Esta nota foi substituída por outra e ficou cancelada na Receita.</p>;
  }
  return null;
}

// O div é o único filho direto do <dl> (dt e dd dentro dele): a largura vai nele, sem div extra.
function Campo({ rotulo, children, className }: { rotulo: string; children: React.ReactNode; className?: string }) {
  return (
    <div className={className}>
      <dt className="rotulo-secao mb-1">{rotulo}</dt>
      <dd>{children}</dd>
    </div>
  );
}
