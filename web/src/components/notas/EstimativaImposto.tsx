import { useQuery } from "@tanstack/react-query";
import { Info } from "lucide-react";

import { Valor } from "@/components/shared/Valor";
import { useDebounce } from "@/hooks/useDebounce";
import { queryKeys } from "@/lib/queryKeys";
import { notaService } from "@/services/notaService";

/** "8.0800" → "8,08%". */
function percentual(valor: string): string {
  return `${Number(valor).toLocaleString("pt-BR", { minimumFractionDigits: 2, maximumFractionDigits: 2 })}%`;
}

/**
 * RN8 enquanto a pessoa digita. Sempre "estimado": o
 * valor oficial é o do DAS, calculado pelo escritório.
 */
export function EstimativaImposto({ contaId, empresaId, valor }: { contaId: string; empresaId: number; valor: string | null }) {
  const atrasado = useDebounce(valor, 400);
  const pronto = atrasado !== null && atrasado !== "0.00";

  const estimativa = useQuery({
    queryKey: queryKeys.notas.estimativa(contaId, empresaId, atrasado ?? ""),
    queryFn: () => notaService.estimar(contaId, empresaId, atrasado ?? "0.00"),
    enabled: pronto,
    staleTime: 60_000,
    placeholderData: (anterior) => anterior,
  });

  if (!pronto) {
    return <p className="text-[13px] text-muted-foreground">Digite o valor para ver o imposto estimado.</p>;
  }

  if (estimativa.isError) {
    return <p className="text-[13px] text-muted-foreground">Não foi possível estimar o imposto agora. A nota pode ser emitida normalmente.</p>;
  }

  const e = estimativa.data;
  return (
    <div className="rounded-xl border border-dashed bg-muted/40 px-4 py-3" aria-live="polite">
      <div className="flex items-baseline justify-between gap-3">
        <span className="text-[13.5px] text-muted-foreground">Imposto estimado (Simples)</span>
        {e ? <Valor decimal={e.impostoEstimado} className="text-[20px]" /> : <span className="text-[13px] text-muted-foreground">calculando…</span>}
      </div>
      {e && (
        <p className="mt-1 text-[12.5px] text-muted-foreground">
          Alíquota efetiva de {percentual(e.aliquotaEfetiva)} (Anexo {e.anexo}, {e.faixa}ª faixa). Entra no DAS do mês; não é descontado da nota.
        </p>
      )}
      {e?.cppForaDoDas && (
        <p className="mt-2 flex gap-1.5 text-[12.5px] text-warning-texto">
          <Info className="mt-0.5 h-3.5 w-3.5 shrink-0" aria-hidden="true" />
          No Anexo IV o INSS patronal (CPP) não está no DAS e é pago à parte.
        </p>
      )}
      {e?.acimaDoLimite && (
        <p className="mt-2 text-[12.5px] text-warning-texto">A receita dos últimos 12 meses passou do limite do Simples. Fale com o escritório.</p>
      )}
    </div>
  );
}
