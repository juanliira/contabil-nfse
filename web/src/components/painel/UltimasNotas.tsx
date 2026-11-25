import { Link } from "react-router-dom";
import { ArrowRight, FileText } from "lucide-react";

import { StatusNota } from "@/components/notas/StatusNota";
import { Valor } from "@/components/shared/Valor";
import { competenciaCurta } from "@/lib/notas";
import type { NotaFiscal } from "@/types";

/** As últimas notas com status (D14). Vazio diz que não há nota, sem número de exemplo. */
export function UltimasNotas({ notas, empresaId, mostrarEmpresa = false }: { notas: NotaFiscal[]; empresaId?: number; mostrarEmpresa?: boolean }) {
  return (
    <section aria-labelledby="titulo-ultimas-notas" className="min-w-0 overflow-hidden rounded-xl border bg-card">
      <div className="flex items-baseline justify-between gap-3 border-b px-4 py-4 sm:px-5">
        <h2 id="titulo-ultimas-notas" className="font-titulo text-lg font-semibold tracking-tight">
          Últimas notas
        </h2>
        <Link to={empresaId ? `/notas?empresa=${empresaId}` : "/notas"} className="flex shrink-0 items-center gap-1 text-[13.5px] font-medium text-primary hover:underline">
          Ver todas
          <ArrowRight className="h-3.5 w-3.5" aria-hidden="true" />
        </Link>
      </div>
      {notas.length === 0 ? (
        <p className="px-6 py-6 text-[14px] text-muted-foreground lg:px-7">Nenhuma nota emitida ainda.</p>
      ) : (
        <ul className="divide-y" aria-label="Últimas notas">
          {notas.map((n) => (
            <li key={n.id}>
              <Link
                to={`/notas/${n.empresa?.id ?? empresaId}/${n.id}`}
                className="grid grid-cols-[minmax(0,1fr)_auto] items-center gap-x-3 gap-y-2 px-4 py-3 transition-colors hover:bg-muted/50 focus-visible:bg-muted/50 focus-visible:outline-none sm:grid-cols-[minmax(0,1fr)_auto_minmax(5rem,auto)] sm:px-5"
              >
                <span className="flex min-w-0 items-center gap-2.5">
                  <span className="hidden size-8 shrink-0 items-center justify-center rounded-lg bg-secondary text-secondary-foreground sm:flex">
                    <FileText className="size-4" aria-hidden="true" />
                  </span>
                  <span className="min-w-0">
                    <span className="block truncate text-[14.5px] font-medium">{n.tomador?.nome ?? "Sem tomador identificado"}</span>
                    <span className="block truncate text-[12.5px] text-muted-foreground">
                      {n.numeroNfse ? `Nº ${n.numeroNfse}` : `DPS ${n.numeroDps}`} · {competenciaCurta(n.competencia)}
                      {mostrarEmpresa && n.empresa ? ` · ${n.empresa.nome}` : ""}
                    </span>
                  </span>
                </span>
                <Valor decimal={n.valorServico} className="justify-self-end text-[16px] sm:col-start-3 sm:row-start-1" />
                <span className="col-start-2 justify-self-end sm:row-start-1">
                  <StatusNota status={n.status} />
                </span>
              </Link>
            </li>
          ))}
        </ul>
      )}
    </section>
  );
}
