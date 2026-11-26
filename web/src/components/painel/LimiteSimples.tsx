import { valorCompacto } from "@/lib/moeda";

/**
 * Quanto da receita de 12 meses a empresa já usou do teto do Simples (D19).
 * O teto vem da tabela vigente na API; aqui só a proporção para desenhar.
 */
export function LimiteSimples({ empresa, receita12Meses, limite }: { empresa: string; receita12Meses: string; limite: string }) {
  const proporcao = Number(limite) > 0 ? Math.min(Number(receita12Meses) / Number(limite), 1) : 0;
  const usado = Math.round(proporcao * 100);

  return (
    <section aria-labelledby="titulo-limite" className="flex min-w-0 flex-col rounded-2xl border bg-card p-5">
      <div className="flex items-start justify-between gap-3">
        <div className="min-w-0">
          <h2 id="titulo-limite" className="text-[15px] font-semibold">Limite do Simples</h2>
          <p className="truncate text-[12.5px] text-muted-foreground">{empresa} · receita dos últimos 12 meses</p>
        </div>
        <span className="shrink-0 rounded-lg border px-2.5 py-1 text-[12px]">Teto {valorCompacto(limite)}</span>
      </div>
      <p className="mt-5 flex items-baseline gap-2">
        <span className="num text-[34px] font-semibold leading-none tracking-[-0.03em]">{valorCompacto(receita12Meses)}</span>
        <span className="text-muted-foreground">faturado</span>
      </p>
      <div className="mt-5 flex text-[13px]">
        <span className="min-w-[90px]" style={{ width: `${usado}%` }}>
          <strong>{usado}%</strong> <span className="text-[12px] text-muted-foreground">usado</span>
        </span>
        <span className="flex-1 text-right">
          <strong>{100 - usado}%</strong> <span className="text-[12px] text-muted-foreground">livre</span>
        </span>
      </div>
      <div className="hachura mt-2.5 min-h-[96px] flex-1 rounded-[10px]" aria-hidden="true" />
      <div className="mt-2 flex h-2.5 gap-1" role="img" aria-label={`${usado}% do teto usado`}>
        {usado > 0 && <div className="rounded-full bg-destaque" style={{ width: `${usado}%` }} />}
        <div className="flex-1 rounded-full bg-trilho" />
      </div>
      <p className="mt-3 flex flex-wrap gap-4 text-[12.5px] text-muted-foreground">
        <span className="flex items-center gap-1.5"><span className="h-2 w-2 rounded-full bg-destaque" aria-hidden="true" />Notas autorizadas em 12 meses</span>
        <span className="flex items-center gap-1.5"><span className="h-2 w-2 rounded-full bg-trilho" aria-hidden="true" />Livre até o teto</span>
      </p>
    </section>
  );
}
