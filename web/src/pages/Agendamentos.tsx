import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { CalendarDays, Plus } from "lucide-react";
import { Link, useSearchParams } from "react-router-dom";

import { MainLayout } from "@/components/layout/MainLayout";
import { PageHeader } from "@/components/layout/PageHeader";
import { EstadoErro } from "@/components/shared/EstadoErro";
import { Valor } from "@/components/shared/Valor";
import { useReautenticacao } from "@/components/seguranca/useReautenticacao";
import { Button } from "@/components/ui/button";
import { Loading } from "@/components/ui/loading";
import { useAuth } from "@/contexts/AuthContext";
import { useEmpresaAtual } from "@/contexts/EmpresaAtualContext";
import { useErroApi } from "@/hooks/useErroApi";
import { usePermissao } from "@/hooks/usePermissao";
import { formatarData } from "@/lib/datas";
import { queryKeys } from "@/lib/queryKeys";
import { agendamentoNotaService } from "@/services/agendamentoNotaService";
import type { AgendamentoNota } from "@/types";

export default function Agendamentos() {
  const { conta, usuario } = useAuth();
  const contaId = conta?.externalId ?? "";
  const { can } = usePermissao();
  const { empresaAtual, empresas, carregando, erro, tentarNovamente } = useEmpresaAtual();
  const [params, setParams] = useSearchParams();
  const empresaId = usuario?.tipo === "cliente" ? empresaAtual?.id : Number(params.get("empresa")) || undefined;
  const pagina = Math.max(1, Number(params.get("pagina")) || 1);
  const chave = ["agendamentos", contaId, empresaId, pagina];
  const podeGerenciar = can("notas.emitir");
  const queryClient = useQueryClient();
  const mostrarErro = useErroApi();
  const { executar, dialogo } = useReautenticacao();
  const lista = useQuery({
    queryKey: chave,
    queryFn: () => agendamentoNotaService.listar(contaId, empresaId, pagina),
    enabled: !!contaId && !carregando && !erro && (usuario?.tipo !== "cliente" || empresaId !== undefined),
  });
  const alterar = useMutation({
    mutationFn: (a: AgendamentoNota) => executar(() => agendamentoNotaService.alterarPausa(contaId, a, !a.pausado)),
    onSuccess: async () => {
      await Promise.all([
        queryClient.invalidateQueries({ queryKey: ["agendamentos", contaId] }),
        queryClient.invalidateQueries({ queryKey: queryKeys.notas.todos(contaId) }),
      ]);
    },
    onError: (e) => {
      if (!(e instanceof Error && e.message === "Confirmação cancelada.")) mostrarErro(e);
    },
  });
  const novo = `/notas/emitir?modo=recorrente${empresaId ? `&empresa=${empresaId}` : ""}`;

  const irParaPagina = (numero: number) => {
    const copia = new URLSearchParams(params);
    copia.set("pagina", String(numero));
    setParams(copia);
  };

  return (
    <MainLayout>
      <PageHeader title="Agendamentos" subtitle="Gerencie as emissões mensais de NFS-e." />
      <div className="mb-5 flex flex-wrap items-end justify-between gap-3">
        {usuario?.tipo === "escritorio" && empresas.length > 1 && (
          <div className="space-y-1">
            <label htmlFor="agenda-empresa" className="block text-sm font-medium">Empresa</label>
            <select id="agenda-empresa" className="h-10 max-w-full rounded-md border bg-card px-3 text-sm"
              value={empresaId ?? ""} onChange={(e) => setParams(e.target.value ? { empresa: e.target.value } : {})}>
              <option value="">Todas as empresas</option>
              {empresas.map((e) => <option key={e.id} value={e.id}>{e.nomeExibicao}</option>)}
            </select>
          </div>
        )}
        {podeGerenciar && empresas.length > 0 && (
          <Button asChild className="gap-2">
            <Link to={novo}><Plus className="h-4 w-4" aria-hidden="true" /> Novo agendamento</Link>
          </Button>
        )}
      </div>

      {(carregando || lista.isLoading) && <Loading className="py-12" />}
      {Boolean(erro) && <EstadoErro erro={erro} onTentarNovamente={tentarNovamente} />}
      {lista.isError && <EstadoErro erro={lista.error} onTentarNovamente={() => void lista.refetch()} />}
      {lista.data?.payload.length === 0 && (
        <div className="rounded-2xl border bg-card p-6 text-sm text-muted-foreground">Nenhum agendamento encontrado.</div>
      )}
      {!carregando && !erro && usuario?.tipo === "cliente" && !empresaId && (
        <div className="rounded-2xl border bg-card p-6 text-sm text-muted-foreground">Nenhuma empresa vinculada.</div>
      )}

      {Boolean(lista.data?.payload.length) && (
        <ul className="space-y-3" aria-label="Agendamentos">
          {lista.data?.payload.map((a) => (
            <li key={a.id} id={`agendamento-${a.id}`} className="space-y-3 rounded-2xl border bg-card p-4 shadow-folha sm:p-5">
              <div className="flex flex-wrap items-start justify-between gap-3">
                <div className="min-w-0 space-y-1">
                  <p className="text-sm font-medium">{a.empresaNome}</p>
                  <h2 className="break-words font-titulo text-lg font-semibold">{a.tomadorNome ?? "Sem tomador identificado"}</h2>
                </div>
                <span className="rounded-md bg-muted px-2 py-1 text-sm">{a.pausado && a.proximaEmissao ? "Pausado" : a.proximaEmissao ? "Ativo" : "Encerrado"}</span>
              </div>
              <p className="break-words text-sm text-muted-foreground">{a.descricao}</p>
              <div className="flex flex-wrap items-center gap-x-5 gap-y-2 text-sm">
                <Valor decimal={a.valor} />
                <span className="flex items-center gap-1.5"><CalendarDays className="h-4 w-4" aria-hidden="true" /> Dia {a.diaDoMes} de cada mês</span>
                {a.proximaEmissao && <span>{a.pausado ? "Emissão que estava prevista para " : "Próxima emissão em "}{formatarData(a.proximaEmissao)}</span>}
                {a.fim && <span>Até {formatarData(a.fim)}</span>}
                {a.ambiente === "producao_restrita" && <span className="text-warning-texto">Homologação</span>}
              </div>
              {a.falha && <p className="rounded-lg border border-warning/40 bg-warning/10 p-2 text-sm text-warning-texto">{a.falha}</p>}
              {(a.ultimaNotaId || (podeGerenciar && a.proximaEmissao)) && (
                <div className="flex flex-wrap gap-2 border-t pt-3">
                  {a.ultimaNotaId && <Button asChild variant="ghost" size="sm"><Link to={`/notas/${a.empresaId}/${a.ultimaNotaId}`}>Ver última nota</Link></Button>}
                  {podeGerenciar && a.proximaEmissao && (
                    <Button variant="outline" size="sm" disabled={alterar.isPending} onClick={() => alterar.mutate(a)}>
                      {a.pausado ? "Retomar" : "Pausar"}
                    </Button>
                  )}
                </div>
              )}
            </li>
          ))}
        </ul>
      )}

      {lista.data && lista.data.metadata.ultimaPagina > 1 && (
        <nav className="mt-4 flex items-center gap-3" aria-label="Páginas de agendamentos">
          <Button variant="outline" size="sm" onClick={() => irParaPagina(pagina - 1)} disabled={!lista.data.metadata.temPaginaAnterior}>Anterior</Button>
          <span className="text-sm">Página {pagina}</span>
          <Button variant="outline" size="sm" onClick={() => irParaPagina(pagina + 1)} disabled={!lista.data.metadata.temProximaPagina}>Próxima</Button>
        </nav>
      )}
      {dialogo}
    </MainLayout>
  );
}
