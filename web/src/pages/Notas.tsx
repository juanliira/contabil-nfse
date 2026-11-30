import { useState } from "react";
import { Link, useNavigate, useSearchParams } from "react-router-dom";
import { useQuery } from "@tanstack/react-query";
import { ChevronLeft, ChevronRight, FileArchive, FileText, Plus, Search } from "lucide-react";

import { MainLayout } from "@/components/layout/MainLayout";
import { PageHeader } from "@/components/layout/PageHeader";
import { StatusNota } from "@/components/notas/StatusNota";
import { EstadoErro } from "@/components/shared/EstadoErro";
import { Valor } from "@/components/shared/Valor";
import { Button } from "@/components/ui/button";
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from "@/components/ui/dialog";
import { EmptyState } from "@/components/ui/empty-state";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Loading } from "@/components/ui/loading";
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from "@/components/ui/select";
import { useAuth } from "@/contexts/AuthContext";
import { useEmpresaAtual } from "@/contexts/EmpresaAtualContext";
import { useDebounce } from "@/hooks/useDebounce";
import { useErroApi } from "@/hooks/useErroApi";
import { usePermissao } from "@/hooks/usePermissao";
import { competenciaCurta, mesDe } from "@/lib/notas";
import { queryKeys } from "@/lib/queryKeys";
import { notaService, salvarArquivo, type FiltrosNotas } from "@/services/notaService";
import type { AmbienteEmissao, StatusNota as Status } from "@/types";

const STATUS: { valor: Status; rotulo: string }[] = [
  { valor: "autorizada", rotulo: "Autorizadas" },
  { valor: "processando", rotulo: "Emitindo" },
  { valor: "incerta", rotulo: "Confirmando com a Sefin" },
  { valor: "rejeitada", rotulo: "Recusadas" },
  { valor: "cancelada", rotulo: "Canceladas" },
  { valor: "substituida", rotulo: "Substituídas" },
];

/**
 * T12 (cliente: notas da empresa em foco) e T4 (escritório: todas as empresas,
 * com filtro por empresa). Filtros na URL. O recorte é sempre da API.
 */
export default function Notas() {
  const { conta, usuario } = useAuth();
  const contaId = conta?.externalId ?? "";
  const { can } = usePermissao();
  const navigate = useNavigate();
  const { empresas, empresaAtual } = useEmpresaAtual();
  const [params, setParams] = useSearchParams();
  const [busca, setBusca] = useState(params.get("busca") ?? "");
  const [zipAberto, setZipAberto] = useState(false);
  const buscaAtrasada = useDebounce(busca.trim(), 300);
  const ehCliente = usuario?.tipo === "cliente";

  const empresaFiltro = ehCliente ? empresaAtual?.id : Number(params.get("empresa")) || undefined;
  const filtros: FiltrosNotas = {
    empresaId: empresaFiltro,
    status: (params.get("status") as Status | null) ?? undefined,
    de: params.get("de") ?? undefined,
    ate: params.get("ate") ?? undefined,
    busca: buscaAtrasada || undefined,
    page: Number(params.get("pagina")) || 1,
    perPage: 20,
  };

  const lista = useQuery({
    queryKey: queryKeys.notas.lista(contaId, filtros),
    queryFn: () => notaService.listar(contaId, filtros),
    enabled: contaId !== "" && (!ehCliente || empresaAtual !== null),
    placeholderData: (anterior) => anterior,
  });

  const mudar = (chave: string, valor: string | undefined) => {
    const novos = new URLSearchParams(params);
    if (valor) novos.set(chave, valor);
    else novos.delete(chave);
    if (chave !== "pagina") novos.delete("pagina");
    setParams(novos, { replace: true });
  };

  const notas = lista.data?.payload ?? [];
  const paginacao = lista.data?.metadata;
  const empresaDoZip = empresaFiltro ?? (empresas.length === 1 ? empresas[0].id : undefined);

  return (
    <MainLayout>
      <PageHeader
        eyebrow={ehCliente ? empresaAtual?.nomeExibicao : "Todas as empresas"}
        title="Notas fiscais"
        subtitle={ehCliente ? "As notas emitidas pela sua empresa." : "Notas emitidas pelas empresas do escritório."}
        actions={
          <>
            <Button asChild variant="outline">
              <Link to={empresaFiltro ? `/agendamentos?empresa=${empresaFiltro}` : "/agendamentos"}>Agendamentos</Link>
            </Button>
            {empresaDoZip && (
              <Button variant="outline" className="gap-2" onClick={() => setZipAberto(true)}>
                <FileArchive className="h-4 w-4" aria-hidden="true" />
                Baixar ZIP
              </Button>
            )}
            {can("notas.emitir") && (
              <Button asChild className="gap-2">
                <Link to={empresaFiltro ? `/notas/emitir?empresa=${empresaFiltro}` : "/notas/emitir"}>
                  <Plus className="h-4 w-4" aria-hidden="true" />
                  Emitir nota
                </Link>
              </Button>
            )}
          </>
        }
      />

      <div className="mb-5 grid gap-3 rounded-2xl border bg-card p-4 shadow-folha sm:grid-cols-2 lg:grid-cols-[minmax(0,1.6fr)_repeat(4,minmax(0,1fr))]">
        <div className="relative sm:col-span-2 lg:col-span-1">
          <Search className="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted-foreground" aria-hidden="true" />
          <Input
            placeholder="Tomador, CPF/CNPJ, número ou descrição"
            value={busca}
            onChange={(e) => {
              setBusca(e.target.value);
              mudar("busca", e.target.value.trim() || undefined);
            }}
            className="h-10 pl-9"
            aria-label="Buscar notas"
          />
        </div>
        {!ehCliente && (
          <Select value={params.get("empresa") ?? "todas"} onValueChange={(v) => mudar("empresa", v === "todas" ? undefined : v)}>
            <SelectTrigger className="h-10" aria-label="Empresa">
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
        <Select value={params.get("status") ?? "todos"} onValueChange={(v) => mudar("status", v === "todos" ? undefined : v)}>
          <SelectTrigger className="h-10" aria-label="Status">
            <SelectValue />
          </SelectTrigger>
          <SelectContent>
            <SelectItem value="todos">Todos os status</SelectItem>
            {STATUS.map((s) => (
              <SelectItem key={s.valor} value={s.valor}>
                {s.rotulo}
              </SelectItem>
            ))}
          </SelectContent>
        </Select>
        <Input type="date" aria-label="Competência a partir de" value={params.get("de") ?? ""} onChange={(e) => mudar("de", e.target.value || undefined)} className="h-10" />
        <Input type="date" aria-label="Competência até" value={params.get("ate") ?? ""} onChange={(e) => mudar("ate", e.target.value || undefined)} className="h-10" />
      </div>

      {lista.isLoading && <Loading className="py-12" />}
      {lista.isError && <EstadoErro erro={lista.error} onTentarNovamente={() => void lista.refetch()} />}
      {lista.data && notas.length === 0 && (
        <EmptyState
          icon={FileText}
          title={Object.values({ ...filtros, page: undefined, perPage: undefined, empresaId: undefined }).some(Boolean) ? "Nenhuma nota com esses filtros" : "Nenhuma nota ainda"}
          description={can("notas.emitir") ? "Emita a primeira nota: tomador, valor e descrição." : "Quando houver notas, elas aparecem aqui."}
          action={can("notas.emitir") ? { label: "Emitir nota", onClick: () => navigate("/notas/emitir") } : undefined}
        />
      )}

      {notas.length > 0 && (
        <div className="overflow-hidden rounded-2xl border bg-card shadow-folha">
          <ul aria-label="Notas fiscais" className="divide-y">
            {notas.map((n) => {
              const empresaId = n.empresa?.id ?? empresaFiltro;
              return (
                <li key={n.id}>
                  <Link
                    to={`/notas/${empresaId}/${n.id}`}
                    className="grid grid-cols-[1fr_auto] items-center gap-x-4 gap-y-1 px-4 py-3.5 transition-colors hover:bg-muted/50 focus-visible:bg-muted/50 focus-visible:outline-none sm:grid-cols-[minmax(0,2.2fr)_minmax(0,1fr)_minmax(0,1fr)_auto] sm:px-5"
                  >
                    <span className="min-w-0">
                      <span className="block truncate font-medium text-foreground">{n.tomador?.nome ?? "Sem tomador identificado"}</span>
                      <span className="block truncate text-[13px] text-muted-foreground">
                        {n.numeroNfse ? <span className="ident">Nº {n.numeroNfse}</span> : <span className="ident">DPS {n.numeroDps}</span>}
                        {!ehCliente && n.empresa && <span> · {n.empresa.nome}</span>}
                      </span>
                    </span>
                    <span className="order-3 text-[13px] text-muted-foreground sm:order-none">
                      <span className="sr-only">Competência </span>
                      {competenciaCurta(n.competencia)}
                    </span>
                    <Valor decimal={n.valorServico} className="justify-self-end text-[18px] sm:justify-self-start" />
                    <span className="order-4 justify-self-end sm:order-none">
                      <StatusNota status={n.status} />
                    </span>
                  </Link>
                </li>
              );
            })}
          </ul>
        </div>
      )}

      {paginacao && paginacao.totalPaginas > 1 && (
        <nav className="mt-4 flex items-center justify-between text-[14px]" aria-label="Paginação">
          <span className="text-muted-foreground">
            Página {paginacao.paginaAtual} de {paginacao.totalPaginas} · {paginacao.totalItens} notas
          </span>
          <span className="flex gap-2">
            <Button variant="outline" size="sm" disabled={!paginacao.temPaginaAnterior} onClick={() => mudar("pagina", String(paginacao.paginaAtual - 1))}>
              <ChevronLeft className="h-4 w-4" aria-hidden="true" />
              Anterior
            </Button>
            <Button variant="outline" size="sm" disabled={!paginacao.temProximaPagina} onClick={() => mudar("pagina", String(paginacao.paginaAtual + 1))}>
              Próxima
              <ChevronRight className="h-4 w-4" aria-hidden="true" />
            </Button>
          </span>
        </nav>
      )}

      {zipAberto && empresaDoZip && <ZipDialog contaId={contaId} empresaId={empresaDoZip} ambienteInicial={empresas.find((e) => e.id === empresaDoZip)?.ambienteEmissao ?? "producao"} onFechar={() => setZipAberto(false)} />}
    </MainLayout>
  );
}

/** ZIP com XML e PDF das notas do período (M4). */
function ZipDialog({ contaId, empresaId, ambienteInicial, onFechar }: { contaId: string; empresaId: number; ambienteInicial: AmbienteEmissao; onFechar: () => void }) {
  const mostrarErro = useErroApi();
  const [periodo, setPeriodo] = useState(() => ({ ...mesDe(), ambiente: ambienteInicial }));
  const [cursor, setCursor] = useState<string>();
  const [baixando, setBaixando] = useState(false);

  const baixar = async () => {
    setBaixando(true);
    try {
      const { arquivo, proximo } = await notaService.zip(contaId, empresaId, periodo, cursor);
      salvarArquivo(arquivo, `notas-${periodo.ambiente}-${periodo.de}-a-${periodo.ate}-${cursor ? `apos-${cursor}` : "inicio"}.zip`);
      setCursor(proximo);
      if (!proximo) onFechar();
    } catch (erro) {
      mostrarErro(erro, { titulo: "Não foi possível baixar" });
    } finally {
      setBaixando(false);
    }
  };

  return (
    <Dialog open onOpenChange={(aberto) => !aberto && onFechar()}>
      <DialogContent className="sm:max-w-md">
        <DialogHeader>
          <DialogTitle>Baixar notas do período</DialogTitle>
          <DialogDescription>O ZIP reúne os XMLs, PDFs e eventos disponíveis. Confira o arquivo PENDENCIAS.txt se ele aparecer.</DialogDescription>
        </DialogHeader>
        <div className="space-y-1.5">
          <Label htmlFor="zip-ambiente">Ambiente</Label>
          <Select value={periodo.ambiente} disabled={baixando} onValueChange={(ambiente: AmbienteEmissao) => {
            setCursor(undefined);
            setPeriodo((p) => ({ ...p, ambiente }));
          }}>
            <SelectTrigger id="zip-ambiente"><SelectValue /></SelectTrigger>
            <SelectContent>
              <SelectItem value="producao">Produção</SelectItem>
              <SelectItem value="producao_restrita">Produção restrita (testes)</SelectItem>
            </SelectContent>
          </Select>
        </div>
        <div className="grid grid-cols-2 gap-3">
          <div className="space-y-1.5">
            <Label htmlFor="zip-de">De</Label>
            <Input id="zip-de" type="date" value={periodo.de} disabled={baixando} onChange={(e) => { setCursor(undefined); setPeriodo((p) => ({ ...p, de: e.target.value })); }} />
          </div>
          <div className="space-y-1.5">
            <Label htmlFor="zip-ate">Até</Label>
            <Input id="zip-ate" type="date" value={periodo.ate} disabled={baixando} onChange={(e) => { setCursor(undefined); setPeriodo((p) => ({ ...p, ate: e.target.value })); }} />
          </div>
        </div>
        <DialogFooter>
          <Button variant="outline" onClick={onFechar}>
            Fechar
          </Button>
          <Button onClick={() => void baixar()} disabled={baixando || !periodo.de || !periodo.ate}>
            {baixando ? "Montando o ZIP…" : cursor ? "Baixar próximo ZIP" : "Baixar ZIP"}
          </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>
  );
}
