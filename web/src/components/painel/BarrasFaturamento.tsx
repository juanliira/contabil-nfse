import { ArrowDown, ArrowUp } from "lucide-react";

import { valorCompacto, decimalParaTexto } from "@/lib/moeda";
import { mesAbreviado, mesPorExtenso, variacao } from "@/lib/notas";
import { cn } from "@/lib/utils";
import type { TotalMes } from "@/types";

type Mes = TotalMes & { competencia: string };

/**
 * Faturamento dos últimos meses em barras com hachura (D19): o mês atual em azul,
 * os anteriores neutros, a média tracejada. Mesmos dados numa tabela para leitor de tela.
 */
export function BarrasFaturamento({ historico, titulo, subtitulo }: { historico: Mes[]; titulo: string; subtitulo: string }) {
  const valores = historico.map((m) => Number(m.faturamento));
  const maior = Math.max(...valores, 0);
  const media = valores.reduce((a, b) => a + b, 0) / (valores.length || 1);
  const atual = historico[historico.length - 1];
  const anterior = historico[historico.length - 2];
  const delta = atual && anterior ? variacao(atual.faturamento, anterior.faturamento) : null;
  const vazio = maior === 0;

  return (
    <section aria-labelledby="titulo-faturamento" className="flex min-w-0 flex-col rounded-2xl border bg-card p-5">
      <div className="flex items-start justify-between gap-3">
        <div className="min-w-0">
          <h2 id="titulo-faturamento" className="text-[15px] font-semibold">{titulo}</h2>
          <p className="text-[12.5px] text-muted-foreground">{subtitulo}</p>
        </div>
        {!vazio && (
          <span className="flex shrink-0 items-center gap-1.5 rounded-lg border px-2.5 py-1 text-[12px] text-muted-foreground">
            <span aria-hidden="true" className="w-3 border-t border-dashed border-muted-foreground" />
            Média {valorCompacto(media.toFixed(2))}
          </span>
        )}
      </div>

      {vazio ? (
        <p className="mt-6 rounded-xl border border-dashed p-6 text-center text-[13.5px] text-muted-foreground">
          Sem nota autorizada nos últimos {historico.length} meses.
        </p>
      ) : (
        <>
          <div className="relative mt-5 grid h-[230px] gap-2.5" style={{ gridTemplateColumns: `repeat(${historico.length}, minmax(0, 1fr))` }} aria-hidden="true">
            <div className="pointer-events-none absolute inset-x-0 z-10 border-t border-dashed border-muted-foreground/60" style={{ bottom: `${(media / maior) * 100}%` }} />
            {historico.map((m, i) => {
              const ehAtual = i === historico.length - 1;
              const altura = maior > 0 ? Math.max((Number(m.faturamento) / maior) * 100, Number(m.faturamento) > 0 ? 6 : 0) : 0;
              return (
                <div key={m.competencia} className="hachura relative flex flex-col justify-end overflow-visible rounded-[10px]">
                  {ehAtual && delta !== null && (
                    <span className="absolute -top-1 left-1/2 z-20 flex -translate-x-1/2 -translate-y-full items-center gap-0.5 rounded-full border bg-card px-2 py-0.5 text-[11px] font-semibold">
                      {delta >= 0 ? <ArrowUp className="h-3 w-3" /> : <ArrowDown className="h-3 w-3" />}
                      {Math.abs(delta).toLocaleString("pt-BR", { maximumFractionDigits: 0 })}%
                    </span>
                  )}
                  {altura > 0 && (
                    // Sem valor dentro da barra: a coluna é estreita demais. O mês atual está no indicador e todos na tabela sr-only.
                    <div className={cn("rounded-[10px]", ehAtual ? "bg-destaque" : "bg-foreground/15")} style={{ height: `${altura}%` }} />
                  )}
                </div>
              );
            })}
          </div>
          <div className="mt-2.5 grid gap-2.5 text-center text-[12px] text-muted-foreground" style={{ gridTemplateColumns: `repeat(${historico.length}, minmax(0, 1fr))` }} aria-hidden="true">
            {historico.map((m) => (
              <span key={m.competencia} className="capitalize">{mesAbreviado(m.competencia)}</span>
            ))}
          </div>
          <table className="sr-only">
            <caption>{titulo}</caption>
            <thead>
              <tr>
                <th scope="col">Mês</th>
                <th scope="col">Faturamento</th>
                <th scope="col">Notas</th>
              </tr>
            </thead>
            <tbody>
              {historico.map((m) => (
                <tr key={m.competencia}>
                  <th scope="row">{mesPorExtenso(m.competencia)}</th>
                  <td>R$ {decimalParaTexto(m.faturamento)}</td>
                  <td>{m.notas}</td>
                </tr>
              ))}
            </tbody>
          </table>
        </>
      )}
    </section>
  );
}
