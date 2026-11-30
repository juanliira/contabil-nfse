import type { ReactNode } from "react";
import { Link } from "react-router-dom";
import { BadgeCheck, CalendarClock, KeyRound, Pencil, Receipt } from "lucide-react";

import { itemDaPagina } from "@/components/layout/navegacao";
import { useAuth } from "@/contexts/AuthContext";
import { decimalParaTexto } from "@/lib/moeda";
import { formatarData } from "@/lib/datas";
import { iniciais } from "@/lib/formatos";
import { mesPorExtenso } from "@/lib/notas";
import { cn } from "@/lib/utils";
import { formatarCnpj } from "@/lib/validations";
import { usePermissao } from "@/hooks/usePermissao";
import type { EmpresaLista, ResumoEmpresa } from "@/types";

export interface Proximo {
  id: string;
  titulo: string;
  quando: string;
  tipo: "guia" | "certificado" | "agendamento";
  href: string;
}

const ICONES = { guia: Receipt, certificado: KeyRound, agendamento: CalendarClock };
const CORES = {
  guia: "text-destaque-texto",
  certificado: "text-warning-texto",
  agendamento: "text-success-texto",
};

function Bloco({ rotulo, children }: { rotulo: string; children: ReactNode }) {
  return (
    <div className="rounded-2xl border bg-card p-3.5">
      <p className="text-[12.5px] text-muted-foreground">{rotulo}</p>
      <p className="mt-0.5 truncate text-[15px] font-semibold">{children}</p>
    </div>
  );
}

/**
 * Coluna da empresa em foco (D19): banner, identificação, ações, regime, certificado,
 * DAS estimado do mês e os próximos vencimentos. Tudo do que a API devolve.
 */
export function EmpresaEmFoco({ empresa: e, resumo, proximos, seletor }: { empresa: EmpresaLista; resumo?: ResumoEmpresa; proximos: Proximo[]; seletor?: ReactNode }) {
  const { can } = usePermissao();
  const { usuario } = useAuth();
  const das = resumo?.das ?? null;

  return (
    <div className="flex flex-col gap-4">
      {seletor}
      <div className="relative h-[132px] rounded-2xl bg-[linear-gradient(115deg,#F5D0FE_0%,#C7D2FE_32%,#A5F3FC_55%,#FBCFE8_78%,#FDE68A_100%)]">
        {can("empresas.gerenciar") && (
          <Link
            to={`/empresas/${e.id}?aba=dados`}
            aria-label="Editar dados da empresa"
            className="absolute right-3 top-3 flex h-9 w-9 items-center justify-center rounded-[10px] bg-white/75 text-zinc-900 transition-colors hover:bg-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
          >
            <Pencil className="h-4 w-4" aria-hidden="true" />
          </Link>
        )}
        <span aria-hidden="true" className="absolute -bottom-9 left-5 flex h-[84px] w-[84px] items-center justify-center rounded-full border-4 border-background bg-zinc-900 text-[26px] font-bold text-white">
          {iniciais(e.nomeExibicao)}
        </span>
      </div>

      <div className="px-1 pt-8">
        <h2 className="flex items-center gap-2 text-[20px] font-semibold leading-tight tracking-[-0.01em]">
          <span className="min-w-0 truncate">{e.nomeExibicao}</span>
          {e.podeEmitir && <BadgeCheck className="h-5 w-5 shrink-0 text-destaque" aria-label="Pronta para emitir" />}
        </h2>
        <p className="mt-1 flex flex-wrap items-center gap-2 text-[13.5px] text-muted-foreground">
          <span className="ident">{formatarCnpj(e.cnpj)}</span>
          <span className={cn("rounded-full px-2 py-0.5 text-[12px] font-medium", e.podeEmitir ? "bg-success/15 text-success-texto" : "bg-warning/15 text-warning-texto")}>
            {e.podeEmitir ? "Pronta para emitir" : `Em configuração · falta ${e.pendencias.length}`}
          </span>
        </p>
      </div>

      <div className="grid grid-cols-3 gap-2">
        {can("notas.emitir") && e.podeEmitir ? (
          <Link to={`/notas/emitir?empresa=${e.id}`} className="flex h-9 items-center justify-center rounded-[10px] border text-[13px] font-medium hover:bg-accent/60">Emitir nota</Link>
        ) : (
          <Link to={`/notas?empresa=${e.id}`} className="flex h-9 items-center justify-center rounded-[10px] border text-[13px] font-medium hover:bg-accent/60">Notas</Link>
        )}
        <Link to={`/guias?empresa=${e.id}`} className="flex h-9 items-center justify-center rounded-[10px] border text-[13px] font-medium hover:bg-accent/60">{itemDaPagina("/guias", usuario?.tipo)?.nome ?? "Guias"}</Link>
        <Link to={`/empresas/${e.id}`} className="flex h-9 items-center justify-center rounded-[10px] border text-[13px] font-medium hover:bg-accent/60">Abrir</Link>
      </div>

      <div className="grid grid-cols-2 gap-2.5">
        <Bloco rotulo="Regime">{e.anexoSimples ? `Simples · Anexo ${e.anexoSimples}` : "Anexo pendente"}</Bloco>
        <Bloco rotulo="Certificado A1">{e.certificado ? (e.certificado.vencido ? "Vencido" : `até ${formatarData(e.certificado.validoAte)}`) : "Não enviado"}</Bloco>
      </div>

      {resumo && (
        <div className="rounded-2xl border bg-card p-3.5">
          <div className="flex items-baseline justify-between gap-3 text-[13.5px]">
            <span className="text-muted-foreground">DAS estimado de {mesPorExtenso(resumo.competencia)}</span>
            <strong className="num">{das ? `R$ ${decimalParaTexto(das.impostoEstimado)}` : "—"}</strong>
          </div>
          {das ? (
            <>
              <div className="relative mt-3.5 h-2 rounded-full bg-trilho" role="img" aria-label={`Faixa ${das.faixa} de 6 do Anexo ${das.anexo}`}>
                <div className="h-full rounded-full bg-[linear-gradient(90deg,#F472B6,#A78BFA,#60A5FA)]" style={{ width: `${(das.faixa / 6) * 100}%` }} />
              </div>
              <p className="mt-2.5 text-[12px] text-muted-foreground">
                Faixa {das.faixa} de 6 · alíquota efetiva {Number(das.aliquotaEfetiva).toLocaleString("pt-BR", { maximumFractionDigits: 2 })}%
              </p>
            </>
          ) : (
            <p className="mt-1.5 text-[12px] text-muted-foreground">Sem nota autorizada no mês: nada a estimar.</p>
          )}
        </div>
      )}

      <section aria-labelledby="titulo-proximos" className="px-1 pt-1">
        <h2 id="titulo-proximos" className="mb-3 text-[16px] font-semibold">Próximos</h2>
        {proximos.length === 0 ? (
          <p className="text-[13px] text-muted-foreground">Nenhum vencimento nos próximos 30 dias.</p>
        ) : (
          <ul className="space-y-3" role="list">
            {proximos.map((p) => {
              const Icone = ICONES[p.tipo];
              return (
                <li key={p.id}>
                  <Link to={p.href} className="flex items-center gap-3 rounded-xl focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring">
                    <span className="flex h-10 w-10 shrink-0 items-center justify-center rounded-[11px] border bg-card">
                      <Icone className={cn("h-[18px] w-[18px]", CORES[p.tipo])} aria-hidden="true" />
                    </span>
                    <span className="min-w-0">
                      <span className="block truncate text-[14px] font-medium">{p.titulo}</span>
                      <span className="block truncate text-[12.5px] text-muted-foreground">{p.quando}</span>
                    </span>
                  </Link>
                </li>
              );
            })}
          </ul>
        )}
      </section>
    </div>
  );
}
