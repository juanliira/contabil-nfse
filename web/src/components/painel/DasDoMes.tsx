import { Info } from "lucide-react";

import { Valor } from "@/components/shared/Valor";
import { decimalParaTexto } from "@/lib/moeda";
import type { EstimativaImposto } from "@/types";

const NOMES: Record<string, string> = {
  irpj: "IRPJ",
  csll: "CSLL",
  cofins: "Cofins",
  pis: "PIS/Pasep",
  cpp: "CPP (INSS)",
  iss: "ISS",
};

/**
 * "O DAS do mês" (D14, RN8): o total estimado dividido por tributo pela repartição
 * oficial do anexo. Uma barra de magnitude por linha, numa cor só: partes de um
 * total que se leem pelo comprimento, sem depender de distinguir cores.
 */
export function DasDoMes({ das }: { das: EstimativaImposto }) {
  const itens = Object.entries(das.partilha).sort((a, b) => Number(b[1]) - Number(a[1]));
  const maior = Math.max(...itens.map(([, v]) => Number(v)), 0.01);

  return (
    <div>
      <div className="flex items-end justify-between gap-3">
        <div>
          <Valor decimal={das.impostoEstimado} className="text-[30px]" />
          <p className="mt-1 text-[13px] text-muted-foreground">
            Alíquota efetiva de {Number(das.aliquotaEfetiva).toLocaleString("pt-BR", { maximumFractionDigits: 2 })}% · Anexo {das.anexo}, {das.faixa}ª faixa
          </p>
        </div>
        <span className="rounded-full bg-muted px-2.5 py-1 font-mono text-[10.5px] uppercase tracking-[0.1em] text-muted-foreground-strong">Estimado</span>
      </div>

      <ul className="mt-5 space-y-3" aria-label="DAS estimado por tributo">
        {itens.map(([tributo, valor]) => (
          <li key={tributo} className="grid grid-cols-[minmax(0,7.5rem)_minmax(0,1fr)_auto] items-center gap-3 text-[13.5px]">
            <span className="truncate text-muted-foreground">{NOMES[tributo] ?? tributo.toUpperCase()}</span>
            <span className="h-2 rounded-full bg-muted" aria-hidden="true">
              <span className="block h-2 rounded-full bg-primary" style={{ width: `${(Number(valor) / maior) * 100}%` }} />
            </span>
            <span className="num text-right font-medium">R$ {decimalParaTexto(valor)}</span>
          </li>
        ))}
      </ul>

      {das.cppForaDoDas && (
        <p className="mt-4 flex gap-1.5 text-[12.5px] text-warning-texto">
          <Info className="mt-0.5 h-3.5 w-3.5 shrink-0" aria-hidden="true" />
          Anexo IV: o INSS patronal (CPP) não está no DAS e é pago à parte, na guia da folha.
        </p>
      )}
      <p className="mt-3 text-[12px] text-muted-foreground">Calculado sobre as notas autorizadas do mês. O valor oficial é o do DAS gerado pelo escritório.</p>
    </div>
  );
}
