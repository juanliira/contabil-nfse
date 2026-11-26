import type { ReactNode } from "react";
import { Link } from "react-router-dom";
import { useQuery } from "@tanstack/react-query";
import {
  ArrowRight,
  Building2,
  BadgeCheck,
  CircleDollarSign,
  CalendarDays,
  Copy,
  FilePlus2,
  FileText,
  History,
  KeyRound,
  Mail,
  MessageCircle,
  Receipt,
  Settings,
  ShieldAlert,
  ShieldCheck,
  UserPlus,
  XCircle,
  RefreshCw,
} from "lucide-react";

import { RequisitosEmpresa } from "@/components/empresas/RequisitosEmpresa";
import { AtividadesRecentes } from "@/components/painel/AtividadesRecentes";
import { IndicadorPainel } from "@/components/painel/IndicadorPainel";
import { ResumoDoMes } from "@/components/painel/ResumoDoMes";
import { UltimasNotas } from "@/components/painel/UltimasNotas";
import { ListaGuias } from "@/components/guias/ListaGuias";
import { MainLayout } from "@/components/layout/MainLayout";
import { PageHeader } from "@/components/layout/PageHeader";
import { Carimbo } from "@/components/shared/Carimbo";
import { EstadoErro } from "@/components/shared/EstadoErro";
import { Valor } from "@/components/shared/Valor";
import { Button } from "@/components/ui/button";
import { Loading } from "@/components/ui/loading";
import { useAuth } from "@/contexts/AuthContext";
import { useEmpresaAtual } from "@/contexts/EmpresaAtualContext";
import { useToast } from "@/hooks/use-toast";
import { usePermissao } from "@/hooks/usePermissao";
import { diasAte, formatarData } from "@/lib/datas";
import { primeiroNome, saudacao } from "@/lib/formatos";
import { competenciaCurta, mesPorExtenso } from "@/lib/notas";
import { queryKeys } from "@/lib/queryKeys";
import { cn } from "@/lib/utils";
import { formatarCnpj, formatarTelefone } from "@/lib/validations";
import { contaService } from "@/services/contaService";
import { empresaService } from "@/services/empresaService";
import { guiaService } from "@/services/guiaService";
import { notaService } from "@/services/notaService";
import type { AgendamentoNota, Empresa } from "@/types";

const DIAS_ALERTA_CERTIFICADO = 30;
/** §7.5: o cliente vê as guias que vencem nos próximos 30 dias. */
const DIAS_GUIA_A_PAGAR = 30;

function plural(n: number, um: string, varios: string): string {
  return `${n} ${n === 1 ? um : varios}`;
}

/**
 * Painel (ESPECIFICACAO M8). Estrutura inspirada em portais de cliente: empresa em
 * foco, ações rápidas e "para fazer agora". Só dado real: sem nota emitida ainda,
 * nada de faturamento ou imposto inventado.
 */
export default function Painel() {
  const { usuario, conta } = useAuth();
  const { empresaAtual, carregando, erro, tentarNovamente } = useEmpresaAtual();
  const doEscritorio = usuario?.tipo === "escritorio";

  return (
    <MainLayout>
      <PageHeader
        eyebrow={doEscritorio ? conta?.nome : empresaAtual?.nomeExibicao ?? conta?.nome}
        title={doEscritorio ? "Resumo do escritório" : "Resumo da empresa"}
        subtitle={usuario?.nome ? `${saudacao()}, ${primeiroNome(usuario.nome)}.` : undefined}
      />

      {carregando && <Loading className="py-16" />}
      {Boolean(erro) && <EstadoErro erro={erro} onTentarNovamente={tentarNovamente} />}
      {!carregando && !erro && (doEscritorio ? <PainelEscritorio /> : <PainelCliente />)}
    </MainLayout>
  );
}

/* ------------------------------------------------------------------ Escritório */

function precisaAtencao(e: Empresa): boolean {
  return e.ativa && (e.pendencias.length > 0 || (e.certificado !== null && e.certificado.diasParaVencer <= DIAS_ALERTA_CERTIFICADO));
}

function PainelEscritorio() {
  const { can } = usePermissao();
  const { conta } = useAuth();
  const contaId = conta?.externalId ?? "";
  const { empresas } = useEmpresaAtual();
  const resumo = useQuery({
    queryKey: queryKeys.notas.resumoCarteira(contaId),
    queryFn: () => notaService.resumoCarteira(contaId),
    enabled: contaId !== "" && can("notas.ver"),
  });
  const r = resumo.data;
  const agendamentos = r?.agendamentosComFalha ?? [];
  const filtrosAtrasadas = { situacao: "atrasada" as const };
  const atrasadas = useQuery({
    queryKey: queryKeys.guias.lista(contaId, filtrosAtrasadas),
    queryFn: () => guiaService.listar(contaId, filtrosAtrasadas),
    enabled: contaId !== "" && can("guias.ver"),
  });
  const guiasAtrasadas = atrasadas.data ?? [];
  const notasComProblema = (r?.rejeitadas.length ?? 0) + (r?.incertasSemResposta.length ?? 0) + agendamentos.length + guiasAtrasadas.length;
  const ativas = empresas.filter((e) => e.ativa);
  const prontas = ativas.filter((e) => e.podeEmitir).length;
  const atencao = ativas.filter(precisaAtencao);

  return (
    <div className="space-y-6">


      <AcoesRapidas>
        {can("notas.emitir") && prontas > 0 && <AcaoRapida href="/notas/emitir" icone={FilePlus2} rotulo="Emitir nota" destaque />}
        {can("empresas.gerenciar") && <AcaoRapida href="/empresas?nova=1" icone={Building2} rotulo="Nova empresa" destaque={!can("notas.emitir") || prontas === 0} />}
        {can("notas.ver") && <AcaoRapida href="/agendamentos" icone={CalendarDays} rotulo="Agendamentos" />}
        {can("clientes.gerenciar") && <AcaoRapida href="/usuarios?tipo=cliente" icone={UserPlus} rotulo="Convidar cliente" />}
        <AcaoRapida href="/empresas" icone={Building2} rotulo="Ver empresas" />
        {can("auditoria.ver") && <AcaoRapida href="/auditoria" icone={History} rotulo="Auditoria" />}
        {can("conta.gerenciar") && <AcaoRapida href="/conta" icone={Settings} rotulo="Dados do escritório" />}
      </AcoesRapidas>
      {ativas.length === 0 ? (
        <Folha>
          <h2 className="font-titulo text-[22px] font-bold tracking-tight">Comece pela primeira empresa</h2>
          <p className="mt-2 max-w-prose text-muted-foreground">
            Cadastre a empresa pelo CNPJ, configure a atividade e envie o certificado. Depois, convide o cliente para emitir as notas pelo portal.
          </p>
        </Folha>
      ) : (
        <>
          {resumo.isError && <EstadoErro erro={resumo.error} onTentarNovamente={() => void resumo.refetch()} />}
          <section aria-labelledby="carteira-metricas">
            <h2 id="carteira-metricas" className="mb-2 text-sm font-semibold">
              {r ? `Carteira em ${mesPorExtenso(r.competencia)}` : "Carteira"}
            </h2>
            <div className={cn("grid gap-px overflow-hidden rounded-xl border bg-border", r ? "sm:grid-cols-2 xl:grid-cols-4" : "sm:grid-cols-2")}>
              {r && <IndicadorPainel titulo="Faturamento do mês" icone={CircleDollarSign} detalhe="Notas autorizadas da carteira">
                <Valor decimal={r.mes.faturamento} />
              </IndicadorPainel>}
              {r && <IndicadorPainel titulo="Notas autorizadas" icone={FileText}>{r.mes.notas}</IndicadorPainel>}
              <IndicadorPainel titulo="Prontas para emitir" icone={BadgeCheck} cor="verde" detalhe={plural(ativas.length, "empresa ativa na carteira", "empresas ativas na carteira")}>
                {prontas}
              </IndicadorPainel>
              <IndicadorPainel titulo="Empresas que pedem atenção" icone={Building2} cor={atencao.length ? "ambar" : "primaria"}>
                {atencao.length}
              </IndicadorPainel>
            </div>
          </section>

          <div className="grid items-start gap-4 xl:grid-cols-[minmax(0,1.6fr)_minmax(0,1fr)]">
            {r && <UltimasNotas notas={r.recentes} mostrarEmpresa />}
            <ParaFazerAgora resumo={plural(atencao.length + notasComProblema, "item", "itens")}>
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
                  detalhe={n.rejeicao?.erros[0]?.descricao ?? n.rejeicao?.mensagem ?? "A Receita recusou a nota."}
                  acao={{ rotulo: "Ver a nota", href: `/notas/${n.empresa?.id}/${n.id}` }}
                />
              ))}
              {atencao.length === 0 && notasComProblema === 0 ? (
                <TudoEmDia texto="Todas as empresas estão prontas e com certificado válido." />
              ) : (
                atencao.map((e) => (
                  <ItemParaFazer
                    key={e.id}
                    icone={e.pendencias.length > 0 ? ShieldAlert : KeyRound}
                    titulo={e.nomeExibicao}
                    detalhe={
                      e.pendencias[0]?.mensagem ??
                      (e.certificado ? `Certificado vence em ${formatarData(e.certificado.validoAte)} (${plural(e.certificado.diasParaVencer, "dia", "dias")}).` : "")
                    }
                    extra={<RequisitosEmpresa empresa={e} compacto />}
                    acao={{ rotulo: "Resolver", href: `/empresas/${e.id}` }}
                  />
                ))
              )}
            </ParaFazerAgora>

          </div>
          <AtividadesRecentes contaId={contaId} />
        </>
      )}
    </div>
  );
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

  const atividades = useQuery({
    queryKey: queryKeys.empresas.atividades(contaId, e?.id ?? 0),
    queryFn: () => empresaService.listarAtividades(contaId, e?.id ?? 0),
    enabled: contaId !== "" && e !== null,
  });

  const resumo = useQuery({
    queryKey: queryKeys.notas.resumoEmpresa(contaId, e?.id ?? 0),
    queryFn: () => notaService.resumoEmpresa(contaId, e?.id ?? 0),
    enabled: contaId !== "" && e !== null,
  });

  const filtrosUltimas = { empresaId: e?.id, perPage: 5 };
  const ultimas = useQuery({
    queryKey: queryKeys.notas.lista(contaId, filtrosUltimas),
    queryFn: () => notaService.listar(contaId, filtrosUltimas),
    enabled: contaId !== "" && e !== null,
  });

  const filtrosGuias = { empresaId: e?.id };
  const guias = useQuery({
    queryKey: queryKeys.guias.lista(contaId, filtrosGuias),
    queryFn: () => guiaService.listar(contaId, filtrosGuias),
    enabled: contaId !== "" && e !== null && can("guias.ver"),
  });
  // §7.5: atrasadas e as que vencem em até 30 dias.
  const guiasAPagar = (guias.data ?? []).filter((g) => g.situacao === "atrasada" || (g.situacao === "a_vencer" && diasAte(g.vencimento) <= DIAS_GUIA_A_PAGAR));

  if (!e) {
    return (
      <Folha>
        <h2 className="font-titulo text-[22px] font-bold tracking-tight">Sua empresa ainda não foi liberada</h2>
        <p className="mt-2 max-w-prose text-muted-foreground">O escritório de contabilidade libera o acesso à empresa. Fale com ele se já devia estar aqui.</p>
      </Folha>
    );
  }

  const telefone = escritorio.data?.telefone?.replace(/\D/g, "") ?? "";
  const whatsapp = telefone ? `https://wa.me/55${telefone}` : null;
  const certificadoVencendo = e.certificado !== null && !e.certificado.vencido && e.certificado.diasParaVencer <= DIAS_ALERTA_CERTIFICADO;
  // Com as duas etapas suspensas na API (só local), o painel não cobra a ativação.
  const cobrarDuasEtapas = !usuario?.duasEtapas.ativa && !usuario?.duasEtapas.suspensa;
  const padrao = atividades.data?.find((a) => a.padrao);
  const urlEmpresa = `/empresas/${e.id}`;
  const agendamentos = resumo.data?.agendamentosComFalha ?? [];

  return (
    <div className="space-y-6">


      <AcoesRapidas>
        {can("notas.emitir") && (e.podeEmitir ? (
          <AcaoRapida href="/notas/emitir" icone={FilePlus2} rotulo="Emitir nota fiscal" destaque />
        ) : (
          <AcaoRapida icone={FilePlus2} rotulo="Emitir nota fiscal" destaque desabilitada etiqueta="Configuração pendente" />
        ))}
        <AcaoRapida href="/notas" icone={FileText} rotulo="Notas fiscais" />
        <AcaoRapida href="/agendamentos" icone={CalendarDays} rotulo="Agendamentos" />
        <AcaoRapida href={`${urlEmpresa}?aba=textos`} icone={FileText} rotulo="Textos das notas" />
        <AcaoRapida href={`${urlEmpresa}?aba=certificado`} icone={KeyRound} rotulo="Certificado digital" />
        <AcaoRapida href={`${urlEmpresa}?aba=dados`} icone={Building2} rotulo="Dados da empresa" />
      </AcoesRapidas>

      {guiasAPagar.length > 0 && (
        <section aria-labelledby="titulo-guias-a-pagar" className="space-y-3">
          <h2 id="titulo-guias-a-pagar" className="font-titulo text-[20px] font-bold tracking-tight">
            Guias a pagar
          </h2>
          <ListaGuias contaId={contaId} guias={guiasAPagar} empresaId={e.id} />
        </section>
      )}

      {resumo.isError && <EstadoErro erro={resumo.error} onTentarNovamente={() => void resumo.refetch()} />}
      {resumo.data && <ResumoDoMes resumo={resumo.data} podeEmitir={e.podeEmitir && can("notas.emitir")} />}

      <div className="grid items-start gap-4 xl:grid-cols-[minmax(0,1.6fr)_minmax(0,1fr)]">
        {ultimas.data && <UltimasNotas notas={ultimas.data.payload} empresaId={e.id} />}
        <ParaFazerAgora resumo={plural(e.pendencias.length + agendamentos.length + (certificadoVencendo ? 1 : 0) + (cobrarDuasEtapas ? 1 : 0), "item", "itens")}>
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
          {certificadoVencendo && e.certificado && (
            <ItemParaFazer
              icone={KeyRound}
              titulo={`Certificado digital vence em ${plural(e.certificado.diasParaVencer, "dia", "dias")}`}
              detalhe={`Válido até ${formatarData(e.certificado.validoAte)}. Renove com a certificadora e mande o novo arquivo ao escritório.`}
              acao={whatsapp ? { rotulo: "Avisar o escritório", href: whatsapp, externo: true } : undefined}
            />
          )}
          {cobrarDuasEtapas && (
            <ItemParaFazer
              icone={ShieldCheck}
              titulo="Ative a verificação em duas etapas"
              detalhe="Protege o acesso às notas e ao certificado da empresa."
              acao={{ rotulo: "Ativar", href: "/seguranca" }}
            />
          )}
          {e.pendencias.length === 0 && agendamentos.length === 0 && guiasAPagar.length === 0 && !certificadoVencendo && !cobrarDuasEtapas && (
            <TudoEmDia texto="Nada pendente. A empresa está pronta para emitir." />
          )}
        </ParaFazerAgora>

      </div>

      <AtividadesRecentes contaId={contaId} empresaId={e.id} />

      <div className="grid gap-6 lg:grid-cols-[1.6fr_1fr]">
        <CartaoEmpresa empresa={e} />
        <Folha className="flex flex-col">
          <p className="rotulo-secao">Seu escritório</p>
          <p className="mt-2 font-titulo text-[20px] font-bold leading-tight tracking-tight">{escritorio.data?.nome ?? conta?.nome}</p>
          <div className="mt-auto flex flex-wrap gap-2 pt-5">
            {whatsapp && (
              <Button asChild size="sm" className="gap-1.5">
                <a href={whatsapp} target="_blank" rel="noopener noreferrer">
                  <MessageCircle className="h-4 w-4" aria-hidden="true" />
                  WhatsApp {formatarTelefone(telefone)}
                </a>
              </Button>
            )}
            {escritorio.data?.email && (
              <Button asChild size="sm" variant="outline" className="gap-1.5">
                <a href={`mailto:${escritorio.data.email}`}>
                  <Mail className="h-4 w-4" aria-hidden="true" />
                  E-mail
                </a>
              </Button>
            )}
          </div>
        </Folha>
      </div>

      <section aria-labelledby="titulo-empresa-numeros">
        <h2 id="titulo-empresa-numeros" className="rotulo-secao mb-3 px-1">
          Sua empresa
        </h2>
        <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
          <Indicador rotulo="Certificado digital" destaque={e.certificado && !e.certificado.vencido ? "ok" : "alerta"}>
            {e.certificado ? (
              <>
                <p className="num font-titulo text-[26px] font-bold leading-none tracking-tight">{formatarData(e.certificado.validoAte)}</p>
                <p className="mt-2 text-[13px] text-muted-foreground">
                  {e.certificado.vencido ? "Vencido" : `Válido por mais ${plural(e.certificado.diasParaVencer, "dia", "dias")}`}
                </p>
              </>
            ) : (
              <>
                <p className="font-titulo text-[22px] font-bold leading-none tracking-tight">Não enviado</p>
                <p className="mt-2 text-[13px] text-muted-foreground">O escritório envia o certificado A1.</p>
              </>
            )}
          </Indicador>
          <Indicador rotulo="Regime">
            <p className="font-titulo text-[22px] font-bold leading-none tracking-tight">Simples Nacional</p>
            <p className="mt-2 text-[13px] text-muted-foreground">{e.anexoSimples ? `Anexo ${e.anexoSimples}` : "Anexo ainda não informado"}</p>
          </Indicador>
          <Indicador rotulo="Atividade padrão">
            {padrao ? (
              <>
                <p className="line-clamp-2 font-titulo text-[17px] font-bold leading-tight tracking-tight">{padrao.descricao}</p>
                <p className="ident mt-2 text-[12px] text-muted-foreground">
                  cTribNac {padrao.codigoTributacaoNacional} · item {padrao.itemListaServico}
                </p>
              </>
            ) : (
              <>
                <p className="font-titulo text-[22px] font-bold leading-none tracking-tight">Nenhuma</p>
                <p className="mt-2 text-[13px] text-muted-foreground">O escritório cadastra o serviço.</p>
              </>
            )}
          </Indicador>
        </div>
      </section>
    </div>
  );
}

/** A empresa em foco: identificação, copiar CNPJ e o carimbo do estado. */
function CartaoEmpresa({ empresa: e }: { empresa: Empresa }) {
  const { toast } = useToast();

  const copiarCnpj = async () => {
    try {
      await navigator.clipboard.writeText(formatarCnpj(e.cnpj));
      toast({ title: "CNPJ copiado" });
    } catch {
      toast({ title: "Não foi possível copiar", variant: "destructive" });
    }
  };

  return (
    <Folha>
      <div className="flex flex-col gap-5 sm:flex-row sm:items-start sm:justify-between">
        <dl className="min-w-0 space-y-4">
          <div>
            <dt className="rotulo-secao">Razão social</dt>
            <dd className="mt-1.5 font-titulo text-[20px] font-bold leading-tight tracking-tight">{e.razaoSocial}</dd>
          </div>
          <div>
            <dt className="rotulo-secao">CNPJ</dt>
            <dd className="mt-1 flex flex-wrap items-center gap-2">
              <span className="ident text-[15px]">{formatarCnpj(e.cnpj)}</span>
              <Button type="button" variant="ghost" size="sm" className="h-7 gap-1.5 px-2 text-[13px]" onClick={() => void copiarCnpj()}>
                <Copy className="h-3.5 w-3.5" aria-hidden="true" />
                Copiar CNPJ
              </Button>
            </dd>
          </div>
        </dl>
        <div className="shrink-0 sm:pt-1">
          {e.podeEmitir ? (
            <Carimbo texto="Pronta para emitir" tinta="verde" giro={-6} animado />
          ) : (
            <Carimbo texto="Em configuração" tinta="ambar" giro={-6} detalhe={`falta ${e.pendencias.length}`} />
          )}
        </div>
      </div>
      <div className="mt-6 border-t border-dashed pt-5">
        <RequisitosEmpresa empresa={e} />
      </div>
    </Folha>
  );
}

/* ------------------------------------------------------------------ Peças */

function Folha({ children, className }: { children: ReactNode; className?: string }) {
  return <section className={cn("rounded-2xl border bg-card p-6 shadow-folha lg:p-7", className)}>{children}</section>;
}

function AcoesRapidas({ children }: { children: ReactNode }) {
  return (
    <nav aria-label="Ações rápidas" className="flex flex-wrap gap-2">
      {children}
    </nav>
  );
}

interface AcaoRapidaProps {
  href?: string;
  icone: typeof Building2;
  rotulo: string;
  destaque?: boolean;
  desabilitada?: boolean;
  etiqueta?: string;
}

function AcaoRapida({ href, icone: Icone, rotulo, destaque = false, desabilitada = false, etiqueta }: AcaoRapidaProps) {
  const classes = cn(
    "flex items-center gap-2 rounded-lg border px-3 py-2 text-[13px] font-semibold transition-colors",
    "focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring",
    destaque ? "border-primary bg-primary text-primary-foreground" : "bg-card text-foreground hover:border-primary/40 hover:bg-accent/50",
    desabilitada && "cursor-not-allowed opacity-70",
  );
  const miolo = (
    <>
      <span className={cn("flex h-6 w-6 shrink-0 items-center justify-center rounded-lg", destaque ? "bg-white/15" : "bg-secondary text-secondary-foreground")}>
        <Icone className="h-4 w-4" aria-hidden="true" />
      </span>
      <span className="min-w-0 flex-1 leading-tight">
        {rotulo}
        {etiqueta && <span className={cn("mt-0.5 block font-mono text-[10px] font-medium uppercase tracking-[0.1em]", destaque ? "text-primary-foreground/80" : "text-muted-foreground")}>{etiqueta}</span>}
      </span>
    </>
  );

  if (desabilitada || !href) {
    return (
      <span className={classes} aria-disabled="true">
        {miolo}
      </span>
    );
  }

  return (
    <Link to={href} className={classes}>
      {miolo}
    </Link>
  );
}

function PendenciasAgendamento({ agendamentos }: { agendamentos: AgendamentoNota[] }) {
  return agendamentos.map((agenda) => (
    <ItemParaFazer
      key={agenda.id}
      icone={CalendarDays}
      titulo={`Agendamento com falha de emissão · ${agenda.empresaNome}`}
      detalhe={agenda.falha ?? ""}
      acao={{
        rotulo: "Ver agendamentos",
        href: `/agendamentos?empresa=${agenda.empresaId}`,
      }}
    />
  ));
}

function ParaFazerAgora({ resumo, children }: { resumo: string; children: ReactNode }) {
  return (
    <section aria-labelledby="titulo-para-fazer" className="min-w-0 rounded-xl border bg-card">
      <div className="flex items-baseline justify-between gap-3 border-b px-4 py-4 sm:px-5">
        <h2 id="titulo-para-fazer" className="font-titulo text-lg font-semibold tracking-tight">
          Para fazer agora
        </h2>
        <span className="shrink-0 rounded-md bg-muted px-2 py-1 text-xs font-medium text-muted-foreground">{resumo}</span>
      </div>
      <ul className="divide-y">{children}</ul>
    </section>
  );
}

interface ItemParaFazerProps {
  icone: typeof Building2;
  titulo: string;
  detalhe: string;
  extra?: ReactNode;
  acao?: { rotulo: string; href: string; externo?: boolean };
}

function ItemParaFazer({ icone: Icone, titulo, detalhe, extra, acao }: ItemParaFazerProps) {
  return (
    <li className="flex flex-wrap items-center gap-x-3 gap-y-2 px-4 py-3 sm:px-5">
      <span className="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-warning/10 text-warning-texto">
        <Icone className="h-5 w-5" aria-hidden="true" />
      </span>
      <div className="min-w-0 flex-1 basis-36">
        <p className="font-semibold">{titulo}</p>
        <p className="mt-0.5 text-[13px] text-muted-foreground">{detalhe}</p>
      </div>
      {extra && <div className="max-sm:pl-14">{extra}</div>}
      {acao && (
        <Button asChild variant="outline" size="sm" className="shrink-0 gap-1.5 rounded-lg max-sm:ml-11">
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
    <li className="flex items-center gap-4 px-6 py-6 lg:px-7">
      <BadgeCheck className="size-6 shrink-0 text-success-texto" aria-label="Tudo em dia" />
      <p className="text-[14px] text-muted-foreground">{texto}</p>
    </li>
  );
}

function Indicador({ rotulo, destaque, children }: { rotulo: string; destaque?: "ok" | "alerta"; children: ReactNode }) {
  return (
    <div
      className={cn(
        "rounded-2xl border bg-card p-5 shadow-suave",
        destaque === "alerta" && "border-warning/40",
        destaque === "ok" && "border-success/30",
      )}
    >
      <p className="rotulo-secao mb-3">{rotulo}</p>
      {children}
    </div>
  );
}
