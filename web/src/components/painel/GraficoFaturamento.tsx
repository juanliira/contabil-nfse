import { useState } from "react";

import { decimalParaTexto } from "@/lib/moeda";
import { cn } from "@/lib/utils";
import { mesAbreviado, mesPorExtenso } from "@/lib/notas";
import type { TotalMes } from "@/types";

type Mes = TotalMes & { competencia: string };

/** Teto do eixo num número limpo e próximo do máximo (as barras usam a altura). */
function tetoLimpo(maximo: number): number {
  if (maximo <= 0) return 1000;
  const ordem = 10 ** Math.floor(Math.log10(maximo));
  return [1, 1.2, 1.5, 2, 2.5, 3, 4, 5, 6, 8, 10].map((m) => m * ordem).find((v) => v >= maximo) ?? maximo;
}

/** "R$ 12 mil" no eixo; reais em cheio abaixo de 10 mil. */
function rotuloEixo(valor: number): string {
  if (valor >= 10_000) return `R$ ${Math.round(valor / 1000).toLocaleString("pt-BR")} mil`;
  return `R$ ${valor.toLocaleString("pt-BR")}`;
}

const ALTURA = 208;

/**
 * Faturamento dos últimos meses (D14): colunas finas de uma série, sem legenda (o
 * título diz o que é), valor só no mês atual, dica ao passar o mouse ou focar e a
 * mesma informação numa tabela para leitor de tela.
 */
export function GraficoFaturamento({ historico }: { historico: Mes[] }) {
  const [ativo, setAtivo] = useState<number | null>(null);
  const teto = tetoLimpo(Math.max(...historico.map((m) => Number(m.faturamento))));
  const atual = historico.length - 1;

  return (
    <figure className="m-0">
      <div className="relative" aria-hidden="true">
        {/* Grade: só o meio e o teto, finas e discretas. */}
        <div className="pointer-events-none absolute inset-x-0 top-0" style={{ height: ALTURA }}>
          {[1, 0.5].map((f) => (
            <div key={f} className="absolute inset-x-0 border-t border-border" style={{ top: ALTURA * (1 - f) }}>
              <span className="absolute -top-2.5 left-0 bg-card pr-2 text-[11px] text-muted-foreground">{rotuloEixo(teto * f)}</span>
            </div>
          ))}
          <div className="absolute inset-x-0 border-t border-border" style={{ top: ALTURA }} />
        </div>

        <div className="relative ml-16 grid items-end gap-0.5" style={{ height: ALTURA, gridTemplateColumns: `repeat(${historico.length}, minmax(0, 1fr))` }}>
          {historico.map((m, i) => {
            const valor = Number(m.faturamento);
            const altura = valor === 0 ? 0 : Math.max(3, (valor / teto) * ALTURA);
            return (
              <div
                key={m.competencia}
                className="relative flex h-full items-end justify-center"
                onMouseEnter={() => setAtivo(i)}
                onMouseLeave={() => setAtivo(null)}
              >
                {(i === atual || ativo === i) && valor > 0 && (
                  <span
                    // Nas pontas, o rótulo encosta na própria coluna para não sair do cartão.
                    className={cn(
                      "num absolute z-10 whitespace-nowrap rounded-md bg-popover px-1.5 py-0.5 text-[11.5px] font-semibold text-foreground shadow-sm",
                      i === atual ? "right-0" : i === 0 ? "left-0" : "left-1/2 -translate-x-1/2",
                    )}
                    style={{ bottom: altura + 6 }}
                  >
                    R$ {decimalParaTexto(m.faturamento)}
                    {ativo === i && <span className="ml-1 font-normal text-muted-foreground">· {m.notas} {m.notas === 1 ? "nota" : "notas"}</span>}
                  </span>
                )}
                <div
                  className={i === atual ? "w-full max-w-[34px] rounded-t-md bg-primary" : "w-full max-w-[34px] rounded-t-md bg-primary/45"}
                  style={{ height: altura }}
                />
              </div>
            );
          })}
        </div>
        <div className="ml-16 mt-2 grid gap-0.5" style={{ gridTemplateColumns: `repeat(${historico.length}, minmax(0, 1fr))` }}>
          {historico.map((m, i) => (
            <span key={m.competencia} className={i === atual ? "text-center text-[12px] font-semibold text-foreground" : "text-center text-[12px] text-muted-foreground"}>
              {mesAbreviado(m.competencia)}
            </span>
          ))}
        </div>
      </div>

      <table className="sr-only">
        <caption>Faturamento por mês (notas autorizadas)</caption>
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
              <th scope="row">
                {mesPorExtenso(m.competencia)} de {m.competencia.slice(0, 4)}
              </th>
              <td>R$ {decimalParaTexto(m.faturamento)}</td>
              <td>{m.notas}</td>
            </tr>
          ))}
        </tbody>
      </table>
    </figure>
  );
}
