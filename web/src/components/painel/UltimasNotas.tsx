import { Link } from "react-router-dom";
import { ArrowRight } from "lucide-react";

import { StatusNota } from "@/components/notas/StatusNota";
import { Valor } from "@/components/shared/Valor";
import { competenciaCurta } from "@/lib/notas";
import type { NotaFiscal } from "@/types";

/** As últimas notas com status (D14). Vazio diz que não há nota, sem número de exemplo. */
export function UltimasNotas({ notas, empresaId, mostrarEmpresa = false }: { notas: NotaFiscal[]; empresaId?: number; mostrarEmpresa?: boolean }) {
  return (
    <section aria-labelledby="titulo-ultimas-notas" className="rounded-2xl border bg-card shadow-folha">
      <div className="flex items-baseline justify-between gap-4 border-b px-6 py-4 lg:px-7">
        <h2 id="titulo-ultimas-notas" className="font-titulo text-[20px] font-bold tracking-tight">
          Últimas notas
        </h2>
        <Link to={empresaId ? `/notas?empresa=${empresaId}` : "/notas"} className="flex items-center gap-1 text-[13.5px] font-medium text-primary hover:underline">
          Ver todas
          <ArrowRight className="h-3.5 w-3.5" aria-hidden="true" />
        </Link>
      </div>
      {notas.length === 0 ? (
        <p className="px-6 py-6 text-[14px] text-muted-foreground lg:px-7">Nenhuma nota emitida ainda.</p>
      ) : (
        <ul className="divide-y">
          {notas.map((n) => (
            <li key={n.id}>
              <Link
                to={`/notas/${n.empresa?.id ?? empresaId}/${n.id}`}
                className="grid grid-cols-[minmax(0,1fr)_auto] items-center gap-x-4 gap-y-1 px-6 py-3 hover:bg-muted/50 focus-visible:bg-muted/50 focus-visible:outline-none sm:grid-cols-[minmax(0,1fr)_auto_auto] lg:px-7"
              >
                <span className="min-w-0">
                  <span className="block truncate text-[14.5px] font-medium">{n.tomador?.nome ?? "Sem tomador identificado"}</span>
                  <span className="block truncate text-[12.5px] text-muted-foreground">
                    {n.numeroNfse ? `Nº ${n.numeroNfse}` : `DPS ${n.numeroDps}`} · {competenciaCurta(n.competencia)}
                    {mostrarEmpresa && n.empresa ? ` · ${n.empresa.nome}` : ""}
                  </span>
                </span>
                <Valor decimal={n.valorServico} className="justify-self-end text-[16px]" />
                <span className="col-span-2 justify-self-start sm:col-span-1 sm:justify-self-end">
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
