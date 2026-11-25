import type { ReactNode } from "react";
import { Link } from "react-router-dom";
import { useQuery } from "@tanstack/react-query";
import {
  ArrowRight,
  Building2,
  Copy,
  FilePlus2,
  FileText,
  History,
  KeyRound,
  Mail,
  MessageCircle,
  Settings,
  ShieldAlert,
  ShieldCheck,
  UserPlus,
  XCircle,
  RefreshCw,
} from "lucide-react";

import { RequisitosEmpresa } from "@/components/empresas/RequisitosEmpresa";
import { ResumoDoMes } from "@/components/painel/ResumoDoMes";
import { UltimasNotas } from "@/components/painel/UltimasNotas";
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
import { formatarData } from "@/lib/datas";
import { primeiroNome, saudacao } from "@/lib/formatos";
import { mesPorExtenso } from "@/lib/notas";
import { queryKeys } from "@/lib/queryKeys";
import { cn } from "@/lib/utils";
import { formatarCnpj, formatarTelefone } from "@/lib/validations";
import { contaService } from "@/services/contaService";
import { empresaService } from "@/services/empresaService";
import { notaService } from "@/services/notaService";
import type { Empresa } from "@/types";

const DIAS_ALERTA_CERTIFICADO = 30;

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
  const { carregando, erro, tentarNovamente } = useEmpresaAtual();
  const doEscritorio = usuario?.tipo === "escritorio";

  return (
    <MainLayout>
      <PageHeader
        eyebrow={conta?.nome}
        title={doEscritorio ? "Resumo do escritório" : "Resumo da empresa"}
        subtitle={`${saudacao()}, ${primeiroNome(usuario?.nome ?? "")}. ${doEscritorio ? "Veja o que a carteira precisa hoje." : "Veja o que já está pronto e o que falta."}`}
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
  const notasComProblema = (r?.rejeitadas.length ?? 0) + (r?.incertasSemResposta.length ?? 0);
  const ativas = empresas.filter((e) => e.ativa);
  const prontas = ativas.filter((e) => e.podeEmitir).length;
  const atencao = ativas.filter(precisaAtencao);

  return (
    <div className="space-y-6">
      <AcoesRapidas>
        {can("notas.emitir") && prontas > 0 && <AcaoRapida href="/notas/emitir" icone={FilePlus2} rotulo="Emitir nota" destaque />}
        {can("empresas.gerenciar") && <AcaoRapida href="/empresas?nova=1" icone={Building2} rotulo="Nova empresa" destaque={!can("notas.emitir") || prontas === 0} />}
        {can("notas.ver") && <AcaoRapida href="/notas" icone={FileText} rotulo="Notas fiscais" />}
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
          {/* A carteira numa frase: os números são o assunto, a frase dá o sentido. */}
          <Folha>
            <p className="rotulo-secao">Carteira</p>
            <p className="mt-3 max-w-3xl font-titulo text-[24px] font-semibold leading-snug tracking-[-0.02em] lg:text-[30px]">
              <span className="num">{plural(ativas.length, "empresa atendida", "empresas atendidas")}</span>.{" "}
              <span className="num text-success-texto">{prontas}</span> {prontas === 1 ? "pronta" : "prontas"} para emitir
              {atencao.length > 0 ? (
                <>
                  , <span className="num text-warning-texto">{atencao.length}</span> {atencao.length === 1 ? "precisa" : "precisam"} de você.
                </>
              ) : (
                <>, nenhuma pendência.</>
              )}
            </p>
            {r && (
              <p className="mt-4 border-t border-dashed pt-4 text-[15px] text-muted-foreground">
                Em {mesPorExtenso(r.competencia)}: <span className="num font-semibold text-foreground">{plural(r.mes.notas, "nota autorizada", "notas autorizadas")}</span>, somando{" "}
                <Valor decimal={r.mes.faturamento} className="text-[17px] text-foreground" />.
              </p>
            )}
          </Folha>

          <ParaFazerAgora resumo={plural(atencao.length + notasComProblema, "item", "itens")}>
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

          {r && <UltimasNotas notas={r.recentes} mostrarEmpresa />}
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

  return (
    <div className="space-y-6">
      <div className="grid gap-6 lg:grid-cols-[1.6fr_1fr]">
        <CartaoEmpresa empresa={e} />
        <Folha className="flex flex-col">
          <p className="rotulo-secao">Seu escritório</p>
          <p className="mt-2 font-titulo text-[20px] font-bold leading-tight tracking-tight">{escritorio.data?.nome ?? conta?.nome}</p>
          <p className="mt-1 text-[14px] text-muted-foreground">Cuida da sua contabilidade, do certificado e das guias.</p>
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

      <AcoesRapidas>
        {can("notas.emitir") && (e.podeEmitir ? (
          <AcaoRapida href="/notas/emitir" icone={FilePlus2} rotulo="Emitir nota fiscal" destaque />
        ) : (
          <AcaoRapida icone={FilePlus2} rotulo="Emitir nota fiscal" destaque desabilitada etiqueta="Configuração pendente" />
        ))}
        <AcaoRapida href="/notas" icone={FileText} rotulo="Notas fiscais" />
        <AcaoRapida href={`${urlEmpresa}?aba=textos`} icone={FileText} rotulo="Textos das notas" />
        <AcaoRapida href={`${urlEmpresa}?aba=certificado`} icone={KeyRound} rotulo="Certificado digital" />
        <AcaoRapida href={`${urlEmpresa}?aba=dados`} icone={Building2} rotulo="Dados da empresa" />
      </AcoesRapidas>

      {resumo.isError && <EstadoErro erro={resumo.error} onTentarNovamente={() => void resumo.refetch()} />}
      {resumo.data && <ResumoDoMes resumo={resumo.data} podeEmitir={e.podeEmitir && can("notas.emitir")} />}

      <ParaFazerAgora resumo={plural(e.pendencias.length + (certificadoVencendo ? 1 : 0) + (cobrarDuasEtapas ? 1 : 0), "item", "itens")}>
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
        {e.pendencias.length === 0 && !certificadoVencendo && !cobrarDuasEtapas && <TudoEmDia texto="Nada pendente. A empresa está pronta para emitir." />}
      </ParaFazerAgora>

      {ultimas.data && <UltimasNotas notas={ultimas.data.payload} empresaId={e.id} />}

      <section aria-labelledby="titulo-empresa-numeros">
        <h2 id="titulo-empresa-numeros" className="rotulo-secao mb-3 px-1">
          Sua empresa
        </h2>
        <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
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
          <Indicador rotulo="Receita dos últimos 12 meses">
            <Valor decimal={resumo.data?.receita12Meses ?? e.receitaInicial12m} className="text-[28px]" />
            <p className="mt-2 text-[13px] text-muted-foreground">Base da alíquota do Simples: notas autorizadas e a receita anterior informada pelo escritório.</p>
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
    <nav aria-label="Ações rápidas" className="grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-5">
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
    "flex items-center gap-3 rounded-xl border px-4 py-3.5 text-[14px] font-semibold transition-colors",
    "focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring",
    destaque ? "border-primary bg-primary text-primary-foreground" : "bg-card text-foreground hover:border-primary/40 hover:bg-accent/50",
    desabilitada && "cursor-not-allowed opacity-70",
  );
  const miolo = (
    <>
      <span className={cn("flex h-8 w-8 shrink-0 items-center justify-center rounded-lg", destaque ? "bg-white/15" : "bg-secondary text-secondary-foreground")}>
        <Icone className="h-[18px] w-[18px]" aria-hidden="true" />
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

function ParaFazerAgora({ resumo, children }: { resumo: string; children: ReactNode }) {
  return (
    <section aria-labelledby="titulo-para-fazer" className="rounded-2xl border bg-card shadow-folha">
      <div className="flex items-baseline justify-between gap-4 border-b px-6 py-4 lg:px-7">
        <h2 id="titulo-para-fazer" className="font-titulo text-[20px] font-bold tracking-tight">
          Para fazer agora
        </h2>
        <span className="rotulo-secao num">{resumo}</span>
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
    <li className="flex flex-wrap items-center gap-x-4 gap-y-3 px-6 py-4 lg:px-7">
      <span className="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-warning/10 text-warning-texto">
        <Icone className="h-5 w-5" aria-hidden="true" />
      </span>
      <div className="min-w-0 flex-1 basis-48">
        <p className="font-semibold">{titulo}</p>
        <p className="mt-0.5 text-[13px] text-muted-foreground">{detalhe}</p>
      </div>
      {extra && <div className="max-sm:pl-14">{extra}</div>}
      {acao && (
        <Button asChild variant="outline" size="sm" className="shrink-0 gap-1.5 rounded-full max-sm:ml-14">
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
      <Carimbo texto="Tudo em dia" tinta="verde" tamanho="pequeno" giro={-5} />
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
