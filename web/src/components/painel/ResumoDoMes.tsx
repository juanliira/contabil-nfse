import { Link } from "react-router-dom";
import { ArrowDownRight, ArrowUpRight } from "lucide-react";

import { DasDoMes } from "@/components/painel/DasDoMes";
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
      <h2 id="titulo-mes" className="rotulo-secao px-1">
        Em {nomeMes}
      </h2>

      <div className="grid gap-4 sm:grid-cols-3">
        <div className="rounded-2xl border bg-card p-5 shadow-suave">
          <p className="rotulo-secao mb-3">Faturamento</p>
          <Valor decimal={resumo.mes.faturamento} className="text-[30px]" />
          {delta !== null ? (
            <p className="mt-2 flex items-center gap-1 text-[13px] text-muted-foreground">
              {delta >= 0 ? <ArrowUpRight className="h-4 w-4 text-success-texto" aria-hidden="true" /> : <ArrowDownRight className="h-4 w-4" aria-hidden="true" />}
              <span className={delta >= 0 ? "font-medium text-success-texto" : "font-medium"}>
                {delta >= 0 ? "+" : "−"}
                {Math.abs(delta).toLocaleString("pt-BR", { maximumFractionDigits: 0 })}%
              </span>
              em relação a {mesPorExtenso(resumo.historico[resumo.historico.length - 2]?.competencia ?? "")}
            </p>
          ) : (
            <p className="mt-2 text-[13px] text-muted-foreground">Sem nota no mês anterior para comparar.</p>
          )}
        </div>
        <div className="rounded-2xl border bg-card p-5 shadow-suave">
          <p className="rotulo-secao mb-3">DAS estimado</p>
          {resumo.das ? <Valor decimal={resumo.das.impostoEstimado} className="text-[30px]" /> : <p className="font-titulo text-[22px] font-bold">Nada a pagar</p>}
          <p className="mt-2 text-[13px] text-muted-foreground">
            {resumo.das ? `Alíquota efetiva de ${Number(resumo.das.aliquotaEfetiva).toLocaleString("pt-BR", { maximumFractionDigits: 2 })}%` : `Sem nota autorizada em ${nomeMes}.`}
          </p>
        </div>
        <div className="rounded-2xl border bg-card p-5 shadow-suave">
          <p className="rotulo-secao mb-3">Notas autorizadas</p>
          <p className="num font-titulo text-[30px] font-bold leading-none">{resumo.mes.notas}</p>
          <p className="mt-2 text-[13px] text-muted-foreground">
            Receita dos últimos 12 meses: R$ {Number(resumo.receita12Meses).toLocaleString("pt-BR", { minimumFractionDigits: 2, maximumFractionDigits: 2 })}
          </p>
        </div>
      </div>

      {semMovimento && resumo.historico.every((m) => m.notas === 0) ? (
        <div className="rounded-2xl border border-dashed bg-card p-6 text-[14px] text-muted-foreground">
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
        <div className="grid items-start gap-4 lg:grid-cols-[minmax(0,1.3fr)_minmax(0,1fr)]">
          <div className="rounded-2xl border bg-card p-5 shadow-folha lg:p-6">
            <p className="mb-5 font-titulo text-[17px] font-bold tracking-tight">Faturamento dos últimos 6 meses</p>
            <GraficoFaturamento historico={resumo.historico} />
          </div>
          <div className="rounded-2xl border bg-card p-5 shadow-folha lg:p-6">
            <p className="mb-4 font-titulo text-[17px] font-bold tracking-tight">O DAS de {nomeMes}</p>
            {resumo.das ? <DasDoMes das={resumo.das} /> : <p className="text-[14px] text-muted-foreground">Sem nota autorizada em {nomeMes}, não há DAS a estimar.</p>}
          </div>
        </div>
      )}
    </section>
  );
}
