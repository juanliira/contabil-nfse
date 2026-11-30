import type { ReactNode } from "react";
import { Link, useSearchParams } from "react-router-dom";
import { useQuery } from "@tanstack/react-query";
import {
  ArrowRight,
  BadgeCheck,
  Building2,
  CalendarDays,
  CircleDollarSign,
  FileCheck2,
  KeyRound,
  Mail,
  MessageCircle,
  Receipt,
  RefreshCw,
  ShieldAlert,
  ShieldCheck,
  XCircle,
} from "lucide-react";

import { ListaGuias } from "@/components/guias/ListaGuias";
import { MainLayout } from "@/components/layout/MainLayout";
import { PageHeader } from "@/components/layout/PageHeader";
import { itemDaPagina } from "@/components/layout/navegacao";
import { AtividadeRecente } from "@/components/painel/AtividadeRecente";
import { BarrasFaturamento } from "@/components/painel/BarrasFaturamento";
import { CartaoIndicador } from "@/components/painel/CartaoIndicador";
import { DasDoMes } from "@/components/painel/DasDoMes";
import { EmpresaEmFoco, type Proximo } from "@/components/painel/EmpresaEmFoco";
import { LimiteSimples } from "@/components/painel/LimiteSimples";
import { ResumoDoPeriodo } from "@/components/painel/ResumoDoPeriodo";
import { SituacaoEmpresas, type GrupoSituacao } from "@/components/painel/SituacaoEmpresas";
import { EstadoErro } from "@/components/shared/EstadoErro";
import { Button } from "@/components/ui/button";
import { Loading } from "@/components/ui/loading";
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from "@/components/ui/select";
import { useAuth } from "@/contexts/AuthContext";
import { useEmpresaAtual } from "@/contexts/EmpresaAtualContext";
import { usePermissao } from "@/hooks/usePermissao";
import { diasAte, formatarData, prazoRelativo } from "@/lib/datas";
import { primeiroNome, saudacao } from "@/lib/formatos";
import { valorCompacto } from "@/lib/moeda";
import { competenciaCurta, mesPorExtenso, variacao } from "@/lib/notas";
import { queryKeys } from "@/lib/queryKeys";
import { formatarTelefone } from "@/lib/validations";
import { contaService } from "@/services/contaService";
import { guiaService } from "@/services/guiaService";
import { notaService } from "@/services/notaService";
import type { AgendamentoNota, EmpresaLista, Guia, ResumoEmpresa } from "@/types";

const DIAS_ALERTA_CERTIFICADO = 30;
/** §7.5: o cliente vê as guias que vencem nos próximos 30 dias. */
const DIAS_GUIA_A_PAGAR = 30;

function plural(n: number, um: string, varios: string): string {
  return `${n} ${n === 1 ? um : varios}`;
}

/** "+9 sobre outubro", "−2 sobre outubro" ou "igual a outubro". */
function diferenca(atual: number, anterior: number): { texto: string; tom: "positivo" | "neutro" } {
  const d = atual - anterior;
  if (d === 0) return { texto: "Igual", tom: "neutro" };
  return { texto: `${d > 0 ? "+" : "−"}${Math.abs(d)}`, tom: d > 0 ? "positivo" : "neutro" };
}

function percentual(delta: number | null): { texto: string; tom: "positivo" | "neutro" } | undefined {
  if (delta === null) return undefined;
  const texto = `${delta >= 0 ? "+" : "−"}${Math.abs(delta).toLocaleString("pt-BR", { maximumFractionDigits: 1 })}%`;
  return { texto, tom: delta >= 0 ? "positivo" : "neutro" };
}

/** Frase do cartão "O mês, resumido": só fala do que existe (nada de "0 que vencem hoje"). */
function resumoDoMes(notas: number, mes: string, atrasadas: number, venceHoje: number, atencao: number): string {
  const guias = [
    atrasadas > 0 ? plural(atrasadas, "guia atrasada", "guias atrasadas") : "",
    venceHoje > 0 ? plural(venceHoje, "guia vence hoje", "guias vencem hoje") : "",
  ].filter(Boolean);
  const frase = `${plural(notas, "nota autorizada", "notas autorizadas")} em ${mes}${guias.length ? `, ${guias.join(" e ")}` : ", nenhuma guia pendente"}.`;
  return `${frase} ${atencao > 0 ? `${plural(atencao, "empresa pede", "empresas pedem")} atenção.` : "Nenhuma empresa com pendência."}`;
}

function mesAnteriorDe(competencia: string): string {
  const [ano, mes] = competencia.split("-").map(Number);
  const anterior = mes === 1 ? `${ano - 1}-12` : `${ano}-${String(mes - 1).padStart(2, "0")}`;
  return mesPorExtenso(anterior);
}

/** Vencimentos da empresa nos próximos 30 dias: guias a pagar e o certificado. */
function proximosDa(empresa: EmpresaLista, guias: Guia[]): Proximo[] {
  const lista: Proximo[] = guias
    .filter((g) => g.situacao !== "paga" && diasAte(g.vencimento) <= DIAS_GUIA_A_PAGAR)
    .sort((a, b) => a.vencimento.localeCompare(b.vencimento))
    .slice(0, 3)
    .map((g) => ({
      id: `guia-${g.id}`,
      titulo: `${g.tipoRotulo} de ${competenciaCurta(`${g.competencia}-01`)}`,
      quando: g.situacao === "atrasada" ? `Venceu em ${formatarData(g.vencimento)}` : `Vence ${prazoRelativo(g.vencimento)} · ${formatarData(g.vencimento)}`,
      tipo: "guia",
      href: `/guias?empresa=${empresa.id}`,
    }));
  const cert = empresa.certificado;
  if (cert && !cert.vencido && cert.diasParaVencer <= DIAS_ALERTA_CERTIFICADO) {
    lista.push({ id: "certificado", titulo: "Certificado digital vence", quando: `${formatarData(cert.validoAte)} · em ${plural(cert.diasParaVencer, "dia", "dias")}`, tipo: "certificado", href: `/empresas/${empresa.id}?aba=certificado` });
  }
  return lista;
}

/**
 * Painel (ESPECIFICACAO M8, D14 e D19): indicadores, situação da carteira, gráficos,
 * pendências e atividade, com a empresa em foco à direita. Só dado real.
 */
export default function Painel() {
  const { usuario } = useAuth();
  const { carregando, erro, tentarNovamente } = useEmpresaAtual();
  const doEscritorio = usuario?.tipo === "escritorio";

  return (
    <MainLayout variante="largo">
      <PageHeader
        eyebrow={usuario?.nome ? `${saudacao()}, ${primeiroNome(usuario.nome)}.` : undefined}
        title={doEscritorio ? "Carteira do escritório" : "Resumo da empresa"}
      />
      <AbasPainel />
      {carregando && <Loading className="py-16" />}
      {Boolean(erro) && <EstadoErro erro={erro} onTentarNovamente={tentarNovamente} />}
      {!carregando && !erro && (doEscritorio ? <PainelEscritorio /> : <PainelCliente />)}
    </MainLayout>
  );
}

/** Abas do topo (D19): o resumo fica aqui; as outras levam às telas de cada assunto. */
function AbasPainel() {
  const { usuario } = useAuth();
  const { can } = usePermissao();
  const abas = [
    { href: "/notas", nome: "Notas", visivel: can("notas.ver") },
    { href: "/guias", nome: itemDaPagina("/guias", usuario?.tipo)?.nome ?? "Guias", visivel: can("guias.ver") },
    { href: "/agendamentos", nome: "Agendamentos", visivel: can("notas.ver") },
  ].filter((a) => a.visivel);

  return (
    <nav aria-label="Seções" className="mb-6 flex gap-1 overflow-x-auto border-b">
      <span aria-current="page" className="-mb-px border-b-2 border-foreground px-3 py-2.5 text-[14px] font-semibold">Resumo</span>
      {abas.map((a) => (
        <Link key={a.href} to={a.href} className="-mb-px border-b-2 border-transparent px-3 py-2.5 text-[14px] text-muted-foreground transition-colors hover:text-foreground">
          {a.nome}
        </Link>
      ))}
    </nav>
  );
}

/** Duas colunas: conteúdo e a empresa em foco (vai para baixo em telas menores). */
function Colunas({ principal, lateral }: { principal: ReactNode; lateral: ReactNode }) {
  return (
    <div className="grid items-start gap-6 xl:grid-cols-[minmax(0,1fr)_340px]">
      <div className="min-w-0 space-y-7">{principal}</div>
      <aside aria-label="Empresa em foco" className="min-w-0 space-y-4 xl:sticky xl:top-[88px]">{lateral}</aside>
    </div>
  );
}

/* ------------------------------------------------------------------ Escritório */

function useResumoEmpresa(contaId: string, empresa: EmpresaLista | null) {
  return useQuery({
    queryKey: queryKeys.notas.resumoEmpresa(contaId, empresa?.id ?? 0),
    queryFn: () => notaService.resumoEmpresa(contaId, empresa?.id ?? 0),
    enabled: contaId !== "" && empresa !== null,
  });
}

function useGuiasDa(contaId: string, empresa: EmpresaLista | null, habilitado: boolean) {
  const filtros = { empresaId: empresa?.id };
  return useQuery({
    queryKey: queryKeys.guias.lista(contaId, filtros),
    queryFn: () => guiaService.listar(contaId, filtros),
    enabled: contaId !== "" && empresa !== null && habilitado,
  });
}

function certificadoVencendo(e: EmpresaLista): boolean {
  return e.certificado !== null && !e.certificado.vencido && e.certificado.diasParaVencer <= DIAS_ALERTA_CERTIFICADO;
}

function precisaAtencao(e: EmpresaLista): boolean {
  return e.ativa && (e.pendencias.length > 0 || certificadoVencendo(e));
}

function PainelEscritorio() {
  const { can } = usePermissao();
  const { conta } = useAuth();
  const contaId = conta?.externalId ?? "";
  const { empresas } = useEmpresaAtual();
  const [params, setParams] = useSearchParams();

  const resumo = useQuery({
    queryKey: queryKeys.notas.resumoCarteira(contaId),
    queryFn: () => notaService.resumoCarteira(contaId),
    enabled: contaId !== "" && can("notas.ver"),
  });
  const filtrosAtrasadas = { situacao: "atrasada" as const };
  const atrasadas = useQuery({
    queryKey: queryKeys.guias.lista(contaId, filtrosAtrasadas),
    queryFn: () => guiaService.listar(contaId, filtrosAtrasadas),
    enabled: contaId !== "" && can("guias.ver"),
  });
  const filtrosAVencer = { situacao: "a_vencer" as const };
  const aVencer = useQuery({
    queryKey: queryKeys.guias.lista(contaId, filtrosAVencer),
    queryFn: () => guiaService.listar(contaId, filtrosAVencer),
    enabled: contaId !== "" && can("guias.ver"),
  });

  const ativas = empresas.filter((e) => e.ativa);
  const foco = ativas.find((e) => String(e.id) === params.get("foco")) ?? ativas.find((e) => e.podeEmitir) ?? ativas[0] ?? null;
  const resumoFoco = useResumoEmpresa(contaId, foco);
  const guiasFoco = useGuiasDa(contaId, foco, can("guias.ver"));

  const r = resumo.data;
  const guiasAtrasadas = atrasadas.data ?? [];
  const proximas = (aVencer.data ?? []).filter((g) => diasAte(g.vencimento) <= DIAS_GUIA_A_PAGAR);
  const hoje = proximas.filter((g) => diasAte(g.vencimento) === 0).length;
  const agendamentos = r?.agendamentosComFalha ?? [];
  const atencao = ativas.filter(precisaAtencao);
  const comGuiaAtrasada = ativas.filter((e) => guiasAtrasadas.some((g) => g.empresa?.id === e.id));

  if (ativas.length === 0) {
    return (
      <Folha>
        <h2 className="text-[20px] font-semibold">Comece pela primeira empresa</h2>
        <p className="mt-2 max-w-prose text-muted-foreground">
          Cadastre a empresa pelo CNPJ, configure a atividade e envie o certificado. Depois, convide o cliente para emitir as notas pelo portal.
        </p>
        {can("empresas.gerenciar") && (
          <Button asChild className="mt-5">
            <Link to="/empresas?nova=1">Cadastrar empresa</Link>
          </Button>
        )}
      </Folha>
    );
  }

  const grupos: GrupoSituacao[] = [
    { nome: "Em configuração", detalhe: "Falta algo para emitir", empresas: ativas.filter((e) => !e.podeEmitir), cor: "neutra", href: "/empresas" },
    { nome: "Prontas para emitir", detalhe: "Tudo em dia", empresas: ativas.filter((e) => e.podeEmitir), cor: "verde", href: "/empresas" },
    { nome: "Certificado vencendo", detalhe: `Em até ${DIAS_ALERTA_CERTIFICADO} dias`, empresas: ativas.filter(certificadoVencendo), cor: "laranja", href: "/empresas" },
    { nome: "Guia atrasada", detalhe: "Confira com o cliente", empresas: comGuiaAtrasada, cor: "azul", href: "/guias?situacao=atrasada" },
  ];
  const itensPendentes = atencao.length + guiasAtrasadas.length + agendamentos.length + (r?.rejeitadas.length ?? 0) + (r?.incertasSemResposta.length ?? 0);

  const principal = (
    <>
      {resumo.isError && <EstadoErro erro={resumo.error} onTentarNovamente={() => void resumo.refetch()} />}
      <section aria-labelledby="titulo-visao" className="space-y-3">
        <div className="flex items-center justify-between gap-3">
          <h2 id="titulo-visao" className="text-[16px] font-semibold">Visão geral</h2>
          {r && <span className="rounded-[10px] border px-3 py-1.5 text-[13px] capitalize">{mesPorExtenso(r.competencia)}</span>}
        </div>
        <div className="grid gap-3.5 sm:grid-cols-3">
          {r && (
            <CartaoIndicador
              titulo="Notas autorizadas no mês"
              icone={FileCheck2}
              cor="azul"
              valor={r.mes.notas}
              destaque={diferenca(r.mes.notas, r.mesAnterior.notas)}
              complemento={`em relação a ${mesAnteriorDe(r.competencia)}`}
            />
          )}
          {r && (
            <CartaoIndicador
              titulo="Faturamento da carteira"
              icone={CircleDollarSign}
              cor="verde"
              valor={valorCompacto(r.mes.faturamento)}
              destaque={percentual(variacao(r.mes.faturamento, r.mesAnterior.faturamento))}
              complemento={variacao(r.mes.faturamento, r.mesAnterior.faturamento) === null ? "Sem base no mês anterior" : `em relação a ${mesAnteriorDe(r.competencia)}`}
            />
          )}
          {can("guias.ver") && (
            <CartaoIndicador
              titulo="Guias a vencer em 30 dias"
              icone={Receipt}
              cor="laranja"
              valor={proximas.length}
              destaque={hoje > 0 ? { texto: String(hoje), tom: "alerta" } : undefined}
              complemento={hoje > 0 ? (hoje === 1 ? "vence hoje" : "vencem hoje") : guiasAtrasadas.length > 0 ? plural(guiasAtrasadas.length, "atrasada", "atrasadas") : "Nenhuma vence hoje"}
            />
          )}
        </div>
      </section>

      <SituacaoEmpresas grupos={grupos} total={ativas.length} />

      <div className="grid gap-3.5 lg:grid-cols-2">
        {r && <BarrasFaturamento historico={r.historico} titulo="Faturamento da carteira" subtitulo="Notas autorizadas nos últimos 6 meses" />}
        {foco && resumoFoco.data && <LimiteSimples empresa={foco.nomeExibicao} receita12Meses={resumoFoco.data.receita12Meses} limite={resumoFoco.data.limiteSimples} />}
      </div>

      <ParaFazerAgora resumo={plural(itensPendentes, "item", "itens")}>
        <PendenciasAgendamento agendamentos={agendamentos} />
        {guiasAtrasadas.map((g) => (
          <ItemParaFazer
            key={`guia-${g.id}`}
            icone={Receipt}
            titulo={`Guia atrasada: ${g.empresa?.nome ?? ""}`}
            detalhe={`${g.tipoRotulo} de ${competenciaCurta(`${g.competencia}-01`)}, venceu em ${formatarData(g.vencimento)}. Confira com o cliente se já foi paga.`}
            acao={{ rotulo: "Ver guias", href: `/guias?empresa=${g.empresa?.id}&situacao=atrasada` }}
          />
        ))}
        {r?.incertasSemResposta.map((n) => (
          <ItemParaFazer
            key={`incerta-${n.id}`}
            icone={RefreshCw}
            titulo={`Nota sem resposta da Receita: ${n.empresa?.nome ?? ""}`}
            detalhe="O sistema consultou por 24 horas e a Receita não respondeu. Confira no portal nacional antes de emitir de novo."
            acao={{ rotulo: "Ver a nota", href: `/notas/${n.empresa?.id}/${n.id}` }}
          />
        ))}
        {r?.rejeitadas.map((n) => (
          <ItemParaFazer
            key={`rejeitada-${n.id}`}
            icone={XCircle}
            titulo={`Nota recusada: ${n.empresa?.nome ?? ""}`}
            detalhe={n.codigoRejeicao ? `Código ${n.codigoRejeicao}. Abra a nota para ver o motivo.` : "Abra a nota para ver o motivo."}
            acao={{ rotulo: "Ver a nota", href: `/notas/${n.empresa?.id}/${n.id}` }}
          />
        ))}
        {atencao.map((e) => (
          <ItemParaFazer
            key={e.id}
            icone={e.pendencias.length > 0 ? ShieldAlert : KeyRound}
            titulo={e.nomeExibicao}
            detalhe={e.pendencias[0]?.mensagem ?? (e.certificado ? `Certificado vence em ${formatarData(e.certificado.validoAte)} (${plural(e.certificado.diasParaVencer, "dia", "dias")}).` : "")}
            acao={{ rotulo: "Resolver", href: `/empresas/${e.id}` }}
          />
        ))}
        {itensPendentes === 0 && <TudoEmDia texto="Todas as empresas estão prontas e com certificado válido." />}
      </ParaFazerAgora>

      <AtividadeRecente contaId={contaId} notas={r?.recentes ?? []} />
    </>
  );

  const seletor = ativas.length > 1 && (
    <div>
      <label htmlFor="empresa-em-foco" className="mb-1.5 block text-[12.5px] text-muted-foreground">Empresa em foco</label>
      <Select value={foco ? String(foco.id) : undefined} onValueChange={(v) => setParams((p) => { p.set("foco", v); return p; }, { replace: true })}>
        <SelectTrigger id="empresa-em-foco" className="h-10 bg-card">
          <SelectValue />
        </SelectTrigger>
        <SelectContent>
          {ativas.map((e) => (
            <SelectItem key={e.id} value={String(e.id)}>{e.nomeExibicao}</SelectItem>
          ))}
        </SelectContent>
      </Select>
    </div>
  );

  const lateral = (
    <>
      {foco && <EmpresaEmFoco empresa={foco} resumo={resumoFoco.data} proximos={proximosDa(foco, guiasFoco.data ?? [])} seletor={seletor} />}
      {r && (
        <ResumoDoPeriodo
          titulo="O mês, resumido"
          texto={resumoDoMes(r.mes.notas, mesPorExtenso(r.competencia), guiasAtrasadas.length, hoje, atencao.length)}
          acoes={
            <>
              <Button asChild size="sm" className="h-9">
                <Link to={guiasAtrasadas.length > 0 ? "/guias?situacao=atrasada" : "/notas"}>{guiasAtrasadas.length > 0 ? "Ver guias atrasadas" : "Ver notas"}</Link>
              </Button>
              <Button asChild size="sm" variant="outline" className="h-9">
                <Link to="/empresas">Empresas</Link>
              </Button>
            </>
          }
        />
      )}
    </>
  );

  return <Colunas principal={principal} lateral={lateral} />;
}

/* ------------------------------------------------------------------ Cliente */

function PainelCliente() {
  const { usuario, conta } = useAuth();
  const { can } = usePermissao();
  const { empresaAtual: e } = useEmpresaAtual();
  const contaId = conta?.externalId ?? "";

  const escritorio = useQuery({
    queryKey: queryKeys.conta.detalhe(contaId),
    queryFn: () => contaService.buscar(contaId),
    enabled: contaId !== "",
  });
  const resumo = useResumoEmpresa(contaId, e);
  const filtrosUltimas = { empresaId: e?.id, perPage: 5 };
  const ultimas = useQuery({
    queryKey: queryKeys.notas.lista(contaId, filtrosUltimas),
    queryFn: () => notaService.listar(contaId, filtrosUltimas),
    enabled: contaId !== "" && e !== null,
  });
  const guias = useGuiasDa(contaId, e, can("guias.ver"));
  // §7.5: atrasadas e as que vencem em até 30 dias.
  const guiasAPagar = (guias.data ?? []).filter((g) => g.situacao === "atrasada" || (g.situacao === "a_vencer" && diasAte(g.vencimento) <= DIAS_GUIA_A_PAGAR));

  if (!e) {
    return (
      <Folha>
        <h2 className="text-[20px] font-semibold">Sua empresa ainda não foi liberada</h2>
        <p className="mt-2 max-w-prose text-muted-foreground">O escritório de contabilidade libera o acesso à empresa. Fale com ele se já devia estar aqui.</p>
      </Folha>
    );
  }

  const telefone = escritorio.data?.telefone?.replace(/\D/g, "") ?? "";
  const whatsapp = telefone ? `https://wa.me/55${telefone}` : null;
  const cobrarDuasEtapas = !usuario?.duasEtapas.ativa && !usuario?.duasEtapas.suspensa;
  const agendamentos = resumo.data?.agendamentosComFalha ?? [];
  const pendentes = e.pendencias.length + agendamentos.length + (certificadoVencendo(e) ? 1 : 0) + (cobrarDuasEtapas ? 1 : 0);

  const principal = (
    <>
      {resumo.isError && <EstadoErro erro={resumo.error} onTentarNovamente={() => void resumo.refetch()} />}
      {resumo.data && <IndicadoresCliente resumo={resumo.data} guiasAPagar={guiasAPagar.length} />}

      {guiasAPagar.length > 0 && (
        <section aria-labelledby="titulo-guias-a-pagar" className="space-y-3">
          <h2 id="titulo-guias-a-pagar" className="text-[16px] font-semibold">Guias a pagar</h2>
          <ListaGuias contaId={contaId} guias={guiasAPagar} empresaId={e.id} />
        </section>
      )}

      {resumo.data && (
        <div className="grid gap-3.5 lg:grid-cols-2">
          <BarrasFaturamento historico={resumo.data.historico} titulo="Faturamento da empresa" subtitulo="Notas autorizadas nos últimos 6 meses" />
          <LimiteSimples empresa={e.nomeExibicao} receita12Meses={resumo.data.receita12Meses} limite={resumo.data.limiteSimples} />
        </div>
      )}

      {resumo.data?.das && (
        <Folha>
          <h2 className="mb-4 text-[15px] font-semibold">DAS estimado de {mesPorExtenso(resumo.data.competencia)}</h2>
          <DasDoMes das={resumo.data.das} />
        </Folha>
      )}

      <ParaFazerAgora resumo={plural(pendentes, "item", "itens")}>
        <PendenciasAgendamento agendamentos={agendamentos} />
        {e.pendencias.map((p) => (
          <ItemParaFazer
            key={p.codigo}
            icone={ShieldAlert}
            titulo={p.mensagem}
            detalhe="Com o seu escritório: ele configura a empresa para emitir."
            acao={whatsapp ? { rotulo: "Falar com o escritório", href: whatsapp, externo: true } : undefined}
          />
        ))}
        {certificadoVencendo(e) && e.certificado && (
          <ItemParaFazer
            icone={KeyRound}
            titulo={`Certificado digital vence em ${plural(e.certificado.diasParaVencer, "dia", "dias")}`}
            detalhe={`Válido até ${formatarData(e.certificado.validoAte)}. Renove com a certificadora e mande o novo arquivo ao escritório.`}
            acao={whatsapp ? { rotulo: "Avisar o escritório", href: whatsapp, externo: true } : undefined}
          />
        )}
        {cobrarDuasEtapas && (
          <ItemParaFazer icone={ShieldCheck} titulo="Ative a verificação em duas etapas" detalhe="Protege o acesso às notas e ao certificado da empresa." acao={{ rotulo: "Ativar", href: "/seguranca" }} />
        )}
        {pendentes === 0 && <TudoEmDia texto="Nada pendente. A empresa está pronta para emitir." />}
      </ParaFazerAgora>

      <AtividadeRecente contaId={contaId} notas={ultimas.data?.payload ?? []} empresaId={e.id} />
    </>
  );

  const lateral = (
    <>
      <EmpresaEmFoco empresa={e} resumo={resumo.data} proximos={proximosDa(e, guias.data ?? [])} />
      <div className="rounded-2xl border bg-card p-5">
        <p className="text-[12.5px] text-muted-foreground">Seu escritório</p>
        <p className="mt-1 text-[17px] font-semibold leading-tight">{escritorio.data?.nome ?? conta?.nome}</p>
        <div className="mt-4 flex flex-wrap gap-2">
          {whatsapp && (
            <Button asChild size="sm" className="h-9 gap-1.5">
              <a href={whatsapp} target="_blank" rel="noopener noreferrer">
                <MessageCircle className="h-4 w-4" aria-hidden="true" />
                WhatsApp {formatarTelefone(telefone)}
              </a>
            </Button>
          )}
          {escritorio.data?.email && (
            <Button asChild size="sm" variant="outline" className="h-9 gap-1.5">
              <a href={`mailto:${escritorio.data.email}`}>
                <Mail className="h-4 w-4" aria-hidden="true" />
                E-mail
              </a>
            </Button>
          )}
        </div>
      </div>
    </>
  );

  return <Colunas principal={principal} lateral={lateral} />;
}

function IndicadoresCliente({ resumo, guiasAPagar }: { resumo: ResumoEmpresa; guiasAPagar: number }) {
  const anterior = mesAnteriorDe(resumo.competencia);
  const delta = variacao(resumo.mes.faturamento, resumo.mesAnterior.faturamento);

  return (
    <section aria-labelledby="titulo-visao" className="space-y-3">
      <div className="flex items-center justify-between gap-3">
        <h2 id="titulo-visao" className="text-[16px] font-semibold">Visão geral</h2>
        <span className="rounded-[10px] border px-3 py-1.5 text-[13px] capitalize">{mesPorExtenso(resumo.competencia)}</span>
      </div>
      <div className="grid gap-3.5 sm:grid-cols-3">
        <CartaoIndicador
          titulo="Faturamento do mês"
          icone={CircleDollarSign}
          cor="verde"
          valor={valorCompacto(resumo.mes.faturamento)}
          destaque={percentual(delta)}
          complemento={delta === null ? (resumo.mes.notas === 0 ? "Sem movimento no mês" : "Sem base no mês anterior") : `em relação a ${anterior}`}
        />
        <CartaoIndicador
          titulo="Notas autorizadas"
          icone={FileCheck2}
          cor="azul"
          valor={resumo.mes.notas}
          destaque={diferenca(resumo.mes.notas, resumo.mesAnterior.notas)}
          complemento={`em relação a ${anterior}`}
        />
        <CartaoIndicador titulo="Guias a pagar" icone={Receipt} cor="laranja" valor={guiasAPagar} complemento="Atrasadas e as que vencem em 30 dias" />
      </div>
    </section>
  );
}

/* ------------------------------------------------------------------ Peças */

function Folha({ children }: { children: ReactNode }) {
  return <section className="rounded-2xl border bg-card p-6">{children}</section>;
}

function PendenciasAgendamento({ agendamentos }: { agendamentos: AgendamentoNota[] }) {
  return agendamentos.map((agenda) => (
    <ItemParaFazer
      key={agenda.id}
      icone={CalendarDays}
      titulo={`Agendamento com falha de emissão · ${agenda.empresaNome}`}
      detalhe={agenda.falha ?? ""}
      acao={{ rotulo: "Ver agendamentos", href: `/agendamentos?empresa=${agenda.empresaId}` }}
    />
  ));
}

function ParaFazerAgora({ resumo, children }: { resumo: string; children: ReactNode }) {
  return (
    <section aria-labelledby="titulo-para-fazer" className="min-w-0 overflow-hidden rounded-2xl border bg-card">
      <div className="flex items-center justify-between gap-3 border-b px-5 py-4">
        <h2 id="titulo-para-fazer" className="text-[16px] font-semibold">Para fazer agora</h2>
        <span className="shrink-0 rounded-full bg-muted px-2.5 py-1 text-xs font-medium text-muted-foreground-strong">{resumo}</span>
      </div>
      <ul className="divide-y">{children}</ul>
    </section>
  );
}

interface ItemParaFazerProps {
  icone: typeof Building2;
  titulo: string;
  detalhe: string;
  acao?: { rotulo: string; href: string; externo?: boolean };
}

function ItemParaFazer({ icone: Icone, titulo, detalhe, acao }: ItemParaFazerProps) {
  return (
    <li className="flex flex-wrap items-center gap-x-3 gap-y-2 px-5 py-3.5">
      <span className="flex h-9 w-9 shrink-0 items-center justify-center rounded-[10px] border bg-background text-warning-texto">
        <Icone className="h-[18px] w-[18px]" aria-hidden="true" />
      </span>
      <div className="min-w-0 flex-1 basis-40">
        <p className="font-medium">{titulo}</p>
        <p className="mt-0.5 text-[13px] text-muted-foreground">{detalhe}</p>
      </div>
      {acao && (
        <Button asChild variant="outline" size="sm" className="h-9 shrink-0 gap-1.5 max-sm:ml-12">
          {acao.externo ? (
            <a href={acao.href} target="_blank" rel="noopener noreferrer">
              {acao.rotulo}
            </a>
          ) : (
            <Link to={acao.href}>
              {acao.rotulo}
              <ArrowRight className="h-3.5 w-3.5" aria-hidden="true" />
            </Link>
          )}
        </Button>
      )}
    </li>
  );
}

function TudoEmDia({ texto }: { texto: string }) {
  return (
    <li className="flex items-center gap-3 px-5 py-5">
      <BadgeCheck className="size-6 shrink-0 text-success-texto" aria-hidden="true" />
      <p className="text-[14px] text-muted-foreground">{texto}</p>
    </li>
  );
}
