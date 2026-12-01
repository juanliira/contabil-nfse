import { useState } from "react";
import { Download, Loader2, RotateCcw } from "lucide-react";

/**
 * A promessa do produto em uma cena (dados fictícios, sem relação com cliente real):
 * a nota se monta, passa por "Emitindo…" e vira "Autorizada" em uns 3 segundos.
 * Roda uma vez; "Ver a emissão de novo" remonta a cena. Com "reduzir movimento",
 * aparece direto o estado final (regras `.nota-*` em index.css).
 */
export function NotaAoVivo() {
  const [rodada, setRodada] = useState(0);

  return (
    <div className="w-full">
      <div key={rodada} aria-hidden="true" className="relative mx-auto w-full max-w-[460px]">
        <div className="nota-brilho absolute -inset-5 rounded-[28px] bg-[radial-gradient(ellipse_at_70%_30%,rgba(34,197,94,0.28),transparent_60%)]" />
        <div className="relative overflow-hidden rounded-[20px] border border-white/10 bg-[#161618] text-[#EDEDEF] shadow-[0_40px_80px_-30px_rgba(0,0,0,0.8)]">
          <div className="h-16 bg-[linear-gradient(115deg,#F5D0FE_0%,#C7D2FE_32%,#A5F3FC_55%,#FBCFE8_78%,#FDE68A_100%)]" />
          <div className="px-[22px] pb-[22px] pt-5">
            <div className="nota-passo-1 flex items-start justify-between gap-3">
              <div>
                <p className="text-[12px] text-[#A1A1AA]">Nota Fiscal de Serviço eletrônica</p>
                <p className="mt-1 text-[16px] font-semibold">Nº 000042 · Competência 11/2026</p>
              </div>
              <div className="relative h-7 min-w-[120px]">
                <span className="nota-emitindo absolute right-0 top-0 flex items-center gap-1.5 whitespace-nowrap rounded-full bg-amber-500/15 px-[11px] py-[5px] text-[12px] font-semibold text-[#FBBF5A]">
                  <Loader2 className="h-3 w-3 animate-spin motion-reduce:animate-none" />
                  Emitindo…
                </span>
                <span className="nota-autorizada absolute right-0 top-0 flex items-center gap-1.5 whitespace-nowrap rounded-full bg-green-500/15 px-[11px] py-[5px] text-[12px] font-semibold text-[#4ADE80]">
                  <span className="h-[7px] w-[7px] rounded-full bg-[#22C55E]" />
                  Autorizada
                </span>
              </div>
            </div>

            <dl className="nota-passo-2 mt-4 grid grid-cols-2 gap-2.5">
              <div className="rounded-xl border border-white/10 px-3 py-[11px]">
                <dt className="text-[11.5px] text-[#A1A1AA]">Tomador</dt>
                <dd className="mt-0.5 truncate text-[13px] font-medium">Cliente Exemplo S.A.</dd>
              </div>
              <div className="rounded-xl border border-white/10 px-3 py-[11px]">
                <dt className="text-[11.5px] text-[#A1A1AA]">Serviço</dt>
                <dd className="mt-0.5 truncate text-[13px] font-medium">Desenvolvimento de software</dd>
              </div>
            </dl>

            <div className="nota-passo-3 mt-4 flex items-end justify-between gap-3 border-t border-white/10 pt-4">
              <div>
                <p className="text-[11.5px] text-[#A1A1AA]">Valor do serviço</p>
                <p className="num mt-1 text-[28px] font-semibold tracking-[-0.02em]">
                  <span className="nota-digita">R$ 5.000,00</span>
                </p>
              </div>
              <div className="nota-passo-4 flex gap-1.5">
                {["PDF", "XML"].map((arquivo) => (
                  <span key={arquivo} className="flex items-center gap-1.5 rounded-[9px] border border-white/15 px-2.5 py-1.5 text-[12px]">
                    <Download className="h-3 w-3" />
                    {arquivo}
                  </span>
                ))}
              </div>
            </div>

            <div className="mt-4 h-1 overflow-hidden rounded-full bg-white/[0.08]">
              <div className="nota-barra h-full w-full bg-[linear-gradient(90deg,#3B82F6,#22C55E)]" />
            </div>
          </div>
        </div>
      </div>
      <button
        type="button"
        onClick={() => setRodada((r) => r + 1)}
        className="mx-auto mt-6 flex h-9 items-center gap-1.5 rounded-[10px] border border-white/15 px-3 text-[12.5px] text-[#D4D4D8] transition-colors hover:bg-white/5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-300"
      >
        <RotateCcw className="h-3.5 w-3.5" aria-hidden="true" />
        Ver a emissão de novo
      </button>
    </div>
  );
}
