import { useEffect, useMemo, useState } from "react";
import { Link, useNavigate, useSearchParams } from "react-router-dom";
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { AlertTriangle, ArrowRight, ChevronDown, HardHat } from "lucide-react";

import { MainLayout } from "@/components/layout/MainLayout";
import { PageHeader } from "@/components/layout/PageHeader";
import { CampoDescricao } from "@/components/notas/CampoDescricao";
import { CamposEndereco } from "@/components/notas/CamposEndereco";
import { EstimativaImposto } from "@/components/notas/EstimativaImposto";
import { SeletorTomador, type TomadorTela } from "@/components/notas/SeletorTomador";
import { useReautenticacao } from "@/components/seguranca/useReautenticacao";
import { CampoErro } from "@/components/shared/CampoErro";
import { EstadoErro } from "@/components/shared/EstadoErro";
import { Button } from "@/components/ui/button";
import { Checkbox } from "@/components/ui/checkbox";
import { Collapsible, CollapsibleContent, CollapsibleTrigger } from "@/components/ui/collapsible";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Loading } from "@/components/ui/loading";
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from "@/components/ui/select";
import { Textarea } from "@/components/ui/textarea";
import { useAuth } from "@/contexts/AuthContext";
import { useEmpresaAtual } from "@/contexts/EmpresaAtualContext";
import { useErroApi } from "@/hooks/useErroApi";
import { decimalParaTexto, paraDecimal } from "@/lib/moeda";
import { novaReferencia } from "@/lib/notas";
import { ENDERECO_VAZIO, montarPedido, type EnderecoTela, type FormularioNota } from "@/lib/pedidoNota";
import { cnpjValido } from "@/lib/validations";
import { queryKeys } from "@/lib/queryKeys";
import { empresaService } from "@/services/empresaService";
import { agendamentoNotaService } from "@/services/agendamentoNotaService";
import { notaService } from "@/services/notaService";
import type { Empresa, EnderecoTomador, NotaFiscal, TomadorRecente } from "@/types";

const MOTIVOS_SUBSTITUICAO: [string, string][] = [
  ["99", "Outros (correção de valor, descrição ou tomador)"],
  ["01", "Desenquadramento do Simples Nacional"],
  ["02", "Enquadramento no Simples Nacional"],
  ["03", "Inclusão retroativa de imunidade ou isenção"],
  ["04", "Exclusão retroativa de imunidade ou isenção"],
  ["05", "Rejeição pelo tomador ou intermediário"],
];

const hoje = () => {
  const d = new Date();
  return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, "0")}-${String(d.getDate()).padStart(2, "0")}`;
};

function enderecoParaTela(e: EnderecoTomador | null | undefined): EnderecoTela {
  if (!e) return ENDERECO_VAZIO;
  return { cep: e.cep, logradouro: e.logradouro, numero: e.numero ?? "", bairro: e.bairro, complemento: e.complemento ?? "", municipioIbge: e.municipioIbge };
}

function formularioInicial(municipioPrestacaoIbge: string): FormularioNota {
  return {
    tomador: { tipo: "cnpj", documento: "", nome: "", email: "" },
    atividadeId: null,
    valorTexto: "",
    descricao: "",
    competencia: hoje(),
    municipioPrestacaoIbge,
    issRetido: false,
    enderecoTomador: ENDERECO_VAZIO,
    obraCno: "",
    obraEndereco: ENDERECO_VAZIO,
  };
}

/** Preenche com uma nota anterior (duplicar, substituir ou corrigir a recusada). */
function formularioDaNota(nota: NotaFiscal, municipioPadrao: string): FormularioNota {
  return {
    ...formularioInicial(nota.municipioPrestacaoIbge ?? municipioPadrao),
    tomador: nota.tomador
      ? { tipo: nota.tomador.tipo, documento: nota.tomador.documento, nome: nota.tomador.nome, email: nota.tomador.email ?? "" }
      : { tipo: "nenhum", documento: "", nome: "", email: "" },
    atividadeId: nota.atividade.id,
    valorTexto: decimalParaTexto(nota.valorServico),
    descricao: nota.descricao,
    issRetido: nota.issRetido,
  };
}

/**
 * T11: emitir nota em segundos (ESPECIFICACAO M4). Três campos no caminho comum
 * (tomador, valor, descrição); o resto vem da empresa ou fica recolhido.
 */
export default function EmitirNota() {
  const { conta, usuario } = useAuth();
  const contaId = conta?.externalId ?? "";
  const { empresas, empresaAtual } = useEmpresaAtual();
  const [params, setParams] = useSearchParams();
  const ehCliente = usuario?.tipo === "cliente";

  const empresaId = ehCliente ? empresaAtual?.id : Number(params.get("empresa")) || (empresas.length === 1 ? empresas[0].id : undefined);
  const empresa = useQuery({
    queryKey: queryKeys.empresas.detalhe(contaId, empresaId ?? 0),
    queryFn: () => empresaService.buscar(contaId, empresaId ?? 0),
    enabled: contaId !== "" && empresaId !== undefined,
  });

  return (
    <MainLayout>
      {!ehCliente && (
        <div className="mb-5 max-w-sm">
          <Label htmlFor="empresa-emissao" className="rotulo-secao">
            Empresa que emite
          </Label>
          <Select value={empresaId ? String(empresaId) : undefined} onValueChange={(v) => setParams(params.get("modo") === "recorrente" ? { empresa: v, modo: "recorrente" } : { empresa: v }, { replace: true })}>
            <SelectTrigger id="empresa-emissao" className="mt-2 h-11 bg-card">
              <SelectValue placeholder="Escolha a empresa" />
            </SelectTrigger>
            <SelectContent>
              {empresas.map((e) => (
                <SelectItem key={e.id} value={String(e.id)}>
                  {e.nomeExibicao}
                </SelectItem>
              ))}
            </SelectContent>
          </Select>
        </div>
      )}

      {empresaId === undefined && <PageHeader title="Emitir nota fiscal" subtitle="Escolha a empresa para começar." />}
      {empresa.isLoading && <Loading className="py-12" />}
      {empresa.isError && <EstadoErro erro={empresa.error} onTentarNovamente={() => void empresa.refetch()} />}
      {empresa.data && !empresa.data.podeEmitir && <EmpresaNaoPodeEmitir empresa={empresa.data} ehCliente={ehCliente} />}
      {empresa.data?.podeEmitir && <FormularioEmissao key={`${empresa.data.id}-${params.get("duplicar") ?? ""}-${params.get("substituir") ?? ""}`} contaId={contaId} empresa={empresa.data} />}
    </MainLayout>
  );
}

function EmpresaNaoPodeEmitir({ empresa, ehCliente }: { empresa: Empresa; ehCliente: boolean }) {
  return (
    <>
      <PageHeader eyebrow={empresa.nomeExibicao} title="Emitir nota fiscal" />
      <div className="max-w-2xl rounded-2xl border bg-card p-6 shadow-folha">
        <p className="flex items-center gap-2 font-titulo text-[18px] font-bold">
          <AlertTriangle className="h-5 w-5 text-warning-texto" aria-hidden="true" />
          Falta pouco para esta empresa emitir
        </p>
        <ul className="mt-4 space-y-2 text-[15px]">
          {empresa.pendencias.map((p) => (
            <li key={p.codigo} className="flex gap-2">
              <span aria-hidden="true" className="mt-2 h-1.5 w-1.5 shrink-0 rounded-full bg-warning" />
              {p.mensagem}
            </li>
          ))}
          {!empresa.ativa && <li>A empresa está desativada.</li>}
        </ul>
        <Button asChild variant="outline" className="mt-5 gap-2">
          <Link to={`/empresas/${empresa.id}`}>
            {ehCliente ? "Ver a empresa" : "Completar a configuração"}
            <ArrowRight className="h-4 w-4" aria-hidden="true" />
          </Link>
        </Button>
      </div>
    </>
  );
}

function FormularioEmissao({ contaId, empresa }: { contaId: string; empresa: Empresa }) {
  const navigate = useNavigate();
  const queryClient = useQueryClient();
  const mostrarErro = useErroApi();
  const { executar, dialogo } = useReautenticacao();
  const [params] = useSearchParams();
  const origemId = Number(params.get("substituir") || params.get("duplicar")) || null;
  const substituindo = params.has("substituir");
  const [recorrente, setRecorrente] = useState(params.get("modo") === "recorrente" && !substituindo);
  const [periodo, setPeriodo] = useState({ dia: String(new Date().getDate()), inicio: "", fim: "" });
  const [erroPeriodo, setErroPeriodo] = useState<string>();

  // Uma referência por abertura da tela (RN3): repetir o envio devolve a mesma nota.
  const [referencia] = useState(novaReferencia);
  const [form, setForm] = useState<FormularioNota>(() => formularioInicial(empresa.municipioIbge ?? ""));
  const [tentouEnviar, setTentouEnviar] = useState(false);
  const [avancado, setAvancado] = useState(false);
  const [motivoSubst, setMotivoSubst] = useState({ codigoMotivo: "99", motivo: "" });

  const atividades = useQuery({ queryKey: queryKeys.empresas.atividades(contaId, empresa.id), queryFn: () => empresaService.listarAtividades(contaId, empresa.id) });
  const textos = useQuery({ queryKey: queryKeys.empresas.textos(contaId, empresa.id), queryFn: () => empresaService.listarTextos(contaId, empresa.id) });
  const recentes = useQuery({ queryKey: queryKeys.notas.tomadores(contaId, empresa.id), queryFn: () => notaService.tomadores(contaId, empresa.id) });
  const cnpjTomador = form.tomador.tipo === "cnpj" ? form.tomador.documento : "";
  const precisaConsultarCnpj = cnpjValido(cnpjTomador) && form.tomador.nome.trim() === "";
  const consultaCnpj = useQuery({
    queryKey: queryKeys.notas.cnpjTomador(contaId, empresa.id, cnpjTomador),
    queryFn: ({ signal }) => notaService.consultarCnpjTomador(contaId, empresa.id, cnpjTomador, signal),
    enabled: precisaConsultarCnpj,
    retry: false,
    staleTime: 5 * 60_000,
  });

  useEffect(() => {
    const nome = consultaCnpj.data;
    if (!nome) return;

    setForm((atual) => {
      const { tomador } = atual;
      if (tomador.tipo !== "cnpj" || tomador.documento !== cnpjTomador || tomador.nome.trim() !== "") return atual;
      return { ...atual, tomador: { ...tomador, nome } };
    });
  }, [cnpjTomador, consultaCnpj.data]);

  const origem = useQuery({
    queryKey: queryKeys.notas.detalhe(contaId, origemId ?? 0),
    queryFn: () => notaService.buscar(contaId, empresa.id, origemId ?? 0),
    enabled: origemId !== null,
  });

  useEffect(() => {
    if (origem.data) setForm(formularioDaNota(origem.data, empresa.municipioIbge ?? ""));
  }, [origem.data, empresa.municipioIbge]);

  const atividade = useMemo(() => {
    const lista = atividades.data ?? [];
    return lista.find((a) => a.id === form.atividadeId) ?? lista.find((a) => a.padrao) ?? lista[0];
  }, [atividades.data, form.atividadeId]);

  const valorDecimal = paraDecimal(form.valorTexto);
  const mudar = (parcial: Partial<FormularioNota>) => setForm((f) => ({ ...f, ...parcial }));

  const escolherRecente = (t: TomadorRecente) => {
    setForm((f) => ({
      ...f,
      tomador: { tipo: t.tipo, documento: t.documento, nome: t.nome, email: t.email ?? "" },
      enderecoTomador: enderecoParaTela(t.endereco),
      // Sugestão da última nota para ele (M4), sem apagar o que a pessoa já digitou.
      valorTexto: f.valorTexto || (t.ultimaNota ? decimalParaTexto(t.ultimaNota.valorServico) : ""),
      descricao: f.descricao || (t.ultimaNota?.descricao ?? ""),
      atividadeId: f.atividadeId ?? t.ultimaNota?.atividadeId ?? null,
    }));
  };

  const validacao = montarPedido({
    ...form,
    atividadeId: atividade?.id ?? null,
    obraEndereco: { ...form.obraEndereco, municipioIbge: form.municipioPrestacaoIbge },
  }, referencia, { exigeObra: atividade?.exigeObra ?? false });
  const erros = tentouEnviar ? validacao.erros : {};

  const emitir = useMutation({
    mutationFn: async () => {
      const { pedido } = validacao;
      if (!pedido) throw new Error("FORMULARIO_INVALIDO");
      if (substituindo && origemId !== null) {
        return { nota: await executar(() => notaService.substituir(contaId, empresa.id, origemId, { ...pedido, ...motivoSubst, motivo: motivoSubst.motivo.trim() })) };
      }
      if (recorrente) {
        const diaDoMes = Number(periodo.dia);
        if (!Number.isInteger(diaDoMes) || diaDoMes < 1 || diaDoMes > 31 || (periodo.fim && periodo.fim < (periodo.inicio || hoje()))) {
          setErroPeriodo("Confira o dia da emissão e o período informado.");
          throw new Error("FORMULARIO_INVALIDO");
        }
        setErroPeriodo(undefined);
        const { competencia: _competencia, ...dados } = pedido;
        return { agenda: await executar(() => agendamentoNotaService.criar(contaId, empresa.id, {
          ...dados, diaDoMes, inicio: periodo.inicio || null, fim: periodo.fim || null,
        })) };
      }
      return { nota: await notaService.emitir(contaId, empresa.id, pedido) };
    },
    onSuccess: async (resultado) => {
      if (resultado.agenda) {
        await queryClient.invalidateQueries({ queryKey: ["agendamentos", contaId] });
        navigate(`/agendamentos?empresa=${empresa.id}`);
        return;
      }
      const nota = resultado.nota;
      await queryClient.invalidateQueries({ queryKey: queryKeys.notas.todos(contaId) });
      navigate(`/notas/${empresa.id}/${nota.id}`);
    },
    onError: (erro) => {
      if (erro instanceof Error && (erro.message === "FORMULARIO_INVALIDO" || erro.message === "Confirmação cancelada.")) return;
      mostrarErro(erro, { titulo: recorrente ? "O agendamento não foi salvo" : "A nota não foi enviada" });
    },
  });

  const motivoSubstInvalido = substituindo && motivoSubst.motivo.trim().length < 15;

  return (
    <>
      <PageHeader
        eyebrow={empresa.nomeExibicao}
        title={substituindo ? "Substituir nota" : recorrente ? "Agendar nota fiscal" : "Emitir nota fiscal"}
        subtitle={substituindo ? "A nota nova substitui a anterior, que fica marcada como substituída quando a nova for autorizada." : recorrente ? undefined : "Tomador, valor e descrição. O resto o escritório já configurou."}
      />
      {empresa.ambienteEmissao === "producao_restrita" && (
        <p className="mb-5 max-w-2xl rounded-xl border border-warning/40 bg-warning/10 px-4 py-2.5 text-[13.5px] text-warning-texto" role="note">
          Ambiente de testes da Receita: a nota não tem valor fiscal.
        </p>
      )}

      <form
        className="max-w-2xl space-y-6"
        noValidate
        onSubmit={(e) => {
          e.preventDefault();
          if (emitir.isPending) return;
          setTentouEnviar(true);
          emitir.mutate();
        }}
      >
        {!substituindo && (
          <div className="flex items-start gap-3 rounded-2xl border bg-card p-4">
            <Checkbox id="emissao-recorrente" checked={recorrente} onCheckedChange={(v) => setRecorrente(v === true)} disabled={emitir.isPending} />
            <Label htmlFor="emissao-recorrente" className="leading-snug">Agendamento recorrente</Label>
          </div>
        )}

        {recorrente && (
          <fieldset className="space-y-3 rounded-2xl border bg-card p-5">
            <legend className="px-1 text-sm font-medium">Emissão mensal</legend>
            <div className="grid gap-3 sm:grid-cols-3">
              <div className="space-y-1.5">
                <Label htmlFor="agenda-dia">Dia do mês</Label>
                <Input id="agenda-dia" type="number" min={1} max={31} value={periodo.dia} onChange={(e) => setPeriodo({ ...periodo, dia: e.target.value })} />
              </div>
              <div className="space-y-1.5">
                <Label htmlFor="agenda-inicio">Início (opcional)</Label>
                <Input id="agenda-inicio" type="date" value={periodo.inicio} onChange={(e) => setPeriodo({ ...periodo, inicio: e.target.value })} />
              </div>
              <div className="space-y-1.5">
                <Label htmlFor="agenda-fim">Fim (opcional)</Label>
                <Input id="agenda-fim" type="date" min={periodo.inicio || hoje()} value={periodo.fim} onChange={(e) => setPeriodo({ ...periodo, fim: e.target.value })} />
              </div>
            </div>
            <p className="text-sm text-muted-foreground">Em meses mais curtos, a emissão ocorre no último dia do mês.</p>
            <CampoErro mensagem={erroPeriodo} />
          </fieldset>
        )}

        <section className="rounded-2xl border bg-card p-5 shadow-folha sm:p-6">
          <SeletorTomador
            valor={form.tomador}
            onChange={(tomador: TomadorTela) => {
              const mudouCnpj = cnpjValido(cnpjTomador) && tomador.documento !== cnpjTomador;
              mudar({ tomador: mudouCnpj ? { ...tomador, nome: "" } : tomador });
            }}
            consultaCnpj={precisaConsultarCnpj ? (consultaCnpj.isFetching ? "buscando" : consultaCnpj.isError ? "indisponivel" : undefined) : undefined}
            recentes={recentes.data ?? []}
            onEscolherRecente={escolherRecente}
            erros={erros}
          />
        </section>

        <section className="space-y-5 rounded-2xl border bg-card p-5 shadow-folha sm:p-6">
          <p className="rotulo-secao">O serviço</p>

          {atividade && (
            <div className="space-y-1.5">
              <Label htmlFor="atividade">Atividade</Label>
              {(atividades.data?.length ?? 0) > 1 ? (
                <Select value={String(atividade.id)} onValueChange={(v) => mudar({ atividadeId: Number(v) })}>
                  <SelectTrigger id="atividade" className="h-11">
                    <SelectValue />
                  </SelectTrigger>
                  <SelectContent>
                    {atividades.data?.map((a) => (
                      <SelectItem key={a.id} value={String(a.id)}>
                        {a.descricao} · {a.itemListaServico}
                      </SelectItem>
                    ))}
                  </SelectContent>
                </Select>
              ) : (
                <p id="atividade" className="text-[15px]">
                  {atividade.descricao} <span className="ident text-muted-foreground">· {atividade.itemListaServico}</span>
                </p>
              )}
            </div>
          )}

          <div className="space-y-1.5">
            <Label htmlFor="valor">Valor do serviço</Label>
            <div className="relative">
              <span className="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-[15px] font-semibold text-muted-foreground">R$</span>
              <Input
                id="valor"
                inputMode="decimal"
                autoComplete="off"
                placeholder="0,00"
                value={form.valorTexto}
                onChange={(e) => mudar({ valorTexto: e.target.value.replace(/[^\d.,]/g, "") })}
                onBlur={() => valorDecimal && valorDecimal !== "0.00" && mudar({ valorTexto: decimalParaTexto(valorDecimal) })}
                aria-invalid={!!erros.valor}
                aria-describedby={erros.valor ? "erro-valor" : undefined}
                className="num h-12 pl-11 font-titulo text-[20px] font-bold"
              />
            </div>
            <CampoErro id="erro-valor" mensagem={erros.valor} />
          </div>

          <div className="space-y-1.5">
            <Label htmlFor="municipio-prestacao">Município da prestação (código IBGE)</Label>
            <Input id="municipio-prestacao" inputMode="numeric" maxLength={7} value={form.municipioPrestacaoIbge}
              onChange={(e) => mudar({ municipioPrestacaoIbge: e.target.value.replace(/[^0-9]/g, "") })}
              aria-invalid={!!erros.municipioPrestacao} aria-describedby={erros.municipioPrestacao ? "erro-municipio-prestacao" : undefined}
              className="ident h-11 max-w-xs" />
            <CampoErro id="erro-municipio-prestacao" mensagem={erros.municipioPrestacao} />
          </div>

          <EstimativaImposto contaId={contaId} empresaId={empresa.id} valor={valorDecimal} />

          <CampoDescricao valor={form.descricao} onChange={(descricao) => mudar({ descricao })} textos={textos.data?.textos ?? []} erro={erros.descricao} />

          {recorrente && (
            <div className="flex flex-wrap items-center gap-2" aria-label="Variáveis da descrição">
              <span className="text-sm text-muted-foreground">Inserir na descrição</span>
              {[["Mês", "{mes}"], ["Ano", "{ano}"], ["Mês anterior", "{mes_anterior}"], ["Competência", "{competencia}"]].map(([rotulo, variavel]) => (
                <Button key={variavel} type="button" variant="outline" size="sm"
                  disabled={form.descricao.length + variavel.length + 1 > 2000}
                  onClick={() => mudar({ descricao: [form.descricao.trimEnd(), variavel].filter(Boolean).join(" ") })}>
                  {rotulo}
                </Button>
              ))}
            </div>
          )}

          {atividade?.exigeObra && (
            <fieldset className="space-y-3 rounded-xl border border-dashed p-4">
              <legend className="flex items-center gap-1.5 px-1 text-[14px] font-medium">
                <HardHat className="h-4 w-4" aria-hidden="true" />
                Dados da obra
              </legend>
              <p className="text-[13px] text-muted-foreground">Serviço de construção: a Receita pede o CNO da obra ou, sem ele, o endereço dela.</p>
              <div className="space-y-1.5">
                <Label htmlFor="obra-cno">CNO da obra</Label>
                <Input id="obra-cno" inputMode="numeric" value={form.obraCno} onChange={(e) => mudar({ obraCno: e.target.value })} className="ident h-11 max-w-xs" />
              </div>
              {form.obraCno.replace(/\D/g, "") === "" && (
                <CamposEndereco prefixo="obra" valor={form.obraEndereco} onChange={(obraEndereco) => mudar({ obraEndereco })} municipioFixo={form.municipioPrestacaoIbge || undefined} />
              )}
              <CampoErro mensagem={erros.obra} />
            </fieldset>
          )}
        </section>

        <Collapsible open={avancado || !!erros.endereco} onOpenChange={setAvancado}>
          <CollapsibleTrigger asChild>
            <Button type="button" variant="ghost" className="h-auto gap-2 whitespace-normal px-2 py-2 text-left text-muted-foreground">
              <ChevronDown className={`h-4 w-4 shrink-0 transition-transform ${avancado ? "rotate-180" : ""}`} aria-hidden="true" />
              <span>Mais opções<span className="hidden sm:inline"> ({recorrente ? "ISS retido, endereço do tomador" : "competência, ISS retido, endereço do tomador"})</span></span>
            </Button>
          </CollapsibleTrigger>
          <CollapsibleContent className="mt-3 space-y-5 rounded-2xl border bg-card p-5 shadow-folha sm:p-6">
            {!recorrente && <div className="space-y-1.5">
              <Label htmlFor="competencia">Data da prestação (competência)</Label>
              <Input id="competencia" type="date" max={hoje()} value={form.competencia} onChange={(e) => mudar({ competencia: e.target.value })} className="h-11 max-w-[200px]" />
            </div>}
            {form.tomador.tipo !== "nenhum" && (
              <>
                <div className="flex items-start gap-3">
                  <Checkbox id="iss-retido" checked={form.issRetido} onCheckedChange={(v) => mudar({ issRetido: v === true })} className="mt-0.5" />
                  <Label htmlFor="iss-retido" className="font-normal leading-snug">
                    ISS retido pelo tomador
                    <span className="block text-[12.5px] text-muted-foreground">Só quando o tomador recolhe o ISS no lugar da empresa. Na dúvida, pergunte ao escritório.</span>
                  </Label>
                </div>
                <div className="space-y-2">
                  <p className="text-[14px] font-medium">
                    Endereço do tomador <span className="font-normal text-muted-foreground">{form.issRetido ? "(obrigatório com ISS retido)" : "(opcional)"}</span>
                  </p>
                  <CamposEndereco prefixo="tomador-endereco" valor={form.enderecoTomador} onChange={(enderecoTomador) => mudar({ enderecoTomador })} />
                  <CampoErro mensagem={erros.endereco} />
                </div>
              </>
            )}
          </CollapsibleContent>
        </Collapsible>

        {substituindo && (
          <section className="space-y-4 rounded-2xl border border-primary/30 bg-card p-5 shadow-folha sm:p-6">
            <p className="rotulo-secao">Por que substituir</p>
            <Select value={motivoSubst.codigoMotivo} onValueChange={(codigoMotivo) => setMotivoSubst((m) => ({ ...m, codigoMotivo }))}>
              <SelectTrigger className="h-11" aria-label="Motivo da substituição">
                <SelectValue />
              </SelectTrigger>
              <SelectContent>
                {MOTIVOS_SUBSTITUICAO.map(([codigo, rotulo]) => (
                  <SelectItem key={codigo} value={codigo}>
                    {rotulo}
                  </SelectItem>
                ))}
              </SelectContent>
            </Select>
            <div className="space-y-1.5">
              <Label htmlFor="motivo-subst">Justificativa</Label>
              <Textarea id="motivo-subst" rows={2} maxLength={255} value={motivoSubst.motivo} onChange={(e) => setMotivoSubst((m) => ({ ...m, motivo: e.target.value }))} />
              <p className="text-[12px] text-muted-foreground">De 15 a 255 caracteres. Vai para a Receita junto com a nota.</p>
            </div>
          </section>
        )}

        {/* No celular o botão fica fixo logo acima da barra de navegação inferior (60 px + área segura). */}
        <div className="sticky bottom-[calc(3.75rem+env(safe-area-inset-bottom))] z-20 -mx-4 border-t bg-background/95 px-4 py-3 backdrop-blur supports-[backdrop-filter]:bg-background/80 sm:static sm:mx-0 sm:border-0 sm:bg-transparent sm:p-0">
          <Button type="submit" size="lg" className="h-12 w-full gap-2 text-[16px] sm:w-auto" disabled={emitir.isPending || motivoSubstInvalido}>
            {emitir.isPending ? "Enviando…" : substituindo ? "Emitir nota substituta" : recorrente ? "Salvar agendamento" : "Emitir nota"}
          </Button>
        </div>
      </form>
      {dialogo}
    </>
  );
}
