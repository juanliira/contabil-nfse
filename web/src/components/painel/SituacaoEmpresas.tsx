import { Link } from "react-router-dom";

import { AvatarIniciais } from "@/components/shared/AvatarIniciais";
import { cn } from "@/lib/utils";
import type { EmpresaLista } from "@/types";

export interface GrupoSituacao {
  nome: string;
  detalhe: string;
  empresas: EmpresaLista[];
  cor: "verde" | "laranja" | "azul" | "neutra";
  href: string;
}

const TRACO: Record<GrupoSituacao["cor"], string> = {
  verde: "stroke-success",
  laranja: "stroke-warning",
  azul: "stroke-destaque",
  neutra: "stroke-muted-foreground",
};

const CIRCUNFERENCIA = 88;

/** Situação da carteira em anéis (D19): quantas empresas em cada estado, de quantas. */
export function SituacaoEmpresas({ grupos, total }: { grupos: GrupoSituacao[]; total: number }) {
  return (
    <section aria-labelledby="titulo-situacao" className="space-y-3">
      <div className="flex items-center justify-between gap-3">
        <h2 id="titulo-situacao" className="text-[16px] font-semibold">Situação das empresas</h2>
        <span className="text-[13px] text-muted-foreground">{total === 1 ? "1 empresa ativa" : `${total} empresas ativas`}</span>
      </div>
      <ul className="grid overflow-hidden rounded-2xl border bg-card sm:grid-cols-2 2xl:grid-cols-4" role="list">
        {grupos.map((g) => {
          const n = g.empresas.length;
          const traco = total > 0 ? (CIRCUNFERENCIA * n) / total : 0;
          return (
            <li key={g.nome} className="-mb-px -mr-px border-b border-r">
              <Link to={g.href} className="flex items-center gap-3 p-4 transition-colors hover:bg-accent/40 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-ring">
                <svg viewBox="0 0 36 36" className="h-10 w-10 shrink-0" role="img" aria-label={`${n} de ${total}`}>
                  <circle cx="18" cy="18" r="14" fill="none" strokeWidth="3" className="stroke-trilho" />
                  {n > 0 && (
                    <circle cx="18" cy="18" r="14" fill="none" strokeWidth="3" strokeLinecap="round" className={TRACO[g.cor]} strokeDasharray={`${traco} ${CIRCUNFERENCIA}`} transform="rotate(-90 18 18)" />
                  )}
                  <text x="18" y="22.5" textAnchor="middle" className="fill-foreground text-[12px] font-semibold">{n}</text>
                </svg>
                <span className="min-w-0 flex-1">
                  <span className="block text-[14px] font-medium">{g.nome}</span>
                  <span className="block truncate text-[12px] text-muted-foreground">{g.detalhe}</span>
                </span>
                <span className="flex shrink-0" aria-hidden="true">
                  {g.empresas.slice(0, 3).map((e, i) => (
                    <AvatarIniciais key={e.id} nome={e.nomeExibicao} tamanho="sm" className={cn("h-6 w-6 border-2 border-card text-[9px]", i > 0 && "-ml-2")} />
                  ))}
                </span>
              </Link>
            </li>
          );
        })}
      </ul>
    </section>
  );
}
