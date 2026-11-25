import { Link } from "react-router-dom";
import { ArrowDownRight, ArrowUpRight, CircleDollarSign, FileCheck2, ReceiptText } from "lucide-react";

import { DasDoMes } from "@/components/painel/DasDoMes";
import { IndicadorPainel } from "@/components/painel/IndicadorPainel";
import { GraficoFaturamento } from "@/components/painel/GraficoFaturamento";
import { Valor } from "@/components/shared/Valor";
import { mesPorExtenso, variacao } from "@/lib/notas";
import type { ResumoEmpresa } from "@/types";

/**
 * O mês da empresa (D14): faturamento com a comparação ao mês anterior, o DAS
 * estimado e o histórico. Mês sem nota diz que não houve movimento.
 */
export function ResumoDoMes({ resumo, podeEmitir }: { resumo: ResumoEmpresa; podeEmitir: boolean }) {
  const nomeMes = mesPorExtenso(resumo.competencia);
  const delta = variacao(resumo.mes.faturamento, resumo.mesAnterior.faturamento);
  const semMovimento = resumo.mes.notas === 0;

  return (
    <section aria-labelledby="titulo-mes" className="space-y-4">
      <h2 id="titulo-mes" className="text-sm font-semibold">
        Resumo de {nomeMes}
      </h2>

      <div className="grid gap-px overflow-hidden rounded-xl border bg-border md:grid-cols-3">
        <IndicadorPainel titulo="Faturamento" icone={CircleDollarSign} detalhe={delta !== null ? (
          <span className="flex flex-wrap items-center gap-x-1">
            {delta >= 0 ? <ArrowUpRight className="size-4 text-success-texto" aria-hidden="true" /> : <ArrowDownRight className="size-4" aria-hidden="true" />}
            <span className={delta >= 0 ? "font-semibold text-success-texto" : "font-semibold"}>
              {delta >= 0 ? "+" : "−"}{Math.abs(delta).toLocaleString("pt-BR", { maximumFractionDigits: 0 })}%
            </span>
            em relação ao mês anterior
          </span>
        ) : "Sem faturamento no mês anterior"}>
          <Valor decimal={resumo.mes.faturamento} />
        </IndicadorPainel>
        <IndicadorPainel titulo="DAS estimado" icone={ReceiptText} cor="ambar"
          detalhe={resumo.das ? `Alíquota efetiva de ${Number(resumo.das.aliquotaEfetiva).toLocaleString("pt-BR", { maximumFractionDigits: 2 })}%` : semMovimento ? "Sem notas autorizadas no mês" : "Estimativa indisponível"}>
          {resumo.das ? <Valor decimal={resumo.das.impostoEstimado} /> : <span aria-label="Sem estimativa">—</span>}
        </IndicadorPainel>
        <IndicadorPainel titulo="Notas autorizadas" icone={FileCheck2} cor="verde"
          detalhe={<>Receita dos últimos 12 meses <Valor decimal={resumo.receita12Meses} className="text-sm" /></>}>
          {resumo.mes.notas}
        </IndicadorPainel>
      </div>

      {semMovimento && resumo.historico.every((m) => m.notas === 0) ? (
        <div className="rounded-xl border border-dashed bg-card p-6 text-[14px] text-muted-foreground">
          Ainda não houve movimento: o faturamento e o DAS aparecem aqui a partir da primeira nota autorizada.
          {podeEmitir && (
            <>
              {" "}
              <Link to="/notas/emitir" className="font-medium text-primary hover:underline">
                Emitir a primeira nota
              </Link>
            </>
          )}
        </div>
      ) : (
        <div className="grid items-start gap-4 xl:grid-cols-[minmax(0,1.6fr)_minmax(0,1fr)]">
          <div className="min-w-0 rounded-xl border bg-card p-4 sm:p-5">
            <h3 className="mb-8 font-titulo text-lg font-semibold tracking-tight">Faturamento dos últimos 6 meses</h3>
            <GraficoFaturamento historico={resumo.historico} />
          </div>
          <div className="min-w-0 rounded-xl border bg-card p-4 sm:p-5">
            <h3 className="mb-4 font-titulo text-lg font-semibold tracking-tight">O DAS de {nomeMes}</h3>
            {resumo.das ? <DasDoMes das={resumo.das} /> : <p className="text-[14px] text-muted-foreground">{semMovimento ? "Sem notas autorizadas no mês." : "Estimativa indisponível para este mês."}</p>}
          </div>
        </div>
      )}
    </section>
  );
}
